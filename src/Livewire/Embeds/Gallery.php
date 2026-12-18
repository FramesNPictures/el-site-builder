<?php

namespace Fnp\ElSiteBuilder\Livewire\Embeds;

use Fnp\ElSiteBuilder\Models\Asset;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * The images of a folder of sites/content, with a lightbox. Alt text and captions come from sidecar files
 * (photo.jpg.yaml: `alt: …`, `caption: …`).
 *
 *     <livewire:gallery folder="work/bridge/photos" columns="3" />
 */
class Gallery extends Component
{
    #[Locked]
    public string $folder = '';

    #[Locked]
    public int|string $columns = 3;

    public function render(): View
    {
        $images = Asset::query()->where('directory', trim($this->folder, '/'))->where('mime', 'like', 'image/%')
            ->orderBy('source')->get();

        return view('livewire.site.gallery', ['images' => $images]);
    }
}
