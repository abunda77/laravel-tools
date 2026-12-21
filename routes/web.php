<?php

use App\Services\QrCodeTemporaryFileService;
use App\Support\Downloader\DownloaderAccess;
use App\Support\Downloader\DownloaderManifest;
use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Livewire\Volt\Volt;

Route::view('/', 'home.index');

// Halaman unduh publik (/unduh) — dilindungi satu password sederhana, di luar login admin.
Route::get('unduh/manifest.webmanifest', fn () => response()
    ->json(DownloaderManifest::toArray(), 200, ['Content-Type' => 'application/manifest+json']))
    ->name('downloader.manifest');

Route::get('unduh/service-worker.js', fn () => response()
    ->view('downloader.service-worker')
    ->header('Content-Type', 'text/javascript; charset=utf-8')
    ->header('Service-Worker-Allowed', '/unduh')
    ->header('Cache-Control', 'no-cache, no-store, must-revalidate'))
    ->name('downloader.service-worker');

Route::get('unduh/kunci', function (Request $request, DownloaderAccess $access): ViewContract|RedirectResponse {
    abort_unless($access->passwordConfigured(), 404);

    if ($access->isUnlocked($request)) {
        return redirect()->route('downloader.public');
    }

    return view('downloader.gate');
})->name('downloader.gate');

Route::post('unduh/kunci', function (Request $request, DownloaderAccess $access): RedirectResponse {
    abort_unless($access->passwordConfigured(), 404);

    $throttleKey = 'downloader-gate:'.$request->ip();

    if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
        return back()->withErrors([
            'password' => 'Terlalu banyak percobaan. Coba lagi dalam '.RateLimiter::availableIn($throttleKey).' detik.',
        ]);
    }

    $password = (string) $request->input('password', '');

    if ($password === '' || ! $access->passwordMatches($password)) {
        RateLimiter::hit($throttleKey, 60);

        return back()->withErrors(['password' => 'Password salah.']);
    }

    RateLimiter::clear($throttleKey);
    $access->unlock($request);

    return redirect()->route('downloader.public');
})->name('downloader.gate.submit');

