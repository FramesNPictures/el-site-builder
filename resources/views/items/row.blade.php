<article class="group relative flex gap-6 border-b border-zinc-200 py-6 dark:border-zinc-800">
    @if ($entry->image)
        <x-site.image :src="$entry->image" class="hidden size-28 shrink-0 rounded-xl object-cover sm:block" sizes="112px" />
    @endif
    <div>
        @if ($entry->date)
            <time datetime="{{ $entry->date->toDateString() }}" class="text-xs text-zinc-500">{{ $entry->date->isoFormat('LL') }}</time>
        @endif
        <h3 class="text-lg font-semibold text-zinc-900 group-hover:underline dark:text-white">
            <a href="{{ $entry->relativeUrl() }}"><span class="absolute inset-0"></span>{{ $entry->title }}</a>
        </h3>
        <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">{{ $entry->summary() }}</p>
    </div>
</article>
