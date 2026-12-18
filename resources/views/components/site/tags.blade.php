@props(['page', 'taxonomy' => 'tags'])
@php($terms = $page->terms($taxonomy))
@if ($terms->isNotEmpty())
    <ul {{ $attributes->merge(['class' => 'flex flex-wrap gap-2']) }}>
        @foreach ($terms as $term)
            <li><a href="{{ $term->url() }}" class="rounded-full bg-zinc-100 px-3 py-1 text-xs font-medium text-zinc-700 hover:bg-zinc-200 dark:bg-zinc-800 dark:text-zinc-300 dark:hover:bg-zinc-700">#{{ $term->name }}</a></li>
        @endforeach
    </ul>
@endif
