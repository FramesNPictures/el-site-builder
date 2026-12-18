<?php

namespace Fnp\ElSiteBuilder\Tests\Feature;

use Fnp\ElSiteBuilder\Models\Asset;
use Fnp\ElSiteBuilder\Models\Page;
use Fnp\ElSiteBuilder\Tests\TestCase;

class BuildTest extends TestCase
{
    public function test_builds_the_site(): void
    {
        $this->assertSame(0, $this->build());

        $this->assertSame(['', 'docs', 'docs/install', 'news', 'news/first', 'news/scheduled', 'news/second'],
            Page::query()->orderBy('path')->where('type', 'page')->pluck('path')->all());
        $this->assertFalse(Page::query()->where('path', 'team/ann')->value('routable'));
        $this->assertNull(Page::query()->where('path', 'news/draft')->first(), 'drafts are left out');
        $this->assertSame('article', Page::query()->where('path', 'news/first')->value('layout'));
    }

    public function test_links_and_images_are_resolved(): void
    {
        $this->build();

        $home = Page::query()->where('path', '')->first();
        $this->assertStringContainsString('href="/news"', $home->body_html);
        $this->assertStringContainsString('href="/docs/install"', $home->body_html, 'order prefixes are not in URLs');

        $pixel = Asset::query()->find('pixel.png');
        $this->assertSame(1200, $pixel->width);
        $this->assertSame([480, 960], array_column($pixel->variants, 'width'));
        $this->assertFileExists(public_path(ltrim($pixel->variants[0]['url'], '/')));
        $this->assertStringContainsString('srcset="'.$pixel->variants[0]['url'].' 480w', Page::query()->where('path', 'news/first')->value('body_html'));
    }

    public function test_drafts_are_included_on_request(): void
    {
        $this->build(['--drafts' => true]);

        $this->assertTrue(Page::query()->where('path', 'news/draft')->value('draft'));
    }

    public function test_a_link_to_a_missing_file_stops_the_build(): void
    {
        $this->build();
        $this->content('broken.md', "See [this](nowhere.md).\n");

        $this->artisan('site:build')->expectsOutputToContain('broken.md: links to [nowhere.md]')->assertFailed();
        $this->assertSame(7, Page::query()->where('type', 'page')->count(), 'the live database is unchanged');
    }

    public function test_schemas_are_enforced(): void
    {
        $this->content('team/bob.yaml', "title: Bob\n");

        $this->artisan('site:build')->expectsOutputToContain('team/bob.yaml: [role] is required')->assertFailed();
    }

    public function test_unknown_layouts_stop_the_build(): void
    {
        $this->content('odd.md', "---\nlayout: nope\n---\n");

        $this->artisan('site:build')->expectsOutputToContain('unknown layout [nope]')->assertFailed();
    }

    public function test_duplicate_urls_stop_the_build(): void
    {
        $this->content('news/2026-05-05-first.md', "---\ntitle: Again\n---\n");

        $this->artisan('site:build')->expectsOutputToContain('has the same URL (/news/first)')->assertFailed();
    }

    public function test_unknown_absolute_links_are_warnings(): void
    {
        $this->content('linky.md', "[Somewhere](/somewhere)\n");

        $this->artisan('site:build')->expectsOutputToContain('links to /somewhere')->assertSuccessful();
        $this->artisan('site:build --strict')->assertFailed();
    }

    public function test_builds_a_site_without_media(): void
    {
        unlink($this->project.'/sites/content/pixel.png');
        $this->content('news/2026-01-10-first.md', "---\ntitle: First post\n---\nNo picture.\n");

        $this->assertSame(0, $this->build());
    }
}
