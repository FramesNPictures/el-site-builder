<div x-data="{ open: null, images: @js($images->map(fn ($i) => ['url' => $i->url, 'alt' => $i->alt(), 'caption' => $i->meta['caption'] ?? null])->values()) }"
     x-on:keydown.escape.window="open = null"
     x-on:keydown.arrow-right.window="if (open !== null) open = (open + 1) % images.length"
     x-on:keydown.arrow-left.window="if (open !== null) open = (open + images.length - 1) % images.length">
    <div @class(['grid gap-3 not-prose', 'grid-cols-2' => true, 'md:grid-cols-3' => (int) $columns === 3, 'md:grid-cols-4' => (int) $columns >= 4])>
        @foreach ($images as $index => $image)
            <button type="button" x-on:click="open = {{ $index }}" class="overflow-hidden rounded-xl focus:outline-none focus:ring-4 focus:ring-brand-500/30">
                <img src="{{ $image->variants[0]['url'] ?? $image->url }}" alt="{{ $image->alt() }}" loading="lazy" class="aspect-square w-full object-cover transition hover:scale-105">
            </button>
        @endforeach
    </div>
    <template x-teleport="body">
        <div x-show="open !== null" x-cloak x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center bg-black/90 p-4" x-on:click.self="open = null" role="dialog" aria-modal="true">
            <figure class="max-h-full max-w-5xl" x-show="open !== null">
                <img :src="open !== null && images[open].url" :alt="open !== null && images[open].alt" class="max-h-[85vh] rounded-lg object-contain">
                <figcaption class="mt-3 text-center text-sm text-zinc-300" x-text="open !== null && (images[open].caption ?? images[open].alt)"></figcaption>
            </figure>
            <button type="button" class="absolute right-4 top-4 rounded-full bg-white/10 p-2 text-white hover:bg-white/20" x-on:click="open = null" aria-label="Close">✕</button>
        </div>
    </template>
</div>
