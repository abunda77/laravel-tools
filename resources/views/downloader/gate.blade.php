<x-downloader-layout title="Kunci akses">
    <section class="rounded-2xl border border-[rgb(var(--app-line))] bg-[rgb(var(--app-surface))] p-6 shadow-sm">
        <p class="section-kicker">Halaman unduh</p>
        <h1 class="mt-1 text-2xl font-extrabold leading-tight">Masukkan password</h1>
        <p class="mt-2 text-sm text-[rgb(var(--app-muted))]">
            Sekali saja. Perangkat ini diingat {{ max(1, (int) config('tools.public_downloader.remember_days')) }} hari.
        </p>

        <form method="POST" action="{{ route('downloader.gate.submit') }}" class="mt-6 flex flex-col gap-3">
            @csrf

            <label for="password" class="form-label">Password</label>
            <input
                id="password"
                name="password"
                type="password"
                class="form-input"
                autocomplete="current-password"
                autofocus
                required
            >

            @error('password')
                <p class="form-error">{{ $message }}</p>
            @enderror

            <button type="submit" class="primary-action mt-2 w-full justify-center">Buka halaman unduh</button>
        </form>
    </section>
</x-downloader-layout>
