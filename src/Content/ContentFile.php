<?php

namespace Fnp\ElSiteBuilder\Content;

use Carbon\CarbonImmutable;
use Fnp\ElSiteBuilder\Compiler\InvalidContentException;
use Illuminate\Support\Str;
use Symfony\Component\Yaml\Exception\ParseException;
use Symfony\Component\Yaml\Yaml;
use Throwable;

/**
 * One source file of sites/content.
 *
 * - `about.md` → /about, `news/index.md` → /news, `index.md` → /
 * - `news/2026-03-01-launch.md` → /news/launch, dated 2026-03-01
 * - `02-services/` or `02-services.md` → /services, ordered 2 among its siblings
 * - `team/jane.yaml` → an item made of data only (not a page unless it says `route: true`)
 * - `_sidebar.md` → a block, `_folder.yaml` → defaults for everything below that folder
 */
final class ContentFile
{
    /** Front matter keys with a meaning of their own; everything else is kept as the entry's data. */
    public const RESERVED = [
        'title', 'subtitle', 'description', 'excerpt', 'date', 'updated', 'publish_at', 'layout', 'template',
        'image', 'tags', 'order', 'draft', 'route', 'slug', 'redirect_from', 'redirect_to', 'menu', 'menu_order',
        'sitemap', 'feed', 'body',
    ];

    public const TYPE_PAGE = 'page';

    public const TYPE_ITEM = 'item';

    public const TYPE_BLOCK = 'block';

    public const TYPE_FOLDER = 'folder';

    public const TYPE_SCHEMA = 'schema';

    private function __construct(
        public readonly string $source,
        public readonly string $type,
        public readonly string $path,
        public readonly array $data,
        public readonly string $body,
        public readonly ?CarbonImmutable $fileDate,
        public readonly ?int $fileOrder,
    ) {}

    /** @throws InvalidContentException */
    public static function parse(string $source, string $contents): self
    {
        $source = str_replace('\\', '/', $source);
        $extension = strtolower(pathinfo($source, PATHINFO_EXTENSION));
        $basename = pathinfo($source, PATHINFO_FILENAME);
        $directory = dirname($source) === '.' ? '' : dirname($source);

        if ($basename === '_folder' || $basename === '_schema') {
            return new self($source, $basename === '_folder' ? self::TYPE_FOLDER : self::TYPE_SCHEMA,
                self::cleanDirectory($directory), self::yaml($source, $contents), '', null, null);
        }

        if ($extension === 'md') {
            [$data, $body] = self::frontMatter($source, $contents);
        } else {
            $data = self::yaml($source, $contents);
            $body = is_string($data['body'] ?? null) ? $data['body'] : '';
        }

        if (str_starts_with($basename, '_')) {
            $key = ltrim(($directory === '' ? '' : self::cleanDirectory($directory).'/').substr($basename, 1), '/');

            return new self($source, self::TYPE_BLOCK, $key, $data, $body, null, null);
        }

        [$slug, $date, $order] = self::slugOf($basename);

        if (isset($data['slug'])) {
            if (! is_string($data['slug']) || ! preg_match('/^[a-z0-9][a-z0-9._-]*$/i', $data['slug'])) {
                throw new InvalidContentException($source, 'the slug must be letters, numbers, dots, dashes or underscores');
            }
            $slug = $data['slug'];
        }

        $parent = self::cleanDirectory($directory);
        $path = $slug === 'index' ? $parent : ltrim($parent.'/'.$slug, '/');

        // index.md of a folder takes its order from the folder's prefix (02-services/index.md)
        if ($slug === 'index' && $directory !== '') {
            $order = self::slugOf(basename($directory))[2];
        }

        return new self($source, $extension === 'md' ? self::TYPE_PAGE : self::TYPE_ITEM, $path, $data, $body, $date, $order);
    }

    /** Folder names without their order prefixes: `02-services/team` → `services/team`. */
    public static function cleanDirectory(string $directory): string
    {
        if ($directory === '' || $directory === '.') {
            return '';
        }

        return implode('/', array_map(fn (string $segment) => self::slugOf($segment)[0], explode('/', $directory)));
    }

