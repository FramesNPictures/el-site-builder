<?php

namespace Fnp\ElSiteBuilder\Console;

use Fnp\ElSiteBuilder\Compiler\InvalidContentException;
use Fnp\ElSiteBuilder\Compiler\SiteBuilder;
use Illuminate\Console\Command;

class SiteBuildCommand extends Command
{
    protected $signature = 'site:build
        {--drafts : Include drafts (for previews; never deploy a build with drafts)}
        {--check : Check the content without changing the live database}
        {--strict : Treat warnings (links to unknown paths) as errors}';

    protected $description = 'Compile sites/content and sites/site.yaml into the site database';

    public function handle(SiteBuilder $builder): int
    {
        $started = microtime(true);

        try {
            $report = $builder->build((bool) $this->option('drafts'), (bool) $this->option('check'));
        } catch (InvalidContentException $e) {
            $this->components->error($e->getMessage());

            return self::FAILURE;
        }

        foreach ($report['warnings'] as $warning) {
            $this->components->warn($warning);
        }

        $this->components->twoColumnDetail('<fg=gray>Pages / items</>', "{$report['pages']} / {$report['items']}");
        $this->components->twoColumnDetail('<fg=gray>Blocks</>', (string) $report['blocks']);
        $this->components->twoColumnDetail('<fg=gray>Media</>', $report['assets'].($report['pruned'] ? " ({$report['pruned']} old removed)" : ''));
        $this->components->twoColumnDetail('<fg=gray>Menu items / redirects / terms</>', "{$report['navigation']} / {$report['redirects']} / {$report['terms']}");

        $time = round((microtime(true) - $started) * 1000).' ms';

        if ($this->option('strict') && $report['warnings'] !== []) {
            $this->components->error('Build has warnings (--strict).');

            return self::FAILURE;
        }

        $this->components->info($this->option('check')
            ? "Content is valid ({$time}); the live database was not changed."
            : "Site built in {$time}: ".str_replace(base_path().'/', '', $report['database']).($this->option('drafts') ? ' (with drafts)' : ''));

        return self::SUCCESS;
    }
}
