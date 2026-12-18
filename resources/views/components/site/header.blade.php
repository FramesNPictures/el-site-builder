@props(['page' => null])
<header x-data="{ open: false }" class="sticky top-0 z-40 border-b border-zinc-200/80 bg-white/85 backdrop-blur dark:border-zinc-800 dark:bg-zinc-950/85">
    <div class="mx-auto flex h-16 max-w-6xl items-center gap-6 px-4 sm:px-6">
        <a href="/" class="flex items-center gap-2 font-semibold tracking-tight text-zinc-900 dark:text-white">
            @if ($logo = $site->setting('logo'))
                <img src="{{ $logo }}" alt="" class="h-7 w-auto">
            @endif
            <span>{{ $site->name() }}</span>
        </a>
        <nav class="ml-auto hidden md:block" aria-label="Main">
            <x-site.menu name="header" :current="$page?->path" />
        </nav>
        <div class="ml-auto flex items-center gap-1 md:ml-0">
            <x-site.theme-toggle />
            <button type="button" class="rounded-md p-2 md:hidden" x-on:click="open = ! open" :aria-expanded="open" aria-label="Menu">
                <svg class="size-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16"/></svg>
            </button>
        </div>
    </div>
    <nav x-show="open" x-cloak x-transition class="border-t border-zinc-200 px-4 py-3 md:hidden dark:border-zinc-800" aria-label="Main">
        <x-site.menu name="header" :current="$page?->path" vertical />
    </nav>
</header>
