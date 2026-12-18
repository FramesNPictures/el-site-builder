<?php

namespace Fnp\ElSiteBuilder\Console;

use Fnp\ElSiteBuilder\Compiler\SiteBuilder;
use Illuminate\Console\Command;
use Symfony\Component\Finder\Finder;
use Throwable;

/**
 * Rebuilds the site whenever sites/content, sites/site.yaml or a layout changes. With Vite's refresh on
 * the site database (vite.config.js), the browser reloads after each build.
 */
class SiteWatchCommand extends Command
{
    protected $signature = 'site:watch {--interval=500 : Milliseconds between checks} {--no-drafts : Leave drafts out}';

    protected $description = 'Rebuild the site database when its sources change';

    public function handle(SiteBuilder $builder): int
    {
        $last = null;
        $this->components->info('Watching sites/ for changes. Press Ctrl+C to stop.');

        while (true) {
            $signature = $this->signature();

            if ($signature !== $last) {
                $last = $signature;
                $started = microtime(true);

                try {
                    $report = $builder->build(includeDrafts: ! $this->option('no-drafts'));
                    $this->line(sprintf('<fg=green>✓</> %s built: %d pages, %d items, %d media in %d ms',
                        now()->format('H:i:s'), $report['pages'], $report['items'], $report['assets'], (microtime(true) - $started) * 1000));

                    foreach ($report['warnings'] as $warning) {
                        $this->line("  <fg=yellow>!</> {$warning}");
                    }
                } catch (Throwable $e) {
                    $this->line('<fg=red>✗</> '.now()->format('H:i:s').' '.$e->getMessage());
                }
            }

            usleep((int) $this->option('interval') * 1000);
        }
    }

    private function signature(): string
    {
        $parts = [];
        $paths = array_filter([base_path(config('site.paths.content')), base_path(config('site.paths.views'))], 'is_dir');

        foreach ((new Finder)->files()->in($paths)->ignoreDotFiles(true) as $file) {
            $parts[] = $file->getPathname().':'.$file->getMTime().':'.$file->getSize();
        }

        $settings = base_path(config('site.paths.settings'));
        $parts[] = is_file($settings) ? filemtime($settings) : 0;

        return md5(implode('|', $parts));
    }
}
