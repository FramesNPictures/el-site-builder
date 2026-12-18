{{-- /tags/{slug}: every page with the term. --}}
<x-site.shell :title="'#'.$term->name" :description="'Everything tagged '.$term->name">
    <div class="mx-auto max-w-6xl px-4 py-12 sm:px-6 lg:py-16">
        <p class="text-sm font-medium uppercase tracking-wide text-brand-600 dark:text-brand-400">{{ str($term->taxonomy)->headline() }}</p>
        <h1 class="mt-2 text-4xl font-bold tracking-tight text-zinc-900 dark:text-white">#{{ $term->name }}</h1>
        <div class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($pages as $entry)
                @include(view()->exists('items.'.($entry->template ?? 'card')) ? 'items.'.($entry->template ?? 'card') : 'items.card', ['entry' => $entry])
            @endforeach
        </div>
    </div>
</x-site.shell>
