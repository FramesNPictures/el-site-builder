{{-- The home page layout (front matter of sites/content/index.md: hero, features). Change it freely. --}}
<x-site.shell :page="$page">
    <section class="bg-zinc-50 dark:bg-zinc-900/50">
        <div class="mx-auto max-w-6xl px-4 py-24 sm:px-6 lg:py-32">
            <h1 class="max-w-3xl text-5xl font-bold tracking-tight text-zinc-900 sm:text-6xl dark:text-white">{{ $page->hero['title'] ?? $page->title }}</h1>
            @if (! empty($page->hero['lead']))
                <p class="mt-6 max-w-2xl text-lg text-zinc-600 dark:text-zinc-400">{{ $page->hero['lead'] }}</p>
            @endif
            <div class="mt-10 flex flex-wrap gap-3">
                @foreach ($page->hero['actions'] ?? [] as $action)
                    <a href="{{ $action['url'] }}" class="rounded-lg bg-brand-600 px-5 py-3 text-sm font-semibold text-white hover:bg-brand-700">{{ $action['label'] }}</a>
                @endforeach
            </div>
        </div>
    </section>

    @if ($page->features)
        <section class="mx-auto grid max-w-6xl gap-8 px-4 py-16 sm:grid-cols-3 sm:px-6">
            @foreach ($page->features as $feature)
                <div>
                    <h2 class="font-semibold text-zinc-900 dark:text-white">{{ $feature['title'] }}</h2>
                    <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-400">{{ $feature['text'] }}</p>
                </div>
            @endforeach
        </section>
    @endif

    <div class="mx-auto max-w-6xl px-4 pb-16 sm:px-6">
        <x-site.body :page="$page" />
    </div>
</x-site.shell>
