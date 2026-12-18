<?php

namespace Fnp\ElSiteBuilder\Http\Controllers;

use Fnp\ElSiteBuilder\Site;
use Illuminate\Http\Response;

/** robots.txt: sites/site.yaml `robots` (text), or allow everything; always points at the sitemap. */
class RobotsController
{
    public function __invoke(Site $site): Response
    {
        $rules = $site->setting('robots', "User-agent: *\nAllow: /");

        if (! app()->isProduction() && $site->setting('robots_block_non_production', true)) {
            $rules = "User-agent: *\nDisallow: /";
        }

        return response(rtrim((string) $rules)."\n\nSitemap: ".url('/sitemap.xml')."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
