<?php

namespace Fnp\ElSiteBuilder;

use Fnp\ElSiteBuilder\Models\Asset;
use Fnp\ElSiteBuilder\Models\Block;
use Fnp\ElSiteBuilder\Models\NavigationItem;
use Fnp\ElSiteBuilder\Models\Page;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The compiled site, for views and project code: `site()->setting('name')`, `site()->menu('header')`,
 * `site()->block('footer')`, `site()->page('about')`, `site()->collection('news', sort: '-date')`.
 */
class Site
{
    /** @var array<string, mixed>|null */
    private ?array $settings = null;

    /** @var array<string, Collection<int, NavigationItem>> */
    private array $menus = [];

    /** @var array<string, ?Block> */
    private array $blocks = [];

    public function isBuilt(): bool
    {
        return is_file((string) config('site.database'));
    }

    /** @return array<string, mixed> */
    public function settings(): array
    {
        if ($this->settings === null) {
            $this->settings = $this->isBuilt()
                ? DB::connection('site')->table('settings')->pluck('value', 'key')->map(fn ($v) => json_decode($v, true))->all()
                : [];
        }

        return $this->settings;
    }

    public function setting(string $key, mixed $default = null): mixed
    {
        return data_get($this->settings(), $key, $default);
    }

    public function name(): string
    {
        return (string) $this->setting('name', config('app.name'));
    }

    public function buildId(): string
    {
        return (string) $this->setting('build.id', 'none');
    }

    public function showsDrafts(): bool
    {
        return (bool) $this->setting('build.drafts', false);
    }

    /** @return Collection<int, NavigationItem> top-level items, with their children */
    public function menu(string $name): Collection
    {
        return $this->menus[$name] ??= NavigationItem::query()
            ->with('children.children')
            ->where('menu', $name)->whereNull('parent_id')->orderBy('position')->get();
    }

    public function block(string $key): ?Block
    {
        return array_key_exists($key, $this->blocks) ? $this->blocks[$key] : ($this->blocks[$key] = Block::query()->find($key));
    }

    public function page(string $path): ?Page
    {
        return Page::query()->published()->where('path', trim($path, '/'))->first();
    }

    public function asset(?string $source): ?Asset
    {
        return $source === null ? null : Asset::query()->find($source);
    }

    /** @return Collection<int, Page> */
    public function collection(string $path, ?string $sort = null, ?int $limit = null, bool $deep = false): Collection
    {
        return Page::query()->published()->under($path, $deep)->sortBy($sort)->when($limit, fn ($q) => $q->limit($limit))->get();
    }

    /** Forget what was read (after a build). */
    public function flush(): void
    {
        $this->settings = null;
        $this->menus = $this->blocks = [];
    }
}
