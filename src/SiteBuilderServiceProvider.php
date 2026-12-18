<?php

namespace Fnp\ElSiteBuilder;

use Fnp\ElSiteBuilder\Console\SiteBuildCommand;
use Fnp\ElSiteBuilder\Console\SiteExportCommand;
use Fnp\ElSiteBuilder\Console\SiteNewCommand;
use Fnp\ElSiteBuilder\Console\SiteWatchCommand;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class SiteBuilderServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(SiteApplication::packagePath('config/site.php'), 'site');

        $this->app->singleton(Site::class);

        // The compiled site, read-only
        config(['database.connections.site' => [
            'driver' => 'sqlite',
            'database' => config('site.database'),
            'prefix' => '',
            'foreign_key_constraints' => false,
        ]]);

        // Project views first (sites/views), then the package's defaults
        config(['view.paths' => array_values(array_unique([
            base_path(config('site.paths.views')),
            ...array_filter((array) config('view.paths'), fn ($p) => is_dir($p)),
            SiteApplication::packagePath('resources/views'),
        ]))]);

        // `php artisan make:livewire` and component discovery work in sites/
        config([
            'livewire.class_namespace' => 'Site\\Livewire',
            'livewire.class_path' => app_path('Livewire'),
            'livewire.view_path' => base_path(config('site.paths.views').'/livewire'),
            'livewire.component_locations' => [
                base_path(config('site.paths.views').'/components'),
                base_path(config('site.paths.views').'/livewire'),
            ],
            'livewire.component_namespaces' => [
                'layouts' => base_path(config('site.paths.views').'/layouts'),
                'pages' => base_path(config('site.paths.views').'/pages'),
            ],
        ]);

        $this->registerProjectProviders();
    }

    public function boot(): void
    {
        $this->loadViewsFrom(SiteApplication::packagePath('resources/views'), 'site');

        foreach (config('site.embeds') as $name => $class) {
            Livewire::component('site.'.$name, $class);
        }

        View::composer('*', function ($view) {
            if (! array_key_exists('site', $view->getData())) {
                $view->with('site', $this->app->make(Site::class));
            }
        });

        Blade::directive('setting', fn (string $expression) => "<?php echo e(site()->setting({$expression})); ?>");

        if ($this->app->runningInConsole()) {
            $this->commands([
                SiteBuildCommand::class,
                SiteWatchCommand::class,
                SiteExportCommand::class,
                SiteNewCommand::class,
            ]);

            $this->publishes([SiteApplication::packagePath('resources/views') => base_path(config('site.paths.views'))], 'site-views');
            $this->publishes([SiteApplication::packagePath('config/site.php') => config_path('site.php')], 'site-config');
        }
    }

    /** Service providers of the project: sites/app/Providers/*.php (Site\Providers\*). */
    private function registerProjectProviders(): void
    {
        $directory = app_path('Providers');

        if (! is_dir($directory)) {
            return;
        }

        foreach (glob($directory.'/*.php') as $file) {
            $class = 'Site\\Providers\\'.basename($file, '.php');

            if (class_exists($class)) {
                $this->app->register($class);
            }
        }
    }
}
