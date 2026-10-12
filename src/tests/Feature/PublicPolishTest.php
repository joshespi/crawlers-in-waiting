<?php

namespace Tests\Feature;

use App\Models\Episode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPolishTest extends TestCase
{
    use RefreshDatabase;

    private function live(array $attrs = []): Episode
    {
        return Episode::factory()->create($attrs + ['published_at' => now()->subDay()]);
    }

    public function test_page_titles_include_the_show_name(): void
    {
        $episode = $this->live(['title' => 'Donut Day']);

        $this->get("/episodes/{$episode->slug}")->assertSee('<title>Donut Day · Crawlers in Waiting</title>', false);
        $this->get('/about')->assertSee('<title>About · Crawlers in Waiting</title>', false);
        $this->get('/')->assertSee('<title>Crawlers in Waiting — A Dungeon Crawler Carl Read-Along Podcast</title>', false);
    }

    public function test_episode_meta_description_is_trimmed_and_uses_cover_for_og_image(): void
    {
        $episode = $this->live([
            'description' => str_repeat('word ', 100),
            'cover_image_url' => 'https://cdn.example.com/cover.png',
        ]);

        $response = $this->get("/episodes/{$episode->slug}");

        $response->assertSee('<meta property="og:image" content="https://cdn.example.com/cover.png">', false);
        $response->assertSee('<meta property="og:type" content="article">', false);
        $this->assertLessThanOrEqual(160, mb_strlen($episode->meta_description));
        $response->assertSee('<meta name="description" content="' . e($episode->meta_description) . '">', false);
    }

    public function test_show_notes_render_markdown_links_and_escape_html(): void
    {
        $episode = $this->live(['show_notes' => "See https://example.com/page and [Wiki](https://example.org)\n\n<script>alert(1)</script>"]);

        $this->get("/episodes/{$episode->slug}")
            ->assertSee('<a href="https://example.com/page">', false)
            ->assertSee('<a href="https://example.org">Wiki</a>', false)
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_show_page_links_previous_and_next_episodes(): void
    {
        $old = $this->live(['title' => 'Oldest One', 'published_at' => now()->subDays(3)]);
        $mid = $this->live(['title' => 'Middle One', 'published_at' => now()->subDays(2)]);
        $new = $this->live(['title' => 'Newest One', 'published_at' => now()->subDay()]);
        Episode::factory()->create(['title' => 'Hidden Future', 'published_at' => now()->addDay()]);

        $this->get("/episodes/{$mid->slug}")
            ->assertSee(route('episodes.show', $old), false)
            ->assertSee(route('episodes.show', $new), false);

        $this->get("/episodes/{$new->slug}")
            ->assertSee('Middle One')
            ->assertDontSee('Hidden Future')
            ->assertDontSee('NEXT');
    }

    public function test_youtube_link_shown_when_present(): void
    {
        $with = $this->live(['youtube_url' => 'https://www.youtube.com/watch?v=abc']);
        $without = $this->live(['youtube_url' => null]);

        $this->get("/episodes/{$with->slug}")->assertSee('Watch on YouTube');
        $this->get("/episodes/{$without->slug}")->assertDontSee('Watch on YouTube');
    }

    public function test_listen_buttons_only_show_configured_platforms(): void
    {
        config(['listen.apple' => 'https://podcasts.apple.com/x', 'listen.spotify' => null]);

        $this->get('/')
            ->assertSee('https://podcasts.apple.com/x', false)
            ->assertDontSee('Spotify');
    }

    public function test_guest_cannot_see_draft_but_admin_gets_a_preview(): void
    {
        $draft = Episode::factory()->draft()->create(['title' => 'Secret Draft']);

        $this->get("/episodes/{$draft->slug}")->assertNotFound();

        $this->actingAs(User::factory()->create())
            ->get("/episodes/{$draft->slug}")
            ->assertOk()
            ->assertSee('DRAFT PREVIEW');
    }

    public function test_prev_next_work_when_episodes_share_a_timestamp(): void
    {
        $at = now()->subDay();
        $a = $this->live(['title' => 'Twin A', 'published_at' => $at]);
        $b = $this->live(['title' => 'Twin B', 'published_at' => $at]);

        $this->assertSame($b->id, $a->nextEpisode()?->id);
        $this->assertSame($a->id, $b->previousEpisode()?->id);
        $this->assertNull($a->previousEpisode());
        $this->assertNull($b->nextEpisode());
    }

    public function test_canonical_keeps_page_number_on_paginated_index(): void
    {
        foreach (range(1, 13) as $i) { // the factory only has 10 unique titles
            Episode::create([
                'episode_number' => $i, 'season_number' => 1, 'title' => "Ep $i", 'slug' => "ep-$i",
                'description' => 'd', 'audio_url' => 'https://cdn.example.com/a.mp3',
                'duration_seconds' => 60, 'published_at' => now()->subDays($i),
            ]);
        }

        $this->get('/')->assertSee('<link rel="canonical" href="' . url('/') . '">', false);
        $this->get('/?page=2')->assertSee('<link rel="canonical" href="' . url('/') . '?page=2">', false);
    }

    public function test_500_page_renders_without_vite_or_routes(): void
    {
        $html = view('errors.500')->render();

        $this->assertStringContainsString('The dungeon collapsed', $html);
        $this->assertStringNotContainsString('/build/', $html);
    }

    public function test_themed_404_page(): void
    {
        $this->get('/nope')->assertNotFound()->assertSee('Floor not found');
    }

    public function test_publish_dates_display_in_podcast_timezone(): void
    {
        config(['podcast.timezone' => 'America/Denver']);
        // 02:30 UTC on Mar 2 is still Mar 1 evening in Denver.
        $this->live(['published_at' => '2026-03-02 02:30:00']);

        $this->get('/')->assertSee('Mar 1, 2026');
    }

    public function test_rss_feed_has_nested_category_clean_titles_and_enclosure_meta(): void
    {
        $this->live([
            'title' => 'Plain Title',
            'audio_url' => 'https://cdn.example.com/a.m4a',
            'audio_bytes' => 12345,
            'audio_mime' => null,
        ]);

        $xml = $this->get('/feed.rss')->assertOk()->getContent();

        $this->assertStringContainsString('<itunes:category text="Arts">', $xml);
        $this->assertStringContainsString('<itunes:category text="Books"/>', $xml);
        $this->assertStringContainsString('<title>Plain Title</title>', $xml);
        $this->assertStringNotContainsString('Ch. ', $xml);
        $this->assertStringContainsString('type="audio/mp4" length="12345"', $xml);
        $this->assertStringContainsString('<itunes:episodeType>full</itunes:episodeType>', $xml);
        $this->assertNotFalse(simplexml_load_string($xml), 'feed must be well-formed XML');
    }
}
