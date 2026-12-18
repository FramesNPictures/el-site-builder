<?php

namespace Fnp\ElSiteBuilder\Compiler;

use Fnp\ElSiteBuilder\Content\ContentFile;
use Fnp\ElSiteBuilder\Markdown\MarkdownRenderer;
use Fnp\ElSiteBuilder\Markdown\RenderedMarkdown;
use Illuminate\Database\Connection;
use Illuminate\Support\Str;
use Illuminate\View\Factory as ViewFactory;
use InvalidArgumentException;
use Symfony\Component\Finder\Finder;
use Symfony\Component\Yaml\Exception\ParseException;
use Symfony\Component\Yaml\Yaml;

/**
 * Compiles sites/content and sites/site.yaml into an empty database (SiteSchema): pages and data items,
 * blocks, media, navigation, redirects, taxonomy terms, settings and the search index.
 *
 * Every link and image is checked: a link to a missing file, an unknown layout, template or embed, a menu
 * entry for a missing page or invalid front matter stops the build. Absolute links that match no page are
 * reported as warnings (they may be the project's own routes).
 */
final class SiteCompiler
{
    /** @var array<string, ContentFile> path → page or item */
    private array $entries = [];

    /** @var array<string, string> source file → path */
    private array $sources = [];

    /** @var array<string, array<string, mixed>> asset source → row */
    private array $assets = [];

    /** @var array<string, true> */
    private array $redirectPaths = [];

    /** @var list<string> */
    private array $warnings = [];

    private string $root;

    public function __construct(
        private readonly Connection $db,
        private readonly MediaPublisher $media,
        private readonly ViewFactory $views,
        private readonly bool $includeDrafts = false,
    ) {}

    /**
     * @return array{pages: int, items: int, blocks: int, assets: int, redirects: int, navigation: int, terms: int, warnings: list<string>, pruned: int}
     *
     * @throws InvalidContentException
     */
    public function compile(string $contentRoot, ?string $settingsFile): array
    {
        $this->root = rtrim($contentRoot, '/');

        if (! is_dir($this->root)) {
            throw new InvalidContentException($this->root, 'the content folder does not exist');
        }

        $settings = $this->settings($settingsFile);
        $taxonomies = array_values((array) ($settings['taxonomies'] ?? ['tags']));
        $renderer = new MarkdownRenderer(parse_url((string) ($settings['url'] ?? config('app.url')), PHP_URL_HOST) ?: null);

        [$files, $folders, $schemas, $assetSources, $sidecars] = $this->scan();

        foreach ($assetSources as $source) {
            $this->assets[$source] = $this->media->publish($source) + ['meta' => $sidecars[$source] ?? []];
        }

        $blocks = [];

        foreach ($files as $file) {
            if ($file->type === ContentFile::TYPE_BLOCK) {
                $blocks[] = $file;

                continue;
            }

            $file = $file->with($this->defaultsFor($file->source, $folders));

            if (basename($file->source, '.md') !== 'index') {
                foreach ($this->schemasFor($file->source, $schemas) as $fields) {
                    SchemaValidator::validate($file, $fields);
                }
            }

            if ($file->bool('draft', false) && ! $this->includeDrafts) {
                continue;
            }

            if (isset($this->entries[$file->path])) {
                throw new InvalidContentException($file->source, "has the same URL (/{$file->path}) as {$this->entries[$file->path]->source}");
            }

            $this->entries[$file->path] = $file;
            $this->sources[$file->source] = $file->path;
            // Links may leave out folders' order prefixes: work/index.md for 01-work/index.md
            $this->sources[self::cleanSource($file->source)] ??= $file->path;
        }

        // Parents first, so children inherit a draft parent
        uksort($this->entries, fn (string $a, string $b) => ($a === '' ? -1 : substr_count($a, '/')) <=> ($b === '' ? -1 : substr_count($b, '/')) ?: strcmp($a, $b));

        $redirects = $this->redirects($settings);
        $pages = [];
        $terms = [];

        foreach ($this->entries as $path => $file) {
            $page = $this->page($file, $renderer, $pages);
            $pages[$path] = $page;

            foreach ($taxonomies as $taxonomy) {
                foreach ($file->list($taxonomy) as $name) {
                    $terms[] = ['taxonomy' => $taxonomy, 'slug' => Str::slug($name), 'name' => $name, 'page_path' => $path];
                }
            }
        }

        $blockRows = array_map(function (ContentFile $file) use ($renderer) {
            $rendered = $this->render($renderer, $file);

            return [
                'key' => $file->path,
                'source' => $file->source,
                'html' => $rendered->html,
                'embeds' => json_encode($rendered->embeds),
                'meta' => json_encode($file->meta()),
            ];
        }, $blocks);

        $navigation = $this->navigation($settings, $pages);

        $this->insert('pages', array_values($pages));
        $this->insert('blocks', $blockRows);
        $this->insert('assets', array_map(fn (array $a) => array_merge($a, [
            'variants' => json_encode($a['variants']),
            'meta' => json_encode($a['meta']),
        ]), array_values($this->assets)));
        $this->insert('redirects', $redirects);
        $this->insert('terms', array_values(array_unique($terms, SORT_REGULAR)));
        $this->insert('navigation', $navigation);
        $this->insert('search', array_values(array_map(fn (array $p) => [
            'path' => $p['path'],
            'title' => $p['title'],
            'body' => trim(($p['description'] ?? '')."\n".$p['body_text']),
        ], array_filter($pages, fn (array $p) => $p['routable'] && ! $p['draft'] && ($this->entries[$p['path']]->get('search', true) !== false)))));

        $settings['taxonomies'] = $taxonomies;
        $settings['build'] = ['id' => substr(sha1(uniqid('', true)), 0, 12), 'at' => now()->toAtomString(), 'drafts' => $this->includeDrafts, 'format' => SiteSchema::FORMAT];
        $this->insert('settings', array_map(fn ($key, $value) => ['key' => $key, 'value' => json_encode($value)], array_keys($settings), $settings));

        $pruned = $this->media->prune();

        return [
            'pages' => count(array_filter($pages, fn ($p) => $p['type'] === ContentFile::TYPE_PAGE)),
            'items' => count(array_filter($pages, fn ($p) => $p['type'] === ContentFile::TYPE_ITEM)),
            'blocks' => count($blockRows),
            'assets' => count($this->assets),
            'redirects' => count($redirects),
            'navigation' => count($navigation),
            'terms' => count(array_unique(array_map(fn ($t) => $t['taxonomy'].'/'.$t['slug'], $terms))),
            'warnings' => array_values(array_unique($this->warnings)),
            'pruned' => $pruned,
        ];
    }

