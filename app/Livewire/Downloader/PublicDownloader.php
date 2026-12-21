<?php

namespace App\Livewire\Downloader;

use App\Services\ExternalApi\DownloaderService;
use App\Support\Downloader\DownloaderAccess;
use App\Support\Downloader\DownloaderProviderDetector;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Component;

/**
 * Halaman unduh publik (/unduh): satu input link, provider terdeteksi otomatis.
 */
class PublicDownloader extends Component
{
    private const MAX_DOWNLOADS_PER_MINUTE = 20;

    private const AUTO_PROVIDER = 'auto';

    public string $link = '';

    public string $provider = self::AUTO_PROVIDER;

    public ?string $resolvedProvider = null;

    public ?array $result = null;

    public ?string $errorMessage = null;

    public bool $showDetails = false;

    /**
     * @var array<string, array<string, string>>
     */
    public array $providers = [];

    public function mount(): void
    {
        $this->providers = DownloaderService::providers();
    }

    public function selectProvider(string $provider): void
    {
        if ($provider !== self::AUTO_PROVIDER && ! array_key_exists($provider, $this->providers)) {
            return;
        }

        $this->provider = $provider;
        $this->result = null;
        $this->errorMessage = null;
        $this->resolvedProvider = null;
    }

    public function toggleDetails(): void
    {
        $this->showDetails = ! $this->showDetails;
    }

    public function run(DownloaderService $downloaderService): void
    {
        if (! app(DownloaderAccess::class)->isUnlocked(request())) {
            abort(403);
        }

        $this->validate([
            'link' => ['required', 'url', 'max:2048'],
        ], messages: [
            'link.required' => 'Link wajib diisi.',
            'link.url' => 'Link tidak valid. Contoh: https://www.instagram.com/reel/...',
            'link.max' => 'Link terlalu panjang.',
        ]);

        $provider = $this->resolveProvider();

        if ($provider === null) {
            $this->result = null;
            $this->errorMessage = 'Provider tidak dikenali dari link ini. Pilih provider secara manual.';

            return;
        }

        $throttleKey = 'downloader-run:'.request()->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_DOWNLOADS_PER_MINUTE)) {
            $this->result = null;
            $this->errorMessage = 'Terlalu banyak permintaan. Coba lagi dalam '.RateLimiter::availableIn($throttleKey).' detik.';

            return;
        }

        RateLimiter::hit($throttleKey, 60);

        try {
            $this->result = $downloaderService->execute($provider, $this->link);
            $this->resolvedProvider = $provider;
            $this->errorMessage = null;
            $this->showDetails = false;
        } catch (\Throwable $throwable) {
            $this->result = null;
            $this->resolvedProvider = $provider;
            $this->errorMessage = $throwable->getMessage();
        }
    }

    public function getPrettyResponseProperty(): string
    {
        return json_encode($this->result['response'] ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) ?: '{}';
    }

    /**
     * @return array<string, string>
     */
    public function getProviderOptionsProperty(): array
    {
        $options = [self::AUTO_PROVIDER => 'Otomatis'];

        foreach ($this->providers as $key => $provider) {
            $options[$key] = $provider['label'];
        }

        return $options;
    }

    public function render()
    {
        return view('livewire.downloader.public-downloader');
    }

    private function resolveProvider(): ?string
    {
        if ($this->provider !== self::AUTO_PROVIDER) {
            return $this->provider;
        }

        return DownloaderProviderDetector::detect($this->link);
    }
}
