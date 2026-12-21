<?php

namespace Tests\Feature\Downloader;

use App\Support\Downloader\DownloaderAccess;
use Tests\TestCase;

class DownloaderPwaTest extends TestCase
{
    public function test_manifest_pwa_bisa_diakses_tanpa_password(): void
    {
        config(['tools.public_downloader.password' => null]);

        $response = $this->get('/unduh/manifest.webmanifest');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/manifest+json');

        $manifest = $response->json();

        $this->assertSame('/unduh', $manifest['start_url']);
        $this->assertSame('/unduh', $manifest['scope']);
        $this->assertSame('standalone', $manifest['display']);
        $this->assertSame('Downloader', $manifest['short_name']);
        $this->assertSame('Downloader Video', $manifest['name']);
    }

    public function test_ikon_pwa_tersedia_di_folder_public_dengan_ukuran_benar(): void
    {
        foreach ([
            'icons/downloader-192.png' => '192x192',
            'icons/downloader-512.png' => '512x512',
            'icons/downloader-maskable-512.png' => '512x512',
            'icons/apple-touch-icon.png' => '180x180',
        ] as $path => $expectedSize) {
            $fullPath = public_path($path);

            $this->assertFileExists($fullPath);

            [$width, $height] = getimagesize($fullPath);

            $this->assertSame($expectedSize, $width.'x'.$height, "Ukuran ikon {$path} tidak sesuai.");
        }
    }

    public function test_semua_ikon_yang_tercantum_di_manifest_ada_di_public(): void
    {
        $manifest = $this->get('/unduh/manifest.webmanifest')->json();

        $this->assertNotEmpty($manifest['icons']);

        foreach ($manifest['icons'] as $icon) {
            $this->assertFileExists(public_path(ltrim($icon['src'], '/')));
        }

        $this->assertContains('192x192', array_column($manifest['icons'], 'sizes'));
        $this->assertContains('512x512', array_column($manifest['icons'], 'sizes'));
        $this->assertContains('maskable', array_column($manifest['icons'], 'purpose'));
    }

    public function test_service_worker_dilayani_dengan_header_cakupan_unduh(): void
    {
        $response = $this->get('/unduh/service-worker.js');

        $response->assertOk();
        $response->assertHeader('Service-Worker-Allowed', '/unduh');
        $this->assertStringContainsString('javascript', (string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString('downloader-shell', (string) $response->getContent());
    }

    public function test_halaman_kunci_mendaftarkan_manifest_dan_service_worker(): void
    {
        config(['tools.public_downloader.password' => 'rahasia-uji']);

        $response = $this->get('/unduh/kunci');

        $response->assertOk();
        $response->assertSee('rel="manifest"', false);
        $response->assertSee('/unduh/manifest.webmanifest', false);
        $response->assertSee('apple-touch-icon', false);
        $response->assertSee('navigator.serviceWorker.register', false);
        $response->assertSee("scope: '/unduh'", false);
    }

    public function test_halaman_unduh_punya_tombol_install_dan_petunjuk_ios(): void
    {
        config(['tools.public_downloader.password' => 'rahasia-uji']);

        $response = $this->withCookie(
            DownloaderAccess::COOKIE_NAME,
            app(DownloaderAccess::class)->token(),
        )->get('/unduh');

        $response->assertOk();
        $response->assertSee('data-pwa-install', false);
        $response->assertSee('beforeinstallprompt', false);
        $response->assertSee('data-pwa-ios-hint', false);
    }
}
