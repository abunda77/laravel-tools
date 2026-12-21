<?php

namespace Tests\Unit\Downloader;

use App\Support\Downloader\DownloaderProviderDetector;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class DownloaderProviderDetectorTest extends TestCase
{
    #[DataProvider('links')]
    public function test_mendeteksi_provider_dari_link(string $link, ?string $expected): void
    {
        $this->assertSame($expected, DownloaderProviderDetector::detect($link));
    }

    /**
     * @return array<string, array{string, string|null}>
     */
    public static function links(): array
    {
        return [
            'instagram reel' => ['https://www.instagram.com/reel/abc123/', 'instagram'],
            'instagram pendek' => ['https://instagr.am/p/abc123/', 'instagram'],
            'tiktok pendek' => ['https://vt.tiktok.com/ZSabc123/', 'tiktok'],
            'tiktok web' => ['https://www.tiktok.com/@user/video/123', 'tiktok'],
            'facebook pendek' => ['https://fb.watch/abc123/', 'facebook'],
            'facebook mobile' => ['https://m.facebook.com/watch/?v=123', 'facebook'],
            'youtube shorts' => ['https://www.youtube.com/shorts/abc123', 'ytshorts'],
            'youtube tonton' => ['https://www.youtube.com/watch?v=abc123', 'ytmp4'],
            'youtube pendek' => ['https://youtu.be/abc123', 'ytmp4'],
            'domain lain' => ['https://example.com/video.mp4', null],
            'bukan url' => ['bukan-link', null],
        ];
    }
}
