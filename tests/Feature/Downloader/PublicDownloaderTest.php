<?php

namespace Tests\Feature\Downloader;

use App\Livewire\Downloader\PublicDownloader;
use App\Models\ApiKey;
use App\Support\Downloader\DownloaderAccess;
use App\Support\Settings\SystemSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use Tests\TestCase;

class PublicDownloaderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['tools.public_downloader.password' => 'rahasia-uji']);

        RateLimiter::clear('downloader-run:127.0.0.1');

        app(SystemSettings::class)->putMany([
            'request_timeout_seconds' => 30,
            'request_retry_times' => 1,
            'request_retry_sleep_ms' => 100,
            'queue_connection' => 'database',
        ]);

        $this->unlockDevice();
    }

    public function test_halaman_unduh_menampilkan_komponen_downloader(): void
    {
        $response = $this->get('/unduh');

        $response->assertOk();
        $response->assertSeeLivewire(PublicDownloader::class);
    }

    public function test_komponen_menolak_permintaan_dari_perangkat_yang_belum_terbuka(): void
    {
        session()->forget(DownloaderAccess::SESSION_KEY);

        Livewire::test(PublicDownloader::class)->set('link', 'https://vt.tiktok.com/ZSabc123/')
            ->call('run')
            ->assertForbidden();
    }

    public function test_link_tiktok_otomatis_memakai_provider_tiktok(): void
    {
        $this->createDownloaderApiKey();
        $this->fakeProviderResponse('tiktok', [
            'title' => 'Sample TikTok',
            'play' => 'https://cdn.example.com/video.mp4',
        ]);

        Livewire::test(PublicDownloader::class)
            ->set('link', 'https://vt.tiktok.com/ZSabc123/')
            ->call('run')
            ->assertHasNoErrors()
            ->assertSet('provider', 'auto')
            ->assertSet('resolvedProvider', 'tiktok')
            ->assertSet('result.title', 'Sample TikTok');

        Http::assertSent(fn ($request) => str_contains($request->url(), '/downloader/tiktok?'));
    }

    public function test_link_youtube_shorts_memakai_provider_ytshorts(): void
    {
        $this->createDownloaderApiKey();
        $this->fakeProviderResponse('ytshorts', [
            'title' => 'Sample Shorts',
            'url' => 'https://cdn.example.com/shorts.mp4',
        ]);

        Livewire::test(PublicDownloader::class)
            ->set('link', 'https://www.youtube.com/shorts/abc123')
            ->call('run')
            ->assertHasNoErrors()
            ->assertSet('resolvedProvider', 'ytshorts');

        Http::assertSent(fn ($request) => str_contains($request->url(), '/downloader/ytshorts?'));
    }

    public function test_link_yang_tidak_dikenali_meminta_pilih_provider_manual(): void
    {
        $this->createDownloaderApiKey();

        Livewire::test(PublicDownloader::class)
            ->set('link', 'https://example.com/video.mp4')
            ->call('run')
            ->assertSet('result', null)
            ->assertSet('errorMessage', 'Provider tidak dikenali dari link ini. Pilih provider secara manual.');
    }

    public function test_pilihan_provider_manual_menimpa_deteksi_otomatis(): void
    {
        $this->createDownloaderApiKey();
        $this->fakeProviderResponse('ytmp4', [
            'title' => 'Sample MP4',
            'url' => 'https://cdn.example.com/video.mp4',
        ]);

        Livewire::test(PublicDownloader::class)
            ->set('link', 'https://www.instagram.com/reel/abc123/')
            ->call('selectProvider', 'ytmp4')
            ->call('run')
            ->assertHasNoErrors()
            ->assertSet('resolvedProvider', 'ytmp4');

        Http::assertSent(fn ($request) => str_contains($request->url(), '/downloader/ytmp4?'));
    }

    public function test_tanpa_api_key_tersimpan_menampilkan_pesan_arahan(): void
    {
        Livewire::test(PublicDownloader::class)
            ->set('link', 'https://vt.tiktok.com/ZSabc123/')
            ->call('run')
            ->assertSet('result', null)
            ->assertSet('errorMessage', 'API key belum diatur. Tambahkan di Settings → API Keys dengan name "downloader_provider".');
    }

    public function test_detail_mentah_baru_tampil_setelah_tombol_detail_ditekan(): void
    {
        $this->createDownloaderApiKey();
        $this->fakeProviderResponse('tiktok', [
            'title' => 'Sample TikTok',
            'play' => 'https://cdn.example.com/video.mp4',
        ]);

        Livewire::test(PublicDownloader::class)
            ->set('link', 'https://vt.tiktok.com/ZSabc123/')
            ->call('run')
            ->assertSee('Download (play)')
            ->assertDontSee('Raw JSON')
            ->call('toggleDetails')
            ->assertSet('showDetails', true)
            ->assertSee('Raw JSON');
    }

    public function test_kiriman_unduh_dibatasi_dua_puluh_per_menit(): void
    {
        $this->createDownloaderApiKey();
        $this->fakeProviderResponse('tiktok', [
            'title' => 'Sample TikTok',
            'play' => 'https://cdn.example.com/video.mp4',
        ]);

        $component = Livewire::test(PublicDownloader::class)
            ->set('link', 'https://vt.tiktok.com/ZSabc123/');

        for ($attempt = 1; $attempt <= 20; $attempt++) {
            $component->call('run')->assertSet('errorMessage', null);
        }

        $component->call('run')->assertSet('result', null);
        $this->assertStringContainsString('Terlalu banyak permintaan', $component->get('errorMessage'));
    }

    private function unlockDevice(): void
    {
        session([DownloaderAccess::SESSION_KEY => true]);
    }

    private function createDownloaderApiKey(): void
    {
        ApiKey::query()->create([
            'name' => 'downloader_provider',
            'label' => 'Downloader Provider',
            'value' => 'saved-api-key',
            'is_active' => true,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function fakeProviderResponse(string $provider, array $data): void
    {
        Http::fake([
            'https://api.ferdev.my.id/downloader/'.$provider.'*' => Http::response([
                'success' => true,
                'status' => 200,
                'author' => 'Feri',
                'data' => $data,
            ], 200),
        ]);
    }
}