Route::middleware('downloader.unlock')->group(function (): void {
    Route::view('unduh', 'downloader.public')->name('downloader.public');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');
    Route::view('workspace/chatbot', 'workspace.chatbot')->name('workspace.chatbot');
    Route::view('external-api', 'external-api')->name('external-api');
    Route::view('external-api/ytshorts', 'external-api.ytshorts')->name('external-api.ytshorts');
    Route::view('external-api/ytmp4', 'external-api.ytmp4')->name('external-api.ytmp4');
    Route::view('custom-scripts', 'custom-scripts')->name('custom-scripts');
    Route::view('execution-history', 'execution-history')->name('execution-history');
    Route::view('operations/api-key-backups', 'operations.api-key-backups')->name('operations.api-key-backups');
    Route::view('operations/info-system', 'operations.info-system')->name('operations.info-system');
    Route::view('settings', 'settings')->name('settings');
    Route::view('profile', 'profile')->name('profile');
    Route::view('search', 'search')->name('search');
    Route::view('search/tokopedia', 'search.tokopedia')->name('search.tokopedia');
    Route::view('search/unsplash', 'search.unsplash')->name('search.unsplash');
    Route::get('search/freepik-image', function (): View {
        abort_unless(config('services.freepik.enabled'), 404);

        return view('search.freepik-image');
    })->name('search.freepik-image');
    Route::view('search/google-image', 'search.google-image')->name('search.google-image');
    Route::view('search/tiktok', 'search.tiktok')->name('search.tiktok');
    Route::view('search/anime-quotes', 'search.anime-quotes')->name('search.anime-quotes');
    Route::view('search/youtube', 'search.youtube')->name('search.youtube');
    Route::view('search/youtube-finder', 'search.youtube-finder')->name('search.youtube-finder');
    Route::view('search/youtube-channel', 'search.youtube-channel')->name('search.youtube-channel');
    Route::view('tools', 'tools')->name('tools');
    Route::view('tools/character-sheet', 'tools.character-sheet')->name('tools.character-sheet');
    Route::view('tools/split-cash', 'tools.split-cash')->name('tools.split-cash');
    Route::view('tools/calculator-pvc', 'tools.pvc-calculator')->name('tools.calculator-pvc');
    Route::view('tools/wall-meter', 'tools.wall-meter')->name('tools.wall-meter');
    Route::view('tools/cek-resi', 'tools.cek-resi')->name('tools.cek-resi');
    Route::view('tools/holiday', 'tools.holiday')->name('tools.holiday');
    Route::view('tools/wilayah-api', 'tools.wilayah-api')->name('tools.wilayah-api');
    Route::view('tools/send-whatsapp', 'tools.send-whatsapp')->name('tools.send-whatsapp');
    Route::get('qr-code/download/{filename}', function (string $filename, QrCodeTemporaryFileService $temporaryFileService) {
        $path = $temporaryFileService->path($filename);
        $storage = Storage::disk($temporaryFileService->disk());

        abort_unless($storage->exists($path), 404);

        return response()->streamDownload(function () use ($storage, $path): void {
            echo $storage->get($path);
        }, $filename, [
            'Content-Type' => $temporaryFileService->mimeType($filename),
        ]);
    })->name('qr-code.download');
    Volt::route('qr-code/generate', 'qr-code.generate')->name('qr-code.generate');
    Route::get('generation/image', function (): View {
        abort_unless(config('services.freepik.enabled'), 404);

        return view('generation.image');
    })->name('generation.index');
    Route::get('generation/video', function (): View {
        abort_unless(config('services.freepik.enabled'), 404);

        return view('generation.video');
    })->name('generation.video');
    Route::view('image-ai/image2prompt', 'image-ai.image2prompt')->name('image-ai.image2prompt');
    Route::view('image-ai/generate-image-z', 'image-ai.generate-image-z')->name('image-ai.generate-image-z');
    Route::get('image-ai/improve-prompt', function (): View {
        abort_unless(config('services.freepik.enabled'), 404);

        return view('image-ai.improve-prompt');
    })->name('image-ai.improve-prompt');
    Route::view('internet', 'internet')->name('internet');
    Route::view('internet/currency-exchange-rate', 'internet.currency-exchange-rate')->name('internet.currency-exchange-rate');
    Route::view('internet/proxy-validate', 'internet.proxy-validate')->name('internet.proxy-validate');
    Route::view('internet/whois', 'internet.whois')->name('internet.whois');
    Route::view('internet/bookmark', 'internet.bookmark')->name('internet.bookmark');
    Route::view('internet/world-clock', 'internet.world-clock')->name('internet.world-clock');
    Route::view('internet/gold-price', 'internet.gold-price')->name('internet.gold-price');
    Route::view('apifreaks-tools', 'apifreaks-tools')->name('apifreaks-tools');
    Route::view('apifreaks-tools/credit-usage', 'apifreaks-tools.credit-usage')->name('apifreaks-tools.credit-usage');
    Route::view('apifreaks-tools/domain-whois-lookup', 'apifreaks-tools.domain-whois-lookup')->name('apifreaks-tools.domain-whois-lookup');
    Route::view('apifreaks-tools/domain-whois-history-lookup', 'apifreaks-tools.domain-whois-history-lookup')->name('apifreaks-tools.domain-whois-history-lookup');
    Route::view('apifreaks-tools/domain-search', 'apifreaks-tools.domain-search')->name('apifreaks-tools.domain-search');
    Route::view('apifreaks-tools/subdomain-lookup', 'apifreaks-tools.subdomain-lookup')->name('apifreaks-tools.subdomain-lookup');
    Route::view('apifreaks-tools/commodity-symbols', 'apifreaks-tools.commodity-symbols')->name('apifreaks-tools.commodity-symbols');
    Route::view('apifreaks-tools/live-commodity-prices', 'apifreaks-tools.live-commodity-prices')->name('apifreaks-tools.live-commodity-prices');
    Route::view('apifreaks-tools/historical-commodity-prices', 'apifreaks-tools.historical-commodity-prices')->name('apifreaks-tools.historical-commodity-prices');
    Route::view('apifreaks-tools/ip-geolocation-lookup', 'apifreaks-tools.ip-geolocation-lookup')->name('apifreaks-tools.ip-geolocation-lookup');
    Route::view('apify-scraper/gmaps-1-0', 'apify-scraper.gmaps-1-0')->name('apify-scraper.gmaps-1-0');
});

require __DIR__.'/auth.php';
