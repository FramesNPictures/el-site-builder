@props(['page'])
<header {{ $attributes->merge(['class' => 'mb-10']) }}>
    <x-site.breadcrumbs :page="$page" class="mb-6" />
    <h1 class="text-4xl font-bold tracking-tight text-zinc-900 sm:text-5xl dark:text-white">{{ $page->title }}</h1>
    @if ($page->subtitle)
        <p class="mt-4 text-xl text-zinc-600 dark:text-zinc-400">{{ $page->subtitle }}</p>
    @endif
    {{ $slot }}
</header>
