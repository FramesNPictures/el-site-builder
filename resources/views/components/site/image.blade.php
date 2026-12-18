@props(['src', 'alt' => null, 'sizes' => '100vw'])
{{-- An image of sites/content by its source path (e.g. $page->image), with its resized variants. --}}
@if ($src && $asset = $site->asset($src))
    <img src="{{ $asset->url }}" @if ($asset->srcset()) srcset="{{ $asset->srcset() }}" sizes="{{ $sizes }}" @endif
         @if ($asset->width) width="{{ $asset->width }}" height="{{ $asset->height }}" @endif
         alt="{{ $alt ?? $asset->alt() }}" loading="lazy" decoding="async" {{ $attributes }}>
@elseif ($src && str_starts_with($src, 'http'))
    <img src="{{ $src }}" alt="{{ $alt }}" loading="lazy" {{ $attributes }}>
@endif
