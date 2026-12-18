{{-- Dated pages (news-2026-03-01-title.md, or `date:` in front matter). --}}
<x-site.shell :page="$page">
    <div class="mx-auto max-w-6xl px-4 py-12 sm:px-6 lg:py-16">
        <div class="lg:grid lg:grid-cols-[minmax(0,1fr)_14rem] lg:gap-16">
            <article class="max-w-3xl">
                <x-site.page-header :page="$page">
                    <p class="mt-6 flex flex-wrap items-center gap-x-3 text-sm text-zinc-500 dark:text-zinc-400">
                        <time datetime="{{ $page->date->toDateString() }}">{{ $page->date->isoFormat('LL') }}</time>
                        @if ($page->author)<span aria-hidden="true">·</span><span>{{ $page->author }}</span>@endif
                        <span aria-hidden="true">·</span><span>{{ max(1, (int) round(str_word_count($page->body_text) / 220)) }} min read</span>
                    </p>
                </x-site.page-header>
                @if ($page->image)
                    <x-site.image :src="$page->image" class="mb-10 w-full rounded-2xl" sizes="(min-width: 768px) 768px, 100vw" />
                @endif
                <x-site.body :page="$page" />
                <x-site.tags :page="$page" class="mt-10" />
                @php([$previous, $next] = [$page->sibling(-1), $page->sibling(1)])
                @if ($previous || $next)
                    <nav class="mt-12 grid gap-4 border-t border-zinc-200 pt-8 sm:grid-cols-2 dark:border-zinc-800" aria-label="More">
                        @if ($previous)
                            <a href="{{ $previous->relativeUrl() }}" class="group"><span class="text-xs uppercase tracking-wide text-zinc-500">Previous</span><span class="block font-medium group-hover:underline">{{ $previous->title }}</span></a>
                        @endif
                        @if ($next)
                            <a href="{{ $next->relativeUrl() }}" class="group sm:col-start-2 sm:text-right"><span class="text-xs uppercase tracking-wide text-zinc-500">Next</span><span class="block font-medium group-hover:underline">{{ $next->title }}</span></a>
                        @endif
                    </nav>
                @endif
            </article>
            <aside class="hidden lg:block"><x-site.toc :page="$page" class="sticky top-24" /></aside>
        </div>
    </div>
</x-site.shell>
