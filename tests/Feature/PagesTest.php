<?php

namespace Fnp\ElSiteBuilder\Tests\Feature;

use Fnp\ElSiteBuilder\Livewire\Embeds\ContactForm;
use Fnp\ElSiteBuilder\Livewire\Embeds\Search;
use Fnp\ElSiteBuilder\Tests\TestCase;
use Livewire\Livewire;

class PagesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->build();
    }

    public function test_pages_render_with_menus_blocks_and_embeds(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('<title>Fixture Site</title>', false)
            ->assertSee('href="/docs/install"', false)
            ->assertSee('Footer <strong>text</strong>', false)
            ->assertSeeInOrder(['Second post', 'First post']);
    }

    public function test_articles_listings_and_breadcrumbs(): void
    {
        $this->get('/news/first')->assertOk()->assertSee('First post')->assertSee('id="section-one"', false)
            ->assertSee('/tags/laravel"', false)->assertSee('Next');
        $this->get('/news')->assertOk()->assertSee('Second post')->assertDontSee('Scheduled post');
    }

    public function test_drafts_and_scheduled_pages_are_hidden(): void
    {
        $this->get('/news/draft')->assertNotFound();
        $this->get('/news/scheduled')->assertNotFound();
        $this->travelTo('2099-01-02');
        $this->get('/news/scheduled')->assertOk();
    }

    public function test_redirects(): void
    {
        $this->get('/old-news')->assertRedirect('/news');
        $this->get('/first')->assertRedirect('/news/first');
    }

    public function test_items_are_not_pages_and_unknown_paths_are_404(): void
    {
        $this->get('/team/ann')->assertNotFound();
        $this->get('/nothing-here')->assertNotFound()->assertSee('Page not found');
    }

    public function test_taxonomy_pages(): void
    {
        $this->get('/tags/laravel')->assertOk()->assertSee('#Laravel')->assertSee('First post')->assertSee('Second post');
        $this->get('/tags/testing')->assertOk()->assertDontSee('Second post');
        $this->get('/tags/nope')->assertNotFound();
    }

    public function test_feed_sitemap_and_robots(): void
    {
        $this->get('/news/feed.xml')->assertOk()->assertHeader('Content-Type', 'application/atom+xml; charset=UTF-8')
            ->assertSee('<title>First post</title>', false)->assertDontSee('Draft post');
        $this->get('/docs/feed.xml')->assertNotFound();
        $this->get('/sitemap.xml')->assertOk()->assertSee('/news/first</loc>', false)->assertDontSee('team/ann');
        $this->get('/robots.txt')->assertOk()->assertSee('Sitemap: ');
    }

    public function test_search(): void
    {
        $this->assertSame('news/first', Search::search('zebra')[0]->path ?? null, 'prefix match with stemming');
        $this->assertSame([], Search::search('draft'));

        Livewire::test(Search::class)->set('query', 'zebras')->assertSee('First post');
    }

    public function test_contact_form(): void
    {
        Livewire::test(ContactForm::class)
            ->set('name', 'Ann')->set('email', 'bad')->set('message', 'Hello there, friends')
            ->call('send')->assertHasErrors('email')
            ->set('email', 'ann@example.com')->call('send')->assertHasNoErrors()->assertSet('sent', true);
    }

    public function test_pages_are_cacheable_outside_local(): void
    {
        $response = $this->get('/news');

        $this->assertStringContainsString('public', $response->headers->get('Cache-Control'));
        $this->assertNotNull($response->headers->get('ETag'));
        $this->assertNull($response->headers->get('Set-Cookie'));
    }
}
