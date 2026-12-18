<?php

use Fnp\ElSiteBuilder\Livewire\Embeds\Collection;
use Fnp\ElSiteBuilder\Livewire\Embeds\ContactForm;
use Fnp\ElSiteBuilder\Livewire\Embeds\Gallery;
use Fnp\ElSiteBuilder\Livewire\Embeds\Search;
use Fnp\ElSiteBuilder\Livewire\Embeds\TagCloud;

return [

    /*
    | Where the site's sources live, relative to the project root.
    */
    'paths' => [
        'sites' => 'sites',
        'content' => 'sites/content',
        'views' => 'sites/views',
        'settings' => 'sites/site.yaml',
    ],

    /*
    | The compiled site: built by `php artisan site:build`, read-only afterwards.
    */
    'database' => env('SITE_DATABASE', base_path('.site.sqlite')),

    /*
    | Images and files of sites/content are copied here under their content hash, with resized variants of
    | each image. On Lambda they are uploaded to S3 with the Vite build (serverless.yml).
    */
    'media' => [
        'path' => public_path('media'),
        'url' => env('SITE_MEDIA_URL', '/media'),
    ],

    'images' => [
        'widths' => [480, 960, 1600],
        'format' => 'webp',
        'quality' => 80,
    ],

    /*
    | The Vite entries every page loads.
    */
    'vite' => ['sites/css/app.css', 'sites/js/app.js'],

    /*
    | Cache-Control for public pages (seconds). Off in the local environment.
    */
    'cache' => [
        'max_age' => (int) env('SITE_CACHE_MAX_AGE', 300),
        's_maxage' => (int) env('SITE_CACHE_S_MAXAGE', 3600),
    ],

    /*
    | Components that markdown may embed with <livewire:name … />, besides the project's own classes in
    | sites/app/Livewire/Embeds (Site\Livewire\Embeds\*), which take precedence.
    */
    'embeds' => [
        'collection' => Collection::class,
        'search' => Search::class,
        'contact-form' => ContactForm::class,
        'gallery' => Gallery::class,
        'tag-cloud' => TagCloud::class,
    ],

    /*
    | Contact form recipient; sites/site.yaml `contact.to` overrides it.
    */
    'contact' => [
        'to' => env('SITE_CONTACT_TO'),
    ],

];
