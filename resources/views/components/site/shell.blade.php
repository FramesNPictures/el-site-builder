@props(['page' => null, 'title' => null, 'description' => null])
{{-- The HTML document around every page. Override with sites/views/components/site/shell.blade.php,
     or only the parts: site/header, site/footer, site/seo. --}}
<!DOCTYPE html>
<html lang="{{ $site->setting('locale', str_replace('_', '-', app()->getLocale())) }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <x-site.seo :page="$page" :title="$title" :description="$description" />
    <script>
        (() => {
            const theme = localStorage.getItem('theme');
            if (theme === 'dark' || (! theme && matchMedia('(prefers-color-scheme: dark)').matches)) {
                document.documentElement.classList.add('dark');
            }
        })();
    </script>
    @vite(config('site.vite'))
    {{ $head ?? '' }}
</head>
<body class="min-h-screen flex flex-col bg-white text-zinc-800 antialiased dark:bg-zinc-950 dark:text-zinc-200">
    <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded focus:bg-white focus:px-3 focus:py-2">Skip to content</a>
    <x-site.header :page="$page" />
    <main id="main" class="flex-1">
        {{ $slot }}
    </main>
    <x-site.footer :page="$page" />
</body>
</html>
