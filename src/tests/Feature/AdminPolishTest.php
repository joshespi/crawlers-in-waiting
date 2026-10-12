<?php

namespace Tests\Feature;

use App\Models\Episode;
use App\Models\User;
use App\Support\AudioProbe;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AdminPolishTest extends TestCase
{
    use RefreshDatabase;

    private function fakeHttp(array|callable $stubs): void
    {
        Http::swap(new \Illuminate\Http\Client\Factory);
        Http::fake($stubs);
    }

    private function payload(array $overrides = []): array
    {
        return $overrides + [
            'episode_number'   => 1,
            'season_number'    => 1,
            'title'            => 'Timezone Test',
            'description'      => 'Desc.',
            'audio_url'        => 'https://cdn.example.com/ep.mp3',
            'duration_seconds' => 1200,
        ];
    }

    public function test_publish_date_is_entered_in_podcast_timezone_and_stored_as_utc(): void
    {
        config(['podcast.timezone' => 'America/Denver']);

        $this->actingAs(User::factory()->create())
            ->post(route('admin.episodes.store'), $this->payload(['published_at' => '2026-07-01T20:00']))
            ->assertRedirect();

        // 8pm MDT (UTC-6) = 02:00 UTC next day
        $this->assertSame('2026-07-02 02:00:00', Episode::first()->published_at->utc()->format('Y-m-d H:i:s'));
    }

    public function test_edit_form_shows_publish_date_back_in_podcast_timezone(): void
    {
        config(['podcast.timezone' => 'America/Denver']);
        $episode = Episode::factory()->create(['published_at' => '2026-07-02 02:00:00']);

        $this->actingAs(User::factory()->create())
            ->get(route('admin.episodes.edit', $episode))
            ->assertSee('value="2026-07-01T20:00"', false)
            ->assertSee('America/Denver');
    }

    public function test_status_attribute(): void
    {
        $this->assertSame('draft', Episode::factory()->draft()->make()->status);
        $this->assertSame('scheduled', Episode::factory()->make(['published_at' => now()->addDay()])->status);
        $this->assertSame('live', Episode::factory()->make(['published_at' => now()->subDay()])->status);
    }

    public function test_index_shows_status_badges(): void
    {
        Episode::factory()->draft()->create();
        Episode::factory()->create(['published_at' => now()->addDay()]);
        Episode::factory()->create(['published_at' => now()->subDay()]);

        $this->actingAs(User::factory()->create())
            ->get(route('admin.episodes.index'))
            ->assertSee('DRAFT')
            ->assertSee('SCHEDULED')
            ->assertSee('LIVE');
    }

    public function test_saving_an_episode_records_audio_size_and_type(): void
    {
        $this->fakeHttp(['cdn.example.com/*' => Http::response('', 200, ['Content-Length' => '987654', 'Content-Type' => 'audio/mpeg'])]);

        $this->actingAs(User::factory()->create())
            ->post(route('admin.episodes.store'), $this->payload());

        $this->assertDatabaseHas('episodes', ['slug' => 'timezone-test', 'audio_bytes' => 987654, 'audio_mime' => 'audio/mpeg']);
    }

    public function test_failed_reprobe_keeps_existing_audio_meta_but_new_url_clears_it(): void
    {
        $this->fakeHttp(fn () => throw new \Illuminate\Http\Client\ConnectionException('down'));
        $episode = Episode::factory()->create(['audio_bytes' => null, 'audio_mime' => 'audio/mp4']);
        $admin = User::factory()->create();
        $payload = $this->payload(['audio_url' => $episode->audio_url, 'title' => $episode->title]);

        $this->actingAs($admin)->put(route('admin.episodes.update', $episode), $payload);
        $this->assertSame('audio/mp4', $episode->fresh()->audio_mime);

        $this->actingAs($admin)->put(route('admin.episodes.update', $episode), array_merge($payload, ['audio_url' => 'https://cdn.example.com/new.mp3']));
        $this->assertNull($episode->fresh()->audio_mime);
    }

    public function test_audio_probe_falls_back_to_range_request(): void
    {
        $this->fakeHttp([
            'cdn.example.com/*' => Http::sequence()
                ->push('', 405)
                ->push('x', 206, ['Content-Range' => 'bytes 0-0/5555', 'Content-Type' => 'audio/mp4']),
        ]);

        $this->assertSame(['audio_bytes' => 5555, 'audio_mime' => 'audio/mp4'], AudioProbe::inspect('https://cdn.example.com/a.m4a'));
    }

    public function test_audio_probe_never_throws(): void
    {
        $this->fakeHttp(fn () => throw new \Illuminate\Http\Client\ConnectionException('down'));

        $this->assertSame(['audio_bytes' => null, 'audio_mime' => null], AudioProbe::inspect('https://cdn.example.com/a.mp3'));
    }
}
