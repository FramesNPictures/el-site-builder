<ul class="not-prose flex flex-wrap gap-2">
    @foreach ($terms as $term)
        <li><a href="/{{ $term->taxonomy }}/{{ $term->slug }}" class="rounded-full bg-zinc-100 px-3 py-1 text-sm text-zinc-700 hover:bg-zinc-200 dark:bg-zinc-800 dark:text-zinc-300 dark:hover:bg-zinc-700">#{{ $term->name }} <span class="text-xs opacity-60">{{ $term->total }}</span></a></li>
    @endforeach
</ul>
