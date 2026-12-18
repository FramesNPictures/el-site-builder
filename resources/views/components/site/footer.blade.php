@props(['page' => null])
<footer class="mt-24 border-t border-zinc-200 bg-zinc-50 dark:border-zinc-800 dark:bg-zinc-900/50">
    <div class="mx-auto grid max-w-6xl gap-8 px-4 py-12 sm:px-6 md:grid-cols-[2fr_3fr]">
        <div class="text-sm text-zinc-600 dark:text-zinc-400">
            <p class="font-semibold text-zinc-900 dark:text-white">{{ $site->name() }}</p>
            @if ($site->block('footer'))
                <div class="prose prose-sm prose-zinc mt-2 dark:prose-invert"><x-site.block key="footer" /></div>
            @elseif ($site->setting('description'))
                <p class="mt-2">{{ $site->setting('description') }}</p>
            @endif
        </div>
        <nav aria-label="Footer" class="md:justify-self-end">
            <x-site.menu name="footer" :current="$page?->path" />
        </nav>
    </div>
    <div class="border-t border-zinc-200 py-6 text-center text-xs text-zinc-500 dark:border-zinc-800">
        &copy; {{ now()->year }} {{ $site->setting('copyright', $site->name()) }}
    </div>
</footer>
