<?php

namespace Fnp\ElSiteBuilder;

use Fnp\ElSiteBuilder\Http\SiteRoutes;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\ApplicationBuilder;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/**
 * Boots the Laravel application of a site project.
 *
 * The project holds only its content and theme (sites/), so everything else comes from here: the base path
 * is the project, the app path is sites/app (namespace Site\), and the routes are sites/routes/*.php
 * followed by the package's own (feeds, sitemap, then every page of sites/content).
 *
 * Nothing it writes lives in the project: storage (compiled views, logs, file cache) and the bootstrap cache
 * (packages, services, cached config and routes) go to a folder of the system temp directory, one per project
 * (runtimePath()), unless LARAVEL_STORAGE_PATH says otherwise. The compiled site is .site.sqlite in the project.
 *
 * In the project's artisan and public/index.php:
 *
 *     SiteApplication::create(dirname(__DIR__))
 */
final class SiteApplication
{
    /**
     * @param  bool  $stateless  No sessions and no CSRF tokens: the pages are the same for everyone, so they can be
     *                           cached by a CDN, and Livewire still signs component state with APP_KEY. Turn it off
     *                           when the project's own routes need sessions (logins, flashed messages).
     */
    public static function configure(string $basePath, bool $stateless = true): ApplicationBuilder
    {
        $basePath = rtrim($basePath, '/');
        $sites = $basePath.'/sites';

        $builder = Application::configure($basePath)
            ->withRouting(
                web: is_file($sites.'/routes/web.php') ? $sites.'/routes/web.php' : null,
                commands: is_file($sites.'/routes/console.php') ? $sites.'/routes/console.php' : null,
                health: '/up',
                then: fn () => SiteRoutes::register(),
            )
            ->withCommands(is_dir($sites.'/app/Console/Commands') ? [$sites.'/app/Console/Commands'] : [])
            ->withMiddleware(function (Middleware $middleware) use ($stateless): void {
                if ($stateless) {
                    $middleware->web(remove: [StartSession::class, ShareErrorsFromSession::class, PreventRequestForgery::class]);
                }
            })
            ->withExceptions(function (): void {});

        $runtime = self::runtimePath($basePath);
        $storage = $_ENV['LARAVEL_STORAGE_PATH'] ?? $_SERVER['LARAVEL_STORAGE_PATH'] ?? $runtime.'/storage';
        self::ensureDirectories($runtime, $storage);

        // Project code lives in sites/app, autoloaded as Site\ by the project's composer.json
        (fn () => $this->app->useAppPath($sites.'/app')->useBootstrapPath($runtime)->useStoragePath($storage))->call($builder);

        return $builder;
    }

    public static function create(string $basePath, bool $stateless = true): Application
    {
        return self::configure($basePath, $stateless)->create();
    }

    /** Where a project's storage and bootstrap cache live: the system temp directory, one folder per project. */
    public static function runtimePath(string $basePath): string
    {
        return rtrim(sys_get_temp_dir(), '/').'/el-site-builder/'.substr(md5(rtrim($basePath, '/')), 0, 12);
    }

    /** Laravel expects these to exist; the temp directory may have been cleared since the last request. */
    private static function ensureDirectories(string $runtime, string $storage): void
    {
        if (is_dir($storage.'/framework/views') && is_dir($runtime.'/cache')) {
            return;
        }

        foreach ([$runtime.'/cache', $storage.'/app', $storage.'/logs', $storage.'/framework/cache/data', $storage.'/framework/sessions', $storage.'/framework/views'] as $directory) {
            is_dir($directory) || @mkdir($directory, 0755, true);
        }
    }

    /** The package's own directory. */
    public static function packagePath(string $path = ''): string
    {
        return dirname(__DIR__).($path === '' ? '' : '/'.ltrim($path, '/'));
    }
}