    /** @return array{0: string, 1: ?CarbonImmutable, 2: ?int} slug, date and order taken from a file name */
    private static function slugOf(string $name): array
    {
        if (preg_match('/^(\d{4}-\d{2}-\d{2})[-_](.+)$/', $name, $m)) {
            return [$m[2], CarbonImmutable::parse($m[1]), null];
        }

        if (preg_match('/^(\d{1,3})[-_](.+)$/', $name, $m)) {
            return [$m[2], null, (int) $m[1]];
        }

        return [$name, null, null];
    }

    /** @return array{0: array<string, mixed>, 1: string} */
    private static function frontMatter(string $source, string $contents): array
    {
        $contents = ltrim($contents, "\u{FEFF}");

        if (! preg_match('/\A---\R(.*?)\R---\R?(.*)\z/s', $contents, $m)) {
            return [[], $contents];
        }

        return [self::yaml($source, $m[1]), $m[2]];
    }

    /** @return array<string, mixed> */
    private static function yaml(string $source, string $yaml): array
    {
        try {
            $data = Yaml::parse($yaml, Yaml::PARSE_DATETIME) ?? [];
        } catch (ParseException $e) {
            throw new InvalidContentException($source, 'invalid YAML: '.$e->getMessage());
        }

        if (! is_array($data) || array_is_list($data) && $data !== []) {
            throw new InvalidContentException($source, 'the YAML must be a map of fields');
        }

        return self::normaliseDates($data);
    }

    /** YAML dates become `2026-03-01` (or ISO 8601 with a time), so they read the same in views and JSON. */
    private static function normaliseDates(array $data): array
    {
        foreach ($data as $key => $value) {
            if ($value instanceof \DateTimeInterface) {
                $data[$key] = $value->format('H:i:s') === '00:00:00' ? $value->format('Y-m-d') : $value->format(DATE_ATOM);
            } elseif (is_array($value)) {
                $data[$key] = self::normaliseDates($value);
            }
        }

        return $data;
    }

    public function isPage(): bool
    {
        return $this->type === self::TYPE_PAGE || $this->type === self::TYPE_ITEM;
    }

    public function parentPath(): ?string
    {
        if ($this->path === '') {
            return null;
        }

        return str_contains($this->path, '/') ? Str::beforeLast($this->path, '/') : '';
    }

    public function with(array $defaults): self
    {
        return new self($this->source, $this->type, $this->path, array_replace_recursive($defaults, $this->data),
            $this->body, $this->fileDate, $this->fileOrder);
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->data);
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->data[$key] ?? $default;
    }

    public function string(string $key): ?string
    {
        $value = $this->data[$key] ?? null;

        if ($value === null) {
            return null;
        }

        if (! is_scalar($value)) {
            throw new InvalidContentException($this->source, "[{$key}] must be text");
        }

        return (string) $value;
    }

    public function bool(string $key, bool $default): bool
    {
        $value = $this->data[$key] ?? $default;

        if (! is_bool($value)) {
            throw new InvalidContentException($this->source, "[{$key}] must be true or false");
        }

        return $value;
    }

    /** @return list<string> */
    public function list(string $key): array
    {
        $value = $this->data[$key] ?? [];

        if (is_string($value)) {
            $value = array_map('trim', explode(',', $value));
        }

        if (! is_array($value) || ! array_is_list($value)) {
            throw new InvalidContentException($this->source, "[{$key}] must be a list");
        }

        return array_values(array_filter(array_map(fn ($v) => trim((string) $v), $value), fn ($v) => $v !== ''));
    }

    public function date(string $key = 'date'): ?CarbonImmutable
    {
        $value = $this->data[$key] ?? ($key === 'date' ? $this->fileDate : null);

        if ($value === null || $value instanceof CarbonImmutable) {
            return $value;
        }

        try {
            return is_int($value) ? CarbonImmutable::createFromTimestamp($value) : CarbonImmutable::parse($value);
        } catch (Throwable) {
            throw new InvalidContentException($this->source, "[{$key}] is not a date");
        }
    }

    public function order(): int
    {
        $order = $this->data['order'] ?? $this->fileOrder ?? 0;

        if (! is_int($order)) {
            throw new InvalidContentException($this->source, '[order] must be a whole number');
        }

        return $order;
    }

    public function title(): string
    {
        return $this->string('title') ?? Str::headline($this->path === '' ? 'Home' : basename($this->path));
    }

    /** @return array<string, mixed> the fields without a meaning of their own */
    public function meta(): array
    {
        return array_diff_key($this->data, array_flip(self::RESERVED));
    }
}
