@props(['page' => null, 'title' => null, 'description' => null])
@php
    $siteName = $site->name();
    $title = $title ?? $page?->meta('seo_title') ?? $page?->title;
    $fullTitle = $title === null || $page?->path === '' ? ($title && $title !== 'Home' ? $title.' · '.$siteName : $siteName) : $title.' · '.$siteName;
    $description = $description ?? $page?->description ?? $page?->excerpt ?? $site->setting('description');
    $image = $page?->image ? $site->asset($page->image)?->url : $site->setting('image');
    $image = $image && ! str_starts_with($image, 'http') ? url($image) : $image;
    $canonical = $page ? $page->url() : url()->current();
@endphp
<title>{{ $fullTitle }}</title>
@if ($description)
    <meta name="description" content="{{ $description }}">
@endif
<link rel="canonical" href="{{ $canonical }}">
<meta property="og:site_name" content="{{ $siteName }}">
<meta property="og:title" content="{{ $title ?? $siteName }}">
<meta property="og:url" content="{{ $canonical }}">
<meta property="og:type" content="{{ $page?->date ? 'article' : 'website' }}">
@if ($description)
    <meta property="og:description" content="{{ $description }}">
@endif
@if ($image)
    <meta property="og:image" content="{{ $image }}">
    <meta name="twitter:card" content="summary_large_image">
@endif
@if ($page?->draft)
    <meta name="robots" content="noindex">
@endif
@foreach ((array) $site->setting('feeds', []) as $feed)
    <link rel="alternate" type="application/atom+xml" title="{{ $feed['title'] ?? $siteName }}" href="{{ url($feed['url']) }}">
@endforeach
@if ($page?->has_feed)
    <link rel="alternate" type="application/atom+xml" title="{{ $page->title }}" href="{{ url(($page->path === '' ? '' : '/'.$page->path).'/feed.xml') }}">
@endif
@if ($icon = $site->setting('favicon'))
    <link rel="icon" href="{{ $icon }}">
@endif
@if ($page)
    <script type="application/ld+json">{!! json_encode(array_filter([
        '@context' => 'https://schema.org',
        '@type' => $page->date ? 'Article' : ($page->path === '' ? 'WebSite' : 'WebPage'),
        'headline' => $page->date ? $page->title : null,
        'name' => $page->date ? null : ($page->path === '' ? $siteName : $page->title),
        'description' => $description,
        'url' => $canonical,
        'image' => $image,
        'datePublished' => $page->date?->toDateString(),
        'dateModified' => ($page->updated ?? $page->date)?->toDateString(),
        'author' => $page->author ? ['@type' => 'Person', 'name' => $page->author] : null,
    ]), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endif