    /** @return array<string, mixed> */
    private function settings(?string $file): array
    {
        if ($file === null || ! is_file($file)) {
            return [];
        }

        try {
            $settings = Yaml::parseFile($file) ?? [];
        } catch (ParseException $e) {
            throw new InvalidContentException(basename($file), $e->getMessage());
        }

        if (! is_array($settings)) {
            throw new InvalidContentException(basename($file), 'must be a map of settings');
        }

        return $settings;
    }

    /**
     * @return array{0: list<ContentFile>, 1: array<string, array<string, mixed>>, 2: array<string, array<string, mixed>>, 3: list<string>, 4: array<string, array<string, mixed>>}
     */
    private function scan(): array
    {
        $files = $folders = $schemas = $sidecars = [];
        $assets = [];

        foreach ((new Finder)->files()->in($this->root)->ignoreDotFiles(true)->sortByName() as $info) {
            $source = str_replace('\\', '/', $info->getRelativePathname());
            $extension = strtolower($info->getExtension());

            if (in_array($extension, ['yaml', 'yml'], true) && pathinfo(pathinfo($source, PATHINFO_FILENAME), PATHINFO_EXTENSION) !== '') {
                // photo.jpg.yaml: alt text, caption and other data of photo.jpg
                $sidecars[substr($source, 0, -strlen($extension) - 1)] = ContentFile::parse($source, $info->getContents())->data;

                continue;
            }

            if (! in_array($extension, ['md', 'yaml', 'yml'], true)) {
                $assets[] = $source;

                continue;
            }

            $file = ContentFile::parse($source, $info->getContents());
            $directory = dirname($source) === '.' ? '' : dirname($source);

            match ($file->type) {
                ContentFile::TYPE_FOLDER => $folders[$directory] = $file->data,
                ContentFile::TYPE_SCHEMA => $schemas[$directory] = SchemaValidator::fieldsOf($file),
                default => $files[] = $file,
            };
        }

        return [$files, $folders, $schemas, $assets, $sidecars];
    }

