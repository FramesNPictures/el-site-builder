@props(['page', 'title' => 'On this page'])
@if (count($page->toc) > 1)
    <nav aria-label="{{ $title }}" {{ $attributes->merge(['class' => 'text-sm']) }}>
        <p class="mb-3 font-semibold text-zinc-900 dark:text-white">{{ $title }}</p>
        <ul class="space-y-2 border-l border-zinc-200 dark:border-zinc-800">
            @foreach ($page->toc as $heading)
                <li style="padding-left: {{ ($heading['level'] - 2) * 0.75 + 0.75 }}rem">
                    <a href="#{{ $heading['id'] }}" class="text-zinc-600 hover:text-zinc-900 dark:text-zinc-400 dark:hover:text-white">{{ $heading['text'] }}</a>
                </li>
            @endforeach
        </ul>
    </nav>
@endif
