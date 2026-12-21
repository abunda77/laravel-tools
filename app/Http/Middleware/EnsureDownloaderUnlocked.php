<?php

namespace App\Http\Middleware;

use App\Support\Downloader\DownloaderAccess;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Menjaga halaman unduh publik: harus sudah memasukkan password.
 * Kalau password belum diatur di .env, halaman dianggap tidak ada (404).
 */
class EnsureDownloaderUnlocked
{
    public function __construct(private readonly DownloaderAccess $access) {}

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->access->passwordConfigured()) {
            abort(404);
        }

        if (! $this->access->isUnlocked($request)) {
            return redirect()->route('downloader.gate');
        }

        return $next($request);
    }
}
