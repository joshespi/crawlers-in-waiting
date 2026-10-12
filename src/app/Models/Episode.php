<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use League\CommonMark\Extension\Autolink\AutolinkExtension;

class Episode extends Model
{
    use HasFactory;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_SCHEDULED = 'scheduled';
    public const STATUS_LIVE = 'live';

    protected $fillable = [
        'episode_number',
        'season_number',
        'title',
        'slug',
        'description',
        'show_notes',
        'audio_url',
        'audio_bytes',
        'audio_mime',
        'youtube_url',
        'duration_seconds',
        'cover_image_url',
        'published_at',
    ];

    protected $casts = [
        'published_at' => 'datetime',
    ];

    public function scopePublished(Builder $query): Builder
    {
        return $query->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    public function scopeNewest(Builder $query): Builder
    {
        return $query->orderBy('published_at', 'desc');
    }

    public function getDurationFormattedAttribute(): string
    {
        $h = intdiv($this->duration_seconds, 3600);
        $m = intdiv($this->duration_seconds % 3600, 60);
        $s = $this->duration_seconds % 60;

        return $h > 0
            ? sprintf('%d:%02d:%02d', $h, $m, $s)
            : sprintf('%d:%02d', $m, $s);
    }

    public function getEpisodeLabelAttribute(): string
    {
        return "Book {$this->season_number}, Ch. {$this->episode_number}";
    }

    public function getStatusAttribute(): string
    {
        if (! $this->published_at) {
            return self::STATUS_DRAFT;
        }

        return $this->published_at->isFuture() ? self::STATUS_SCHEDULED : self::STATUS_LIVE;
    }

    public function getIsLiveAttribute(): bool
    {
        return $this->status === self::STATUS_LIVE;
    }

    /** published_at in the podcast's own timezone, for display and for the admin form. */
    public function getPublishedLocalAttribute(): ?CarbonInterface
    {
        return $this->published_at?->copy()->timezone(config('podcast.timezone'));
    }

    /** The audio MIME type: what the host told us, else guessed from the file extension. */
    public function getAudioMimeTypeAttribute(): string
    {
        if ($this->audio_mime) {
            return $this->audio_mime;
        }

        $ext = strtolower(pathinfo((string) parse_url((string) $this->audio_url, PHP_URL_PATH), PATHINFO_EXTENSION));

        return match ($ext) {
            'm4a', 'mp4' => 'audio/mp4',
            'ogg' => 'audio/ogg',
            default => 'audio/mpeg',
        };
    }

    /** Show notes rendered from Markdown: raw HTML escaped, bare URLs linked. */
    public function getShowNotesHtmlAttribute(): HtmlString
    {
        return new HtmlString(Str::markdown((string) $this->show_notes, [
            'html_input' => 'escape',
            'allow_unsafe_links' => false,
            'renderer' => ['soft_break' => "<br>\n"],
        ], [new AutolinkExtension]));
    }

    /** Description trimmed for <meta> tags. */
    public function getMetaDescriptionAttribute(): string
    {
        return Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags((string) $this->description))), 157);
    }

    /** The next-older published episode. */
    public function previousEpisode(): ?self
    {
        return $this->adjacent('<', 'desc');
    }

    /** The next-newer published episode. */
    public function nextEpisode(): ?self
    {
        return $this->adjacent('>', 'asc');
    }

    /** Nearest live episode on one side of this one; drafts and scheduled episodes have no neighbours. */
    private function adjacent(string $operator, string $direction): ?self
    {
        if (! $this->is_live) {
            return null;
        }

        // id breaks ties so episodes sharing a timestamp still see each other.
        return static::published()
            ->where(fn (Builder $q) => $q
                ->where('published_at', $operator, $this->published_at)
                ->orWhere(fn (Builder $q) => $q->where('published_at', $this->published_at)->where('id', $operator, $this->id)))
            ->orderBy('published_at', $direction)
            ->orderBy('id', $direction)
            ->first();
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public static function uniqueSlug(string $title): string
    {
        $base = Str::slug($title);
        $slug = $base;
        $i = 2;

        while (static::where('slug', $slug)->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }

        return $slug;
    }
}
