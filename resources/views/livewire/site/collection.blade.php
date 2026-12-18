<div>
    @if ($title)
        <h2 class="mb-6 text-2xl font-bold tracking-tight text-zinc-900 dark:text-white">{{ $title }}</h2>
    @endif
    @if ($tags->isNotEmpty())
        <div class="mb-8 flex flex-wrap gap-2" role="group" aria-label="Filter">
            @foreach ($tags as $tag)
                <button type="button" wire:click="selectTag('{{ $tag->slug }}')" aria-pressed="{{ $activeTag === $tag->slug ? 'true' : 'false' }}"
                    @class(['rounded-full px-3 py-1 text-xs font-medium transition',
                        'bg-brand-600 text-white' => $activeTag === $tag->slug,
                        'bg-zinc-100 text-zinc-700 hover:bg-zinc-200 dark:bg-zinc-800 dark:text-zinc-300' => $activeTag !== $tag->slug])>
                    {{ $tag->name }} <span class="opacity-60">{{ $tag->total }}</span>
                </button>
            @endforeach
        </div>
    @endif
    @if ($entries->isEmpty())
        <p class="text-zinc-500">{{ $empty ?? 'Nothing here yet.' }}</p>
    @else
        <div @class([
            'grid gap-6',
            'sm:grid-cols-2' => (int) $columns >= 2,
            'lg:grid-cols-3' => (int) $columns === 3,
            'lg:grid-cols-4' => (int) $columns >= 4,
            'grid-cols-1 gap-0' => (int) $columns <= 1,
        ])>
            @foreach ($entries as $entry)
                @include($itemView, ['entry' => $entry])
            @endforeach
        </div>
        @if ($entries instanceof \Illuminate\Contracts\Pagination\Paginator && $entries->hasPages())
            <div class="mt-10">{{ $entries->links() }}</div>
        @endif
    @endif
</div>
