<?php

namespace App\Support\Downloader;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

/**
 * Akses halaman unduh publik (/unduh) dengan satu password sederhana.
 *
 * Password dibaca dari config('tools.public_downloader.password').
 * Perangkat yang sudah terbuka diingat lewat session + cookie terenkripsi.
 */
class DownloaderAccess
{
    public const COOKIE_NAME = 'downloader_unlock';

    public const SESSION_KEY = 'downloader.unlocked';

    public function passwordConfigured(): bool
    {
        return filled(config('tools.public_downloader.password'));
    }

    public function passwordMatches(string $candidate): bool
    {
        if (! $this->passwordConfigured()) {
            return false;
        }

        return hash_equals((string) config('tools.public_downloader.password'), $candidate);
    }

    public function isUnlocked(Request $request): bool
    {
        $session = $request->hasSession() ? $request->session() : session();

        if ($session->get(self::SESSION_KEY) === true) {
            return true;
        }

        $cookie = $request->cookie(self::COOKIE_NAME);

        if (! is_string($cookie) || ! hash_equals($this->token(), $cookie)) {
            return false;
        }

        $session->put(self::SESSION_KEY, true);

        return true;
    }

    public function unlock(Request $request): void
    {
        $request->session()->regenerate();
        $request->session()->put(self::SESSION_KEY, true);

        Cookie::queue(self::COOKIE_NAME, $this->token(), $this->rememberMinutes());
    }

    public function forget(Request $request): void
    {
        $request->session()->forget(self::SESSION_KEY);

        Cookie::queue(Cookie::forget(self::COOKIE_NAME));
    }

    /**
     * Token cookie perangkat. Berubah otomatis kalau APP_KEY berganti.
     */
    public function token(): string
    {
        return hash_hmac('sha256', 'downloader-unlocked', (string) config('app.key'));
    }

    public function rememberMinutes(): int
    {
        return max(1, (int) config('tools.public_downloader.remember_days')) * 24 * 60;
    }
}
