<?php

use Fnp\ElSiteBuilder\SiteApplication;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

require __DIR__.'/../vendor/autoload.php';

// Pass stateless: false if routes in sites/routes/web.php need sessions or CSRF tokens.
SiteApplication::create(dirname(__DIR__))->handleRequest(Request::capture());
