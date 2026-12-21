<div class="flex flex-col gap-5">
    <section class="rounded-2xl border border-[rgb(var(--app-line))] bg-[rgb(var(--app-surface))] p-5 shadow-sm">
        <p class="section-kicker">Downloader</p>
        <h1 class="mt-1 text-2xl font-extrabold leading-tight">Unduh video</h1>
        <p class="mt-2 text-sm text-[rgb(var(--app-muted))]">
            Tempel link Instagram, TikTok, Facebook, atau YouTube. Provider dikenali otomatis dari link.
        </p>

        <form wire:submit="run" class="mt-5 flex flex-col gap-3">
            <label for="download_link" class="form-label">Link video</label>
            <input
                id="download_link"
                type="url"
                wire:model="link"
                class="form-input"
                placeholder="https://www.instagram.com/reel/..."
                inputmode="url"
                autocomplete="off"
                autocapitalize="off"
                spellcheck="false"
            >
            @error('link')
                <p class="form-error">{{ $message }}</p>
            @enderror

            <div class="flex flex-wrap gap-2" role="group" aria-label="Pilih provider">
                @foreach ($this->providerOptions as $key => $label)
                    <button
                        type="button"
                        wire:click="selectProvider('{{ $key }}')"
                        class="rounded-full border px-3 py-1.5 text-xs font-bold transition {{ $provider === $key
                            ? 'border-[rgb(var(--app-brand))] bg-[rgb(var(--app-brand))] text-white'
                            : 'border-[rgb(var(--app-line))] bg-[rgb(var(--app-surface-overlay))] text-[rgb(var(--app-muted))]' }}"
                    >
                        {{ $label }}
                    </button>
                @endforeach
            </div>

            <button type="submit" class="primary-action mt-1 w-full justify-center" wire:loading.attr="disabled">
                <span wire:loading.remove wire:target="run">Unduh video</span>
                <span wire:loading wire:target="run">Memproses...</span>
            </button>
        </form>

        @if ($errorMessage)
            <div class="form-alert form-alert--danger mt-4">{{ $errorMessage }}</div>
        @endif
    </section>

    @if ($result)
        <section class="rounded-2xl border border-[rgb(var(--app-line))] bg-[rgb(var(--app-surface))] p-5 shadow-sm">
            @if ($result['coverUrl'])
                <img
                    src="{{ $result['coverUrl'] }}"
                    alt="Cover video"
                    class="mb-4 aspect-video w-full rounded-xl object-cover"
                    loading="lazy"
                >
            @endif

            <h2 class="text-base font-bold leading-snug">{{ $result['title'] }}</h2>
            @if ($result['authorName'])
                <p class="mt-1 text-sm text-[rgb(var(--app-muted))]">{{ $result['authorName'] }}</p>
            @endif

            <div class="mt-4 flex flex-col gap-2">
                @forelse ($result['downloadOptions'] as $download)
                    <a
                        href="{{ $download['url'] }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="primary-action w-full justify-center"
                    >
                        {{ $download['label'] }}
                    </a>
                @empty
                    <p class="text-sm text-[rgb(var(--app-muted))]">
                        Provider tidak mengembalikan link unduhan untuk video ini.
                    </p>
                @endforelse
            </div>

            <button
                type="button"
                wire:click="toggleDetails"
                class="mt-4 text-sm font-semibold text-[rgb(var(--app-brand-deep))]"
            >
                {{ $showDetails ? 'Sembunyikan detail' : 'Lihat detail' }}
            </button>

            @if ($showDetails)
                <div class="json-viewer mt-3">
                    <div class="json-viewer__header">
                        <span>Raw JSON</span>
                        <strong>{{ $result['providerLabel'] }}</strong>
                    </div>
                    <pre>{{ $this->prettyResponse }}</pre>
                </div>
            @endif
        </section>
    @endif
</div>
