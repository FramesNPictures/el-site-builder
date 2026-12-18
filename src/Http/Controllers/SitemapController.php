<?php

namespace Fnp\ElSiteBuilder\Http\Controllers;

use Fnp\ElSiteBuilder\Models\Page;
use Illuminate\Http\Response;
use XMLWriter;

class SitemapController
{
    public function __invoke(): Response
    {
        $xml = new XMLWriter;
        $xml->openMemory();
        $xml->startDocument('1.0', 'UTF-8');
        $xml->startElement('urlset');
        $xml->writeAttribute('xmlns', 'http://www.sitemaps.org/schemas/sitemap/0.9');

        Page::query()->published()->routable()->where('in_sitemap', true)->where('draft', false)
            ->orderBy('path')->each(function (Page $page) use ($xml) {
                $xml->startElement('url');
                $xml->writeElement('loc', $page->url());

                if ($modified = $page->updated ?? $page->date) {
                    $xml->writeElement('lastmod', $modified->toDateString());
                }

                $xml->endElement();
            });

        $xml->endElement();

        return response($xml->outputMemory(), 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
