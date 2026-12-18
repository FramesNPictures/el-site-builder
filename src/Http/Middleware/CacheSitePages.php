<?php

namespace Fnp\ElSiteBuilder\Http\Middleware;

use Closure;
use Fnp\ElSiteBuilder\Site;
use Illuminate\Http\Request;
use Livewire\Features\SupportDisablingBackButtonCache\SupportDisablingBackButtonCache;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pages are the same for every visitor and only change with a build, so browsers and CDNs may share them
 * (config site.cache), and the build id is their ETag. Not in the local environment.
 */
class CacheSitePages
{
    public function __construct(private readonly Site $site) {}

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $request->isMethodCacheable() || app()->isLocal() || ! in_array($response->getStatusCode(), [200, 301, 302, 404], true)
            || $response->headers->has('Set-Cookie')) {
            return $response;
        }

        // Livewire marks pages with components no-store, for its back button: these pages hold no state
        SupportDisablingBackButtonCache::$disableBackButtonCache = false;

        $response->setPublic();
        $response->setMaxAge((int) config('site.cache.max_age'));
        $response->setSharedMaxAge((int) config('site.cache.s_maxage'));

        if ($response->getStatusCode() === 200) {
            $response->setEtag(md5($this->site->buildId().$request->getRequestUri()));
            $response->isNotModified($request);
        }

        return $response;
    }
}
