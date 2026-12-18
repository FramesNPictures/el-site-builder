<?php

namespace Fnp\ElSiteBuilder\Console;

use Fnp\ElSiteBuilder\Models\Page;
use Fnp\ElSiteBuilder\Site;
use Illuminate\Console\Command;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

/**
 * Renders every page to static HTML (for any CDN or static host). Livewire components are rendered as they
 * first appear, but nothing interactive works without the PHP app: use it for sites without forms/search.
 */
class SiteExportCommand extends Command
{
    protected $signature = 'site:export {--out=build/static : Output folder, relative to the project} {--url= : The site URL used in links (default APP_URL)}';

    protected $description = 'Export the built site as static HTML';

    public function handle(Kernel $kernel, Site $site): int
    {
        if (! $site->isBuilt()) {
            $this->components->error('Build the site first: php artisan site:build');

            return self::FAILURE;
        }

        $out = base_path($this->option('out'));
        File::deleteDirectory($out);
        File::ensureDirectoryExists($out);

        if ($url = $this->option('url')) {
            config(['app.url' => $url]);
            url()->forceRootUrl(rtrim($url, '/'));
            url()->forceScheme((string) parse_url($url, PHP_URL_SCHEME) ?: 'https');
        }

        $paths = Page::query()->published()->routable()->where('draft', false)->pluck('path')
            ->merge(Page::query()->published()->where('has_feed', true)->pluck('path')->map(fn ($p) => ltrim($p.'/feed.xml', '/')))
            ->merge(['sitemap.xml', 'robots.txt']);

        foreach ($paths as $path) {
            $response = $kernel->handle(Request::create('/'.$path));
            $file = str_contains(basename($path), '.') ? $out.'/'.$path : rtrim($out.'/'.$path, '/').'/index.html';
            File::ensureDirectoryExists(dirname($file));
            File::put($file, $response->getContent());
            $this->line("  <fg=gray>/{$path}</> {$response->getStatusCode()}");
        }

        File::put($out.'/404.html', $kernel->handle(Request::create('/__not-found__'))->getContent());

        foreach (['build', 'media'] as $directory) {
            if (is_dir(public_path($directory))) {
                File::copyDirectory(public_path($directory), $out.'/'.$directory);
            }
        }

        foreach (File::files(public_path()) as $file) {
            if (! in_array($file->getFilename(), ['index.php', 'hot', '.htaccess'], true)) {
                File::copy($file->getPathname(), $out.'/'.$file->getFilename());
            }
        }

        $this->components->info(count($paths).' files exported to '.$this->option('out'));

        return self::SUCCESS;
    }
}
