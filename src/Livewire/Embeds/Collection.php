<?php

namespace Fnp\ElSiteBuilder\Livewire\Embeds;

use Fnp\ElSiteBuilder\Models\Page;
use Fnp\ElSiteBuilder\Models\Term;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Entries under a path, each shown with an item template (sites/views/items/{template}.blade.php):
 *
 *     <livewire:collection path="news" sort="-date" :limit="3" template="card" />
 *     <livewire:collection path="team" template="person" columns="4" />
 *     <livewire:collection path="news" deep :paginate="10" tag="laravel" />
 *     <livewire:collection path="products" :where='{"category": "tools"}' sort="meta.price" />
 *
 * `path` defaults to the page it is on. With `filter`, visitors can narrow the list by tag.
 */
class Collection extends Component
{
    use WithPagination;

    #[Locked]
    public string $path = '';

    #[Locked]
    public bool $deep = false;

    #[Locked]
    public ?string $sort = null;

    #[Locked]
    public ?int $limit = null;

    #[Locked]
    public ?int $paginate = null;

    #[Locked]
    public string $template = 'card';

    #[Locked]
    public int|string $columns = 3;

    #[Locked]
    public ?string $tag = null;

    #[Locked]
    public string $taxonomy = 'tags';

    #[Locked]
    public array $where = [];

    #[Locked]
    public ?string $title = null;

    #[Locked]
    public ?string $empty = null;

    #[Locked]
    public bool $filter = false;

    #[Locked]
    public bool $includeItems = true;

    public string $activeTag = '';

    public function mount(?string $path = null, ?string $currentPath = null): void
    {
        $this->path = trim($path ?? $currentPath ?? '', '/');
    }

    public function selectTag(string $tag): void
    {
        $this->activeTag = $this->activeTag === $tag ? '' : $tag;
        $this->resetPage();
    }

    public function render(): View
    {
        $query = Page::query()->published()->under($this->path, $this->deep)->sortBy($this->sort ?? '-date,order,title')
            ->when(! $this->includeItems, fn ($q) => $q->where('type', 'page'))
            ->when($this->tag, fn ($q) => $q->tagged($this->tag, $this->taxonomy))
            ->when($this->activeTag !== '', fn ($q) => $q->tagged($this->activeTag, $this->taxonomy));

        foreach ($this->where as $field => $value) {
            $column = in_array($field, ['type', 'layout', 'template'], true) ? $field : 'meta->'.str_replace('.', '->', $field);
            is_array($value) ? $query->whereIn($column, $value) : $query->where($column, $value);
        }

        $entries = match (true) {
            $this->paginate !== null => $query->paginate($this->paginate),
            default => $query->when($this->limit, fn ($q) => $q->limit($this->limit))->get(),
        };

        $tags = $this->filter
            ? Term::query()->where('taxonomy', $this->taxonomy)
                ->whereIn('page_path', Page::query()->published()->under($this->path, $this->deep)->select('path'))
                ->selectRaw('slug, name, count(*) as total')->groupBy('slug', 'name')->orderBy('name')->get()
            : collect();

        return view('livewire.site.collection', [
            'entries' => $entries,
            'tags' => $tags,
            'itemView' => view()->exists('items.'.$this->template) ? 'items.'.$this->template : 'items.card',
        ]);
    }
}
