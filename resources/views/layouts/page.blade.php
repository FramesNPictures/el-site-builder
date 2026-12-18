{{-- The default layout. A page's front matter picks another with `layout: name` (sites/views/layouts/name.blade.php). --}}
<x-site.shell :page="$page">
    <div class="mx-auto max-w-6xl px-4 py-12 sm:px-6 lg:py-16">
        <div @class(['lg:grid lg:grid-cols-[minmax(0,1fr)_14rem] lg:gap-16' => $page->meta('toc', false) && count($page->toc) > 1])>
            <article class="max-w-3xl">
                <x-site.page-header :page="$page" />
                @if ($page->image)
                    <x-site.image :src="$page->image" class="mb-10 w-full rounded-2xl" sizes="(min-width: 768px) 768px, 100vw" />
                @endif
                <x-site.body :page="$page" />
            </article>
            @if ($page->meta('toc', false))
                <aside class="hidden lg:block"><x-site.toc :page="$page" class="sticky top-24" /></aside>
            @endif
        </div>
    </div>
</x-site.shell>
