<?php

namespace Fnp\ElSiteBuilder\Http\Controllers;

use Fnp\ElSiteBuilder\Models\Page;
use Fnp\ElSiteBuilder\Site;
use Illuminate\Http\Response;
use XMLWriter;

/** An Atom feed of the dated pages under a page with `feed: true`, at /{path}/feed.xml. */
class FeedController
{
    public function __invoke(Site $site, ?string $path = null): Response
    {
        $path = trim((string) $path, '/');
        $page = Page::query()->published()->where('path', $path)->where('has_feed', true)->first() ?? abort(404);

        $entries = Page::query()->published()->routable()->under($path, deep: true)->whereNotNull('date')
            ->orderByDesc('date')->limit((int) $page->meta('feed_limit', 20))->get();

        $xml = new XMLWriter;
        $xml->openMemory();
        $xml->setIndent(true);
        $xml->startDocument('1.0', 'UTF-8');
        $xml->startElement('feed');
        $xml->writeAttribute('xmlns', 'http://www.w3.org/2005/Atom');
        $xml->writeElement('title', $page->title.' · '.$site->name());
        $xml->writeElement('id', $page->url());
        $xml->writeElement('updated', ($entries->first()?->date ?? now())->toAtomString());
        $this->link($xml, $page->url(), 'alternate');
        $this->link($xml, url(($path === '' ? '' : '/'.$path).'/feed.xml'), 'self');

        foreach ($entries as $entry) {
            $xml->startElement('entry');
            $xml->writeElement('title', $entry->title);
            $xml->writeElement('id', $entry->url());
            $this->link($xml, $entry->url(), 'alternate');
            $xml->writeElement('updated', ($entry->updated ?? $entry->date)->toAtomString());
            $xml->writeElement('published', $entry->date->toAtomString());
            $xml->startElement('summary');
            $xml->text($entry->summary());
            $xml->endElement();
            $xml->startElement('content');
            $xml->writeAttribute('type', 'html');
            $xml->text(preg_replace('#(src|href)="/(?!/)#', '$1="'.url('/').'/', $entry->body_html));
            $xml->endElement();

            foreach ($entry->tags as $tag) {
                $xml->startElement('category');
                $xml->writeAttribute('term', $tag);
                $xml->endElement();
            }

            $xml->endElement();
        }

        $xml->endElement();

        return response($xml->outputMemory(), 200, ['Content-Type' => 'application/atom+xml; charset=UTF-8']);
    }

    private function link(XMLWriter $xml, string $href, string $rel): void
    {
        $xml->startElement('link');
        $xml->writeAttribute('rel', $rel);
        $xml->writeAttribute('href', $href);
        $xml->endElement();
    }
}
