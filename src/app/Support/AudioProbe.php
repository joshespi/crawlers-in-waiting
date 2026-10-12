<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Looks up the size and MIME type of a remote audio file so the RSS
 * enclosure can be accurate. Never throws: a failed probe just returns nulls.
 */
class AudioProbe
{
    /** @return array{audio_bytes: int|null, audio_mime: string|null} column-named, ready to fill an Episode */
    public static function inspect(string $url): array
    {
        try {
            $response = Http::connectTimeout(3)->timeout(5)->head($url);
            $bytes = self::length($response->header('Content-Length'));
            $mime = $response->successful() ? self::mime($response->header('Content-Type')) : null;

            // Some hosts reject HEAD or omit the length; a 1-byte range request reveals the total.
            // Streamed so a host that ignores Range doesn't get its whole file buffered.
            if (! $response->successful() || $bytes === null) {
                $ranged = Http::connectTimeout(3)->timeout(5)->withOptions(['stream' => true])->withHeaders(['Range' => 'bytes=0-0'])->get($url);

                if ($ranged->successful()) {
                    $total = preg_match('#/(\d+)$#', (string) $ranged->header('Content-Range'), $m) ? (int) $m[1] : null;
                    $bytes = $total ?? $bytes;
                    $mime ??= self::mime($ranged->header('Content-Type'));
                }
            }

            return ['audio_bytes' => $bytes, 'audio_mime' => $mime];
        } catch (Throwable) {
            return ['audio_bytes' => null, 'audio_mime' => null];
        }
    }

    private static function length(?string $header): ?int
    {
        return $header !== null && ctype_digit($header) && (int) $header > 0 ? (int) $header : null;
    }

    private static function mime(?string $header): ?string
    {
        $mime = strtolower(trim(explode(';', (string) $header)[0]));

        return str_starts_with($mime, 'audio/') ? $mime : null;
    }
}
