<?php

namespace App\Support\Downloader;

/**
 * Manifest PWA untuk halaman unduh publik (/unduh).
 */
class DownloaderManifest
{
    public static function toArray(): array
    {
        return [
            'id' => '/unduh',
            'name' => 'Downloader Video',
            'short_name' => 'Downloader',
            'description' => 'Unduh video Instagram, TikTok, Facebook, dan YouTube langsung dari HP.',
            'lang' => 'id',
            'start_url' => '/unduh',
            'scope' => '/unduh',
            'display' => 'standalone',
            'orientation' => 'portrait',
            'background_color' => '#f8f8f8',
            'theme_color' => '#03ac0e',
            'icons' => [
                [
                    'src' => '/icons/downloader-192.png',
                    'sizes' => '192x192',
                    'type' => 'image/png',
                    'purpose' => 'any',
                ],
                [
                    'src' => '/icons/downloader-512.png',
                    'sizes' => '512x512',
                    'type' => 'image/png',
                    'purpose' => 'any',
                ],
                [
                    'src' => '/icons/downloader-maskable-512.png',
                    'sizes' => '512x512',
                    'type' => 'image/png',
                    'purpose' => 'maskable',
                ],
            ],
        ];
    }
}
