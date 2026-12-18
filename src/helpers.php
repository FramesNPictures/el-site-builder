<?php

use Fnp\ElSiteBuilder\Site;

if (! function_exists('site')) {
    function site(): Site
    {
        return app(Site::class);
    }
}
