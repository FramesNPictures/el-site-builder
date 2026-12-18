<?php

namespace Fnp\ElSiteBuilder\Models;

use Carbon\CarbonImmutable;
use Fnp\ElSiteBuilder\Site;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/**
 * A page or data item of sites/content.
 *
 * Front matter fields without a meaning of their own are in `meta`, and read like attributes:
 * `$page->hero['title']`, or `$page->meta('hero.title')`.
 *
 * @property string $path
 * @property ?string $parent_path
 * @property string $type
 * @property string $layout
 * @property ?string $template
 * @property string $title
 * @property ?string $subtitle
 * @property ?string $description
 * @property ?string $excerpt
 * @property ?CarbonImmutable $date
 * @property ?CarbonImmutable $updated
 * @property ?CarbonImmutable $publish_at
 * @property ?string $image
 * @property string $body_html
 * @property string $body_text
 * @property list<array{level: int, id: string, text: string}> $toc
 * @property list<array{name: string, params: array<string, mixed>}> $embeds
 * @property list<string> $tags
 * @property array<string, mixed> $meta
 * @property ?string $redirect_to
 */
class Page extends SiteModel
{
    protected function casts(): array
    {
        return [
            'date' => 'immutable_date',
            'updated' => 'immutable_date',
            'publish_at' => 'immutable_datetime',
            'toc' => 'array',
            'embeds' => 'array',
            'tags' => 'array',
            'meta' => 'array',
            'draft' => 'boolean',
            'routable' => 'boolean',
            'in_sitemap' => 'boolean',
            'has_feed' => 'boolean',
        ];
    }

    /** Front matter fields read like attributes. */
    public function getAttribute($key)
    {
        $value = parent::getAttribute($key);

        if ($value === null && is_string($key) && ! array_key_exists($key, $this->attributes) && ! $this->relationLoaded($key)
            && ! method_exists($this, $key) && $key !== 'meta' && array_key_exists('meta', $this->attributes)) {
            return $this->meta[$key] ?? null;
        }

        return $value;
    }

    public function meta(string $key, mixed $default = null): mixed
    {
        return data_get($this->meta, $key, $default);
    }

    /** Published: not a draft, and its publish_at (if any) has passed. Scheduled pages appear without a rebuild. */
    public function scopePublished(Builder $query): void
    {
        $query->when(! app(Site::class)->showsDrafts(), fn (Builder $q) => $q->where('draft', false))
            ->where(fn (Builder $q) => $q->whereNull('publish_at')->orWhere('publish_at', '<=', now()->toDateTimeString()));
    }

    public function scopeRoutable(Builder $query): void
    {
        $query->where('routable', true);
    }

    /** Entries under a path: its children, or with $deep every descendant. */
    public function scopeUnder(Builder $query, string $path, bool $deep = false): void
    {
        $path = trim($path, '/');

        if (! $deep) {
            $query->where('parent_path', $path);

            return;
        }

        $path === ''
            ? $query->where('path', '!=', '')
            : $query->where('path', 'like', str_replace(['%', '_'], ['\%', '\_'], $path).'/%');
    }

    /** `-date`, `title`, `order`, `meta.price` or `-meta.price`; several separated by commas. */
    public function scopeSortBy(Builder $query, ?string $sort): void
    {
        foreach (array_filter(array_map('trim', explode(',', $sort ?? 'order,title'))) as $field) {
            $direction = str_starts_with($field, '-') ? 'desc' : 'asc';
            $field = ltrim($field, '-+');
            $column = match (true) {
                $field === 'order' => 'sort_order',
                in_array($field, ['date', 'title', 'path', 'updated', 'publish_at'], true) => $field,
                default => 'meta->'.str_replace('.', '->', preg_replace('/^meta\./', '', $field)),
            };

            $query->orderBy($column, $direction);
        }
    }

    public function scopeTagged(Builder $query, string $tag, string $taxonomy = 'tags'): void
    {
        $query->whereIn('path', Term::query()->select('page_path')->where('taxonomy', $taxonomy)->where('slug', $tag));
    }

    public function url(): string
    {
        return url('/'.$this->path);
    }

    public function relativeUrl(): string
    {
        return '/'.$this->path;
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Page::class, 'parent_path', 'path');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Page::class, 'parent_path', 'path')->published()->sortBy(null);
    }

    public function imageAsset(): BelongsTo
    {
        return $this->belongsTo(Asset::class, 'image', 'source');
    }

    /** @return Collection<int, Page> from the home page down to this page's parent */
    public function ancestors(): Collection
    {
        $paths = [];
        $path = $this->path;

        while ($path !== '') {
            $path = str_contains($path, '/') ? substr($path, 0, strrpos($path, '/')) : '';
            $paths[] = $path;
        }

        return static::query()->published()->routable()->whereIn('path', $paths)->get()
            ->sortBy(fn (Page $page) => $page->path === '' ? -1 : substr_count($page->path, '/'))->values();
    }

    /** The previous and next sibling by date (articles), or by order. */
    public function sibling(int $direction): ?Page
    {
        $query = static::query()->published()->routable()->where('parent_path', $this->parent_path)->where('path', '!=', $this->path);

        if ($this->date !== null) {
            return $query->whereNotNull('date')
                ->where('date', $direction < 0 ? '<' : '>', $this->getRawOriginal('date'))
                ->orderBy('date', $direction < 0 ? 'desc' : 'asc')->first();
        }

        return $query->where('sort_order', $direction < 0 ? '<' : '>', $this->sort_order)
            ->orderBy('sort_order', $direction < 0 ? 'desc' : 'asc')->first();
    }

    public function terms(string $taxonomy = 'tags'): Collection
    {
        return Term::query()->where('page_path', $this->path)->where('taxonomy', $taxonomy)->orderBy('name')->get();
    }

    public function summary(): string
    {
        return $this->excerpt ?? $this->description ?? str($this->body_text)->squish()->limit(200)->toString();
    }
}
