<?php

namespace Tests\Feature\Downloader;

use App\Support\Downloader\DownloaderAccess;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class DownloaderGateTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['tools.public_downloader.password' => 'rahasia-uji']);

        RateLimiter::clear('downloader-gate:127.0.0.1');
    }

    public function test_halaman_unduh_tidak_tersedia_kalau_password_belum_diatur(): void
    {
        config(['tools.public_downloader.password' => null]);

        $this->get('/unduh')->assertNotFound();
        $this->get('/unduh/kunci')->assertNotFound();
    }

    public function test_halaman_unduh_mengalihkan_ke_halaman_kunci_saat_terkunci(): void
    {
        $this->get('/unduh')->assertRedirect('/unduh/kunci');
    }

    public function test_halaman_kunci_menampilkan_form_password(): void
    {
        $this->get('/unduh/kunci')
            ->assertOk()
            ->assertSee('name="password"', false);
    }

    public function test_password_salah_menampilkan_error_dan_tidak_membuka_akses(): void
    {
        $this->from('/unduh/kunci')
            ->post('/unduh/kunci', ['password' => 'salah'])
            ->assertRedirect('/unduh/kunci')
            ->assertSessionHasErrors('password');

        $this->get('/unduh')->assertRedirect('/unduh/kunci');
    }

    public function test_password_benar_membuka_akses_dan_menyimpan_cookie_perangkat(): void
    {
        $token = app(DownloaderAccess::class)->token();

        $response = $this->post('/unduh/kunci', ['password' => 'rahasia-uji']);

        $response->assertRedirect('/unduh');
        $response->assertCookie(DownloaderAccess::COOKIE_NAME, $token);
        $this->get('/unduh')->assertOk();
    }

    public function test_cookie_perangkat_membuka_akses_tanpa_mengetik_password_lagi(): void
    {
        $token = app(DownloaderAccess::class)->token();

        $this->withCookie(DownloaderAccess::COOKIE_NAME, $token)
            ->get('/unduh')
            ->assertOk();
    }

    public function test_cookie_palsu_tidak_membuka_akses(): void
    {
        $this->withCookie(DownloaderAccess::COOKIE_NAME, 'token-palsu')
            ->get('/unduh')
            ->assertRedirect('/unduh/kunci');
    }

    public function test_percobaan_password_dibatasi_setelah_lima_kali_gagal(): void
    {
        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->from('/unduh/kunci')->post('/unduh/kunci', ['password' => 'salah']);
        }

        $this->from('/unduh/kunci')
            ->post('/unduh/kunci', ['password' => 'rahasia-uji'])
            ->assertRedirect('/unduh/kunci')
            ->assertSessionHasErrors('password');

        $this->get('/unduh')->assertRedirect('/unduh/kunci');
    }

    public function test_halaman_kunci_mengalihkan_ke_halaman_unduh_kalau_sudah_terbuka(): void
    {
        $this->withCookie(DownloaderAccess::COOKIE_NAME, app(DownloaderAccess::class)->token())
            ->get('/unduh/kunci')
            ->assertRedirect('/unduh');
    }
}
