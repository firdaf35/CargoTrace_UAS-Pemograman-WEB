<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class NewsTest extends TestCase
{
    use RefreshDatabase;

    private function rss(): string
    {
        return '<?xml version="1.0" encoding="UTF-8"?><rss version="2.0"><channel><title>feed</title>'
            .'<item><title>Older story - Kompas</title><link>https://news.google.com/rss/articles/old</link><pubDate>Mon, 24 Nov 2026 08:00:00 GMT</pubDate><source url="https://kompas.com">Kompas</source></item>'
            .'<item><title>Port congestion eases - Reuters</title><link>https://news.google.com/rss/articles/new</link><pubDate>Tue, 25 Nov 2026 08:00:00 GMT</pubDate><source url="https://reuters.com">Reuters</source></item>'
            .'<item><title>Evil link - Evil</title><link>javascript:alert(1)</link><pubDate>Tue, 25 Nov 2026 09:00:00 GMT</pubDate><source url="x">Evil</source></item>'
            .'</channel></rss>';
    }

    public function test_feed_is_parsed_cleaned_sorted_and_unsafe_links_dropped(): void
    {
        Http::fake(['*' => Http::response($this->rss(), 200, ['Content-Type' => 'application/rss+xml'])]);

        $this->actingAs(User::factory()->create())->getJson('/news/feed?topic=top')
            ->assertOk()
            ->assertJsonCount(2, 'items') // the javascript: link is dropped
            ->assertJsonPath('items.0.title', 'Port congestion eases')
            ->assertJsonPath('items.0.source', 'Reuters')
            ->assertJsonPath('items.1.title', 'Older story');
    }

    public function test_search_uses_query_and_region(): void
    {
        Http::fake(['*' => Http::response($this->rss(), 200)]);

        $this->actingAs(User::factory()->create())->getJson('/news/feed?q=rupiah&region=us')->assertOk();

        Http::assertSent(fn ($r) => str_contains($r->url(), 'bing.com/news/search')
            && str_contains(urldecode($r->url()), 'q=rupiah')
            && str_contains($r->url(), 'setmkt=en-US'));
    }

    public function test_topic_uses_section_feed_and_logistics_uses_keywords(): void
    {
        Http::fake(['*' => Http::response($this->rss(), 200)]);
        $this->actingAs(User::factory()->create());

        $this->getJson('/news/feed?topic=business')->assertOk();
        Http::assertSent(fn ($r) => str_contains($r->url(), 'bing.com/news/search') && str_contains($r->url(), 'q=bisnis'));

        $this->getJson('/news/feed?topic=logistics&region=us')->assertOk();
        Http::assertSent(fn ($r) => str_contains(urldecode($r->url()), 'logistics OR shipping OR freight OR port'));

        $this->getJson('/news/feed?topic=top')->assertOk();
        Http::assertSent(fn ($r) => str_contains($r->url(), 'bing.com/news?') && str_contains($r->url(), 'format=rss'));
    }

    private function bingRss(): string
    {
        return '<?xml version="1.0" encoding="utf-8"?><rss version="2.0" xmlns:News="https://www.bing.com/rsd.xsd"><channel><title>Bing</title>'
            .'<item><title>Rupiah menguat tipis</title><link>http://www.bing.com/news/apiclick.aspx?ref=FexRss&amp;aid=&amp;url=https%3a%2f%2fwww.example.com%2fartikel%2f1&amp;c=1&amp;mkt=id-id</link><description>x</description>'
            .'<pubDate>Tue, 25 Nov 2026 08:00:00 GMT</pubDate><News:Source>Example News</News:Source><News:Image>http://www.bing.com/th?id=ON.ABC123&amp;pid=News</News:Image></item>'
            .'<item><title>Tracker image on foreign host</title><link>https://www.example.com/artikel/2</link><pubDate>Tue, 25 Nov 2026 07:00:00 GMT</pubDate><News:Source>Other</News:Source><News:Image>https://evil.example.net/pixel.png</News:Image></item>'
            .'</channel></rss>';
    }

    public function test_bing_items_have_real_url_source_and_safe_image(): void
    {
        Http::fake(['*bing.com*' => Http::response($this->bingRss(), 200)]);

        $res = $this->actingAs(User::factory()->create())->getJson('/news/feed?q=rupiah')->assertOk()->assertJsonPath('provider', 'bing');

        $res->assertJsonPath('items.0.url', 'https://www.example.com/artikel/1');   // click-tracking wrapper removed
        $res->assertJsonPath('items.0.source', 'Example News');
        $this->assertStringStartsWith('https://www.bing.com/th?id=ON.ABC123', $res->json('items.0.image'));
        $res->assertJsonPath('items.1.image', null);                                  // images from other hosts are not passed on
    }

    public function test_google_is_used_as_fallback_when_bing_fails(): void
    {
        Http::fake(['*bing.com*' => Http::response('down', 500), '*news.google.com*' => Http::response($this->rss(), 200)]);

        $this->actingAs(User::factory()->create())->getJson('/news/feed?q=fallback')
            ->assertOk()->assertJsonPath('provider', 'google')->assertJsonCount(2, 'items')->assertJsonPath('items.0.image', null);
    }

    public function test_invalid_parameters_are_rejected(): void
    {
        $this->actingAs(User::factory()->create());

        $this->getJson('/news/feed?topic=zzz')->assertStatus(422);
        $this->getJson('/news/feed?region=xx')->assertStatus(422);
        $this->getJson('/news/feed?limit=999')->assertStatus(422);
    }

    public function test_http_error_from_both_providers_returns_503_not_fake_news(): void
    {
        Http::fake(['*' => Http::response('boom', 500)]);

        $this->actingAs(User::factory()->create())->getJson('/news/feed?q=failure')->assertStatus(503)->assertJsonStructure(['message']);
    }

    public function test_invalid_xml_returns_503(): void
    {
        Http::fake(['*' => Http::response('this is not xml', 200)]);

        $this->actingAs(User::factory()->create())->getJson('/news/feed?q=failure')->assertStatus(503);
    }

    public function test_timeout_returns_503(): void
    {
        Http::fake(fn () => throw new ConnectionException('timeout'));

        $this->actingAs(User::factory()->create())->getJson('/news/feed?q=failure')->assertStatus(503);
    }

    public function test_news_requires_login_and_page_renders(): void
    {
        $this->getJson('/news/feed')->assertStatus(401);
        $this->get('/news')->assertRedirect('/login');

        $this->actingAs(User::factory()->create())->get('/news')->assertOk()->assertSee('Auto-updating headlines');
    }

    public function test_theme_toggle_and_interactive_login_are_present(): void
    {
        $this->get('/login')->assertOk()->assertSee('data-theme="dark"', false)->assertSee('modeTabs', false);
        $this->actingAs(User::factory()->create())->get('/dashboard')->assertOk()->assertSee('themeBtn', false)->assertSee('miniMap', false)->assertSee('newsList', false);
    }
}
