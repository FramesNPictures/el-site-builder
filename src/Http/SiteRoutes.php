<?php

namespace Fnp\ElSiteBuilder\Http;

use Fnp\ElSiteBuilder\Http\Controllers\FeedController;
use Fnp\ElSiteBuilder\Http\Controllers\PageController;
use Fnp\ElSiteBuilder\Http\Controllers\RobotsController;
use Fnp\ElSiteBuilder\Http\Controllers\SitemapController;
use Fnp\ElSiteBuilder\Http\Middleware\CacheSitePages;
use Illuminate\Support\Facades\Route;

/**
 * The package's routes, after the project's sites/routes/web.php: feeds, sitemap, robots.txt, then every
 * page of the site (and its redirects and taxonomy pages) through one catch-all route.
 */
final class SiteRoutes
{
    public static function register(): void
    {
        Route::middleware(['web', CacheSitePages::class])->group(function () {
            Route::get('/sitemap.xml', SitemapController::class)->name('site.sitemap');
            Route::get('/robots.txt', RobotsController::class)->name('site.robots');
            Route::get('/{path}/feed.xml', FeedController::class)->where('path', '.*')->name('site.feed');
            Route::get('/feed.xml', FeedController::class)->name('site.feed.home');

            Route::get('/{path?}', PageController::class)
                ->where('path', '^(?!livewire|media/|build/).*')
                ->name('site.page');
        });
    }
}
