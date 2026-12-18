<?php

namespace Fnp\ElSiteBuilder\Tests;

use Fnp\ElSiteBuilder\SiteApplication;
use Fnp\ElSiteBuilder\SiteBuilderServiceProvider;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Livewire\LivewireServiceProvider;

/**
 * Boots a site project the way artisan and public/index.php do, from a copy of tests/Fixtures/project, so tests can
 * change its content.
 */
abstract class TestCase extends BaseTestCase
{
    protected string $project;

    public function createApplication(): Application
    {
        $this->project = sys_get_temp_dir().'/el-site-builder-'.bin2hex(random_bytes(4));
        (new Filesystem)->copyDirectory(__DIR__.'/Fixtures/project', $this->project);

        $app = SiteApplication::configure($this->project)
            ->withProviders([LivewireServiceProvider::class, SiteBuilderServiceProvider::class])
            ->create();
        $app->make(Kernel::class)->bootstrap();

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    protected function tearDown(): void
    {
        $project = $this->project;
        parent::tearDown();
        (new Filesystem)->deleteDirectory($project);
        (new Filesystem)->deleteDirectory(SiteApplication::runtimePath($project));
    }

    protected function content(string $path, string $contents): void
    {
        (new Filesystem)->ensureDirectoryExists(dirname($this->project.'/sites/content/'.$path));
        (new Filesystem)->put($this->project.'/sites/content/'.$path, $contents);
    }

    protected function build(array $options = []): int
    {
        return $this->artisan('site:build', $options)->run();
    }
}