    /** @return array<string, mixed> the `_folder.yaml` defaults of every folder above the file, nearest last */
    private function defaultsFor(string $source, array $folders): array
    {
        $defaults = [];

        foreach ($this->directoriesOf($source) as $directory) {
            if (isset($folders[$directory])) {
                $defaults = array_replace_recursive($defaults, $folders[$directory]);
            }
        }

        return $defaults;
    }

    /** @return list<array<string, array<string, mixed>>> */
    private function schemasFor(string $source, array $schemas): array
    {
        return array_values(array_filter(array_map(fn ($d) => $schemas[$d] ?? null, $this->directoriesOf($source))));
    }

    /** @return list<string> '', 'a', 'a/b' for a/b/file.md */
    private function directoriesOf(string $source): array
    {
        $directories = [''];
        $current = '';

        foreach (array_slice(explode('/', $source), 0, -1) as $segment) {
            $current = ltrim($current.'/'.$segment, '/');
            $directories[] = $current;
        }

        return $directories;
    }

    /**
     * @param  array<string, array<string, mixed>>  $pages  compiled so far (parents)
     * @return array<string, mixed>
     */
    private function page(ContentFile $file, MarkdownRenderer $renderer, array $pages): array
    {
        $parent = $file->parentPath() === null ? null : ($pages[$file->parentPath()] ?? null);
        $date = $file->date();
        $isItem = $file->type === ContentFile::TYPE_ITEM;

        $layout = $file->string('layout') ?? ($date !== null && ! $isItem ? 'article' : 'page');

        if (! $this->views->exists('layouts.'.$layout)) {
            throw new InvalidContentException($file->source, "unknown layout [{$layout}]: add sites/views/layouts/{$layout}.blade.php");
        }

        $template = $file->string('template');

        if ($template !== null && ! $this->views->exists('items.'.$template)) {
            throw new InvalidContentException($file->source, "unknown template [{$template}]: add sites/views/items/{$template}.blade.php");
        }

        $image = $file->string('image');

        if ($image !== null && ! preg_match('#^(https?:)?//#', $image)) {
            $asset = $this->assetSource($file, $image) ?? throw new InvalidContentException($file->source, "the image [{$image}] does not exist");
            $image = $asset;
        }

        $redirectTo = $file->string('redirect_to');

        if ($redirectTo !== null) {
            $redirectTo = $this->resolveLink($file, $redirectTo) ?? $redirectTo;
        }

        $rendered = $this->render($renderer, $file);

        return [
            'path' => $file->path,
            'parent_path' => $file->parentPath(),
            'source' => $file->source,
            'type' => $file->type,
            'layout' => $layout,
            'template' => $template,
            'title' => $file->title(),
            'subtitle' => $file->string('subtitle'),
            'description' => $file->string('description'),
            'excerpt' => $file->string('excerpt'),
            'date' => $date?->toDateString(),
            'updated' => $file->date('updated')?->toDateString(),
            'publish_at' => $file->date('publish_at')?->toDateTimeString(),
            'image' => $image,
            'body_html' => $rendered->html,
            'body_text' => $rendered->text,
            'toc' => json_encode($rendered->toc),
            'embeds' => json_encode($rendered->embeds),
            'tags' => json_encode($file->list('tags')),
            'meta' => json_encode($file->meta(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'sort_order' => $file->order(),
            'draft' => $file->bool('draft', false) || (bool) ($parent['draft'] ?? false),
            'routable' => $file->bool('route', ! $isItem),
            'in_sitemap' => $file->bool('sitemap', true) && $redirectTo === null,
            'has_feed' => $file->bool('feed', false),
            'redirect_to' => $redirectTo,
        ];
    }

    private function render(MarkdownRenderer $renderer, ContentFile $file): RenderedMarkdown
    {
        try {
            return $renderer->render(
                $file->body,
                fn (string $url) => $this->resolveLink($file, $url),
                fn (string $src) => $this->resolveImage($file, $src),
            );
        } catch (InvalidArgumentException $e) {
            throw new InvalidContentException($file->source, $e->getMessage());
        }
    }

    /** A link in a file → the URL to use; a link to a missing file stops the build. */
    private function resolveLink(ContentFile $file, string $url): ?string
    {
        if ($url === '' || str_starts_with($url, '#') || str_starts_with($url, '//') || preg_match('/^[a-z][a-z0-9+.-]*:/i', $url)) {
            return null;
        }

        $fragment = '';

        if (preg_match('/^([^#?]*)([#?].*)$/', $url, $m)) {
            [$url, $fragment] = [$m[1], $m[2]];
        }

        $target = $this->sourcePath($file, $url);

        // A link to another file of sites/content: page.md, ../team/jane.yaml, photo.pdf
        if (preg_match('/\.(md|ya?ml)$/i', $url)) {
            if (! isset($this->sources[$target])) {
                throw new InvalidContentException($file->source, "links to [{$url}], which does not exist (or is a draft)");
            }

            return '/'.$this->sources[$target].$fragment;
        }

        $asset = $this->assetSource($file, $url);

        if ($asset !== null) {
            return $this->assets[$asset]['url'].$fragment;
        }

        if (preg_match('/\.[a-z0-9]{2,5}$/i', $url) && ! str_starts_with($url, '/')) {
            throw new InvalidContentException($file->source, "links to the file [{$url}], which does not exist");
        }

        // A link by URL: /about or ../about
        $path = str_starts_with($url, '/') ? trim($url, '/') : $this->urlPath($file, $url);

        if (! isset($this->entries[$path]) && ! isset($this->redirectPaths['/'.$path]) && ! $this->isGenerated($path)) {
            $this->warnings[] = "{$file->source}: links to /{$path}, which is not a page of the site";
        }

        return '/'.$path.$fragment;
    }

    /** @return ?array{url: string, srcset: ?string, width: ?int, height: ?int} */
    private function resolveImage(ContentFile $file, string $src): ?array
    {
        if (preg_match('#^([a-z][a-z0-9+.-]*:|//)#i', $src)) {
            return null;
        }

        $source = $this->assetSource($file, $src) ?? throw new InvalidContentException($file->source, "shows the image [{$src}], which does not exist");
        $asset = $this->assets[$source];
        $srcset = $asset['variants'] === [] ? null
            : implode(', ', [...array_map(fn ($v) => "{$v['url']} {$v['width']}w", $asset['variants']), "{$asset['url']} {$asset['width']}w"]);

        return ['url' => $asset['url'], 'srcset' => $srcset, 'width' => $asset['width'], 'height' => $asset['height']];
    }

    private function assetSource(ContentFile $file, string $reference): ?string
    {
        $source = $this->sourcePath($file, $reference);

        if (isset($this->assets[$source])) {
            return $source;
        }

        foreach (array_keys($this->assets) as $asset) {
            if (self::cleanSource($asset) === $source) {
                return $asset;
            }
        }

        return null;
    }

    /** A reference relative to the file (or to sites/content, with a leading /) → its source path. */
    private function sourcePath(ContentFile $file, string $reference): string
    {
        $reference = rawurldecode($reference);
        $base = str_starts_with($reference, '/') ? '' : (dirname($file->source) === '.' ? '' : dirname($file->source));

        return self::normalise($base.'/'.$reference);
    }

    /** A relative URL (`../about`) → a site path, from the page's own folder. */
    private function urlPath(ContentFile $file, string $url): string
    {
        $base = $file->parentPath() ?? '';

        // An index page's links are relative to its own URL (it is the folder)
        if (basename($file->source, '.md') === 'index') {
            $base = $file->path;
        }

        return self::normalise($base.'/'.$url);
    }

    private static function cleanSource(string $source): string
    {
        $directory = dirname($source) === '.' ? '' : dirname($source);

        return ltrim(ContentFile::cleanDirectory($directory).'/'.basename($source), '/');
    }

    private static function normalise(string $path): string
    {
        $parts = [];

        foreach (explode('/', $path) as $segment) {
            if ($segment === '' || $segment === '.') {
                continue;
            }

            $segment === '..' ? array_pop($parts) : $parts[] = $segment;
        }

        return implode('/', $parts);
    }

    /** Paths served by the package itself. */
    private function isGenerated(string $path): bool
    {
        return in_array($path, ['sitemap.xml', 'robots.txt', 'search', 'up'], true)
            || str_ends_with($path, '/feed.xml')
            || preg_match('#^(tags|categories)/#', $path) === 1;
    }

    /** @return list<array{from: string, to: string, status: int}> */
    private function redirects(array $settings): array
    {
        $redirects = [];

        foreach ((array) ($settings['redirects'] ?? []) as $from => $to) {
            $status = 301;

            if (is_array($to)) {
                [$to, $status] = [$to['to'] ?? '', (int) ($to['status'] ?? 301)];
            }

            $redirects['/'.trim((string) $from, '/')] = ['from' => '/'.trim((string) $from, '/'), 'to' => (string) $to, 'status' => $status];
        }

        foreach ($this->entries as $path => $file) {
            foreach ($file->list('redirect_from') as $from) {
                $from = '/'.trim($from, '/');

                if (isset($redirects[$from]) || isset($this->entries[trim($from, '/')])) {
                    throw new InvalidContentException($file->source, "the redirect from [{$from}] is taken by another page or redirect");
                }

                $redirects[$from] = ['from' => $from, 'to' => '/'.$path, 'status' => 301];
            }
        }

        $this->redirectPaths = array_fill_keys(array_keys($redirects), true);

        return array_values($redirects);
    }

    /**
     * Menus of sites/site.yaml (`menus: {header: [...]}`), then pages with `menu: header` in their front matter.
     *
     * @param  array<string, array<string, mixed>>  $pages
     * @return list<array<string, mixed>>
     */
    private function navigation(array $settings, array $pages): array
    {
        $rows = [];
        $id = 0;

        $add = function (string $menu, array $items, ?int $parentId, string $where) use (&$add, &$rows, &$id, $pages) {
            foreach (array_values($items) as $position => $item) {
                if (! is_array($item)) {
                    throw new InvalidContentException($where, "menu [{$menu}]: every item must be a map with a label, page, url or children");
                }

                $pagePath = null;
                $url = $item['url'] ?? null;

                if (isset($item['page'])) {
                    $pagePath = trim((string) $item['page'], '/');
                    $pagePath = preg_replace('/\.md$/', '', $pagePath);
                    $pagePath = $this->sources[$pagePath.'.md'] ?? $pagePath;

                    if (! isset($pages[$pagePath])) {
                        throw new InvalidContentException($where, "menu [{$menu}] links to the page [{$item['page']}], which does not exist");
                    }

                    $url = '/'.$pagePath;
                }

                $label = $item['label'] ?? ($pagePath !== null ? $pages[$pagePath]['title'] : null);

                if ($label === null || ($url === null && empty($item['children']))) {
                    throw new InvalidContentException($where, "menu [{$menu}]: every item needs a label and a page, url or children");
                }

                $rows[] = [
                    'id' => ++$id,
                    'menu' => $menu,
                    'parent_id' => $parentId,
                    'position' => $position,
                    'label' => (string) $label,
                    'url' => (string) ($url ?? '#'),
                    'page_path' => $pagePath,
                    'description' => $item['description'] ?? ($pagePath !== null ? $pages[$pagePath]['description'] : null),
                    'external' => is_string($url) && preg_match('#^(https?:)?//#', $url) === 1,
                ];

                if (! empty($item['children'])) {
                    $add($menu, (array) $item['children'], $id, $where);
                }
            }
        };

        foreach ((array) ($settings['menus'] ?? []) as $menu => $items) {
            $add((string) $menu, (array) $items, null, 'site.yaml');
        }

        $pinned = [];

        foreach ($this->entries as $path => $file) {
            if (! isset($pages[$path]) || $pages[$path]['draft'] || ! $pages[$path]['routable']) {
                continue;
            }

            foreach ($file->list('menu') as $menu) {
                $pinned[$menu][] = ['order' => (int) $file->get('menu_order', $file->order()), 'item' => ['page' => '/'.$path]];
            }
        }

        foreach ($pinned as $menu => $items) {
            usort($items, fn ($a, $b) => $a['order'] <=> $b['order']);
            $offset = count(array_filter($rows, fn ($r) => $r['menu'] === $menu && $r['parent_id'] === null));
            $before = count($rows);
            $add((string) $menu, array_column($items, 'item'), null, 'front matter');

            for ($i = $before; $i < count($rows); $i++) {
                $rows[$i]['position'] += $offset;
            }
        }

        return $rows;
    }

    /** @param  list<array<string, mixed>>  $rows */
    private function insert(string $table, array $rows): void
    {
        if ($rows === []) {
            return;
        }

        $chunk = max(1, intdiv(900, count($rows[0])));

        foreach (array_chunk($rows, $chunk) as $part) {
            $this->db->table($table)->insert($part);
        }
    }
}
