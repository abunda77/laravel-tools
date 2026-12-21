<?php

namespace App\Support\Downloader;

use Illuminate\Support\Str;

/**
 * Menebak provider downloader dari sebuah link.
 */
class DownloaderProviderDetector
{
    /**
     * @return string|null Kunci provider pada DownloaderService::providers(), atau null kalau tidak dikenali.
     */
    public static function detect(string $link): ?string
    {
        $host = parse_url(trim($link), PHP_URL_HOST);

        if (! is_string($host) || $host === '') {
            return null;
        }

        $host = Str::lower($host);

        return match (true) {
            Str::contains($host, ['instagram.com', 'instagr.am']) => 'instagram',
            Str::contains($host, ['tiktok.com']) => 'tiktok',
            Str::contains($host, ['facebook.com', 'fb.watch', 'fb.me']) => 'facebook',
            Str::contains($host, ['youtube.com', 'youtu.be']) => self::isYouTubeShort($link) ? 'ytshorts' : 'ytmp4',
            default => null,
        };
    }

    private static function isYouTubeShort(string $link): bool
    {
        $path = (string) parse_url(trim($link), PHP_URL_PATH);

        return Str::contains(Str::lower($path), '/shorts');
    }
}
