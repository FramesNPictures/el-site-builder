@props(['page'])
@php($trail = $page->ancestors())
@if ($trail->isNotEmpty())
    <nav aria-label="Breadcrumb" {{ $attributes->merge(['class' => 'text-sm text-zinc-500 dark:text-zinc-400']) }}>
        <ol class="flex flex-wrap items-center gap-1.5">
            @foreach ($trail as $crumb)
                <li><a href="{{ $crumb->relativeUrl() }}" class="hover:text-zinc-900 dark:hover:text-white">{{ $crumb->path === '' ? 'Home' : $crumb->title }}</a></li>
                <li aria-hidden="true">/</li>
            @endforeach
            <li aria-current="page" class="text-zinc-700 dark:text-zinc-300">{{ $page->title }}</li>
        </ol>
    </nav>
@endif
