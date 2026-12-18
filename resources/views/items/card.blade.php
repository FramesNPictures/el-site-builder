{{-- One entry in a collection. $entry is a Fnp\ElSiteBuilder\Models\Page. --}}
<article class="group relative flex flex-col overflow-hidden rounded-2xl border border-zinc-200 bg-white transition hover:-translate-y-0.5 hover:shadow-lg dark:border-zinc-800 dark:bg-zinc-900">
    @if ($entry->image)
        <x-site.image :src="$entry->image" class="aspect-[16/9] w-full object-cover" sizes="(min-width: 1024px) 384px, (min-width: 640px) 50vw, 100vw" />
    @endif
    <div class="flex flex-1 flex-col p-6">
        @if ($entry->date)
            <time datetime="{{ $entry->date->toDateString() }}" class="text-xs font-medium uppercase tracking-wide text-zinc-500">{{ $entry->date->isoFormat('LL') }}</time>
        @endif
        <h3 class="mt-2 text-lg font-semibold text-zinc-900 dark:text-white">
            @if ($entry->routable)
                <a href="{{ $entry->relativeUrl() }}"><span class="absolute inset-0"></span>{{ $entry->title }}</a>
            @else
                {{ $entry->title }}
            @endif
        </h3>
        <p class="mt-2 line-clamp-3 text-sm text-zinc-600 dark:text-zinc-400">{{ $entry->summary() }}</p>
    </div>
</article>
