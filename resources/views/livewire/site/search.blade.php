<div>
    <label class="relative block">
        <span class="sr-only">Search</span>
        <svg class="pointer-events-none absolute left-3 top-1/2 size-5 -translate-y-1/2 text-zinc-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="m20 20-3.5-3.5"/></svg>
        <input type="search" wire:model.live.debounce.250ms="query" placeholder="{{ $placeholder }}" autocomplete="off"
               class="w-full rounded-xl border border-zinc-300 bg-white py-3 pl-11 pr-4 text-base outline-none focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15 dark:border-zinc-700 dark:bg-zinc-900">
    </label>
    @if ($query !== '')
        <ul class="mt-6 divide-y divide-zinc-200 dark:divide-zinc-800" wire:loading.class="opacity-50">
            @forelse ($results as $result)
                <li class="py-4">
                    <a href="/{{ $result->path }}" class="text-lg font-semibold text-zinc-900 hover:underline dark:text-white">{{ $result->title }}</a>
                    <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400 [&_mark]:bg-amber-200/70 [&_mark]:text-inherit dark:[&_mark]:bg-amber-500/30">{!! strip_tags($result->snippet, '<mark>') !!}</p>
                </li>
            @empty
                <li class="py-4 text-zinc-500">Nothing found for “{{ $query }}”.</li>
            @endforelse
        </ul>
    @endif
</div>
