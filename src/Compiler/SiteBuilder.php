<?php

namespace Fnp\ElSiteBuilder\Compiler;

use Fnp\ElSiteBuilder\Site;
use Illuminate\Database\DatabaseManager;
use Illuminate\Support\Facades\File;
use Illuminate\View\Factory as ViewFactory;
use Throwable;

/**
 * Builds the site database next to the live one and swaps it in only when the build succeeds, so a broken
 * file never takes the site down (and a running `site:dev` keeps serving the last good build).
 */
final class SiteBuilder
{
    public function __construct(
        private readonly DatabaseManager $databases,
        private readonly ViewFactory $views,
        private readonly Site $site,
    ) {}

    /**
     * @param  bool  $dryRun  check everything, keep the live database
     * @return array<string, mixed> the compiler's report, plus `database`
     *
     * @throws InvalidContentException
     */
    public function build(bool $includeDrafts = false, bool $dryRun = false): array
    {
        $target = (string) config('site.database');
        $temporary = $target.'.building';
        File::ensureDirectoryExists(dirname($target));
        File::delete($temporary);
        touch($temporary);

        config(['database.connections.site_build' => [
            'driver' => 'sqlite',
            'database' => $temporary,
            'prefix' => '',
            'foreign_key_constraints' => false,
        ]]);

        try {
            $db = $this->databases->connection('site_build');
            SiteSchema::create($db);

            $media = new MediaPublisher(
                contentRoot: base_path(config('site.paths.content')),
                mediaPath: (string) config('site.media.path'),
                mediaUrl: rtrim((string) config('site.media.url'), '/'),
                widths: (array) config('site.images.widths'),
                format: (string) config('site.images.format'),
                quality: (int) config('site.images.quality'),
            );

            $report = $db->transaction(fn () => (new SiteCompiler($db, $media, $this->views, $includeDrafts))->compile(
                base_path(config('site.paths.content')),
                base_path(config('site.paths.settings')),
            ));

            $db->statement("INSERT INTO search(search) VALUES('optimize')");
        } catch (Throwable $e) {
            $this->databases->purge('site_build');
            File::delete($temporary);

            throw $e;
        }

        $this->databases->purge('site_build');

        if ($dryRun) {
            File::delete($temporary);
        } else {
            $this->databases->purge('site');
            rename($temporary, $target);
            $this->site->flush();
        }

        return $report + ['database' => $target];
    }
}
