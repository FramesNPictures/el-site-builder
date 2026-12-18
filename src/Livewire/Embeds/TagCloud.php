<?php

namespace Fnp\ElSiteBuilder\Livewire\Embeds;

use Fnp\ElSiteBuilder\Models\Page;
use Fnp\ElSiteBuilder\Models\Term;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * The terms of a taxonomy, with how many pages use each, linking to /{taxonomy}/{slug}.
 *
 *     <livewire:tag-cloud />
 *     <livewire:tag-cloud taxonomy="tags" path="news" />
 */
class TagCloud extends Component
{
    #[Locked]
    public string $taxonomy = 'tags';

    #[Locked]
    public ?string $path = null;

    public function render(): View
    {
        $terms = Term::query()->where('taxonomy', $this->taxonomy)
            ->whereIn('page_path', Page::query()->published()->routable()
                ->when($this->path !== null, fn ($q) => $q->under($this->path, deep: true))->select('path'))
            ->selectRaw('taxonomy, slug, name, count(*) as total')->groupBy('taxonomy', 'slug', 'name')->orderBy('name')->get();

        return view('livewire.site.tag-cloud', ['terms' => $terms]);
    }
}
