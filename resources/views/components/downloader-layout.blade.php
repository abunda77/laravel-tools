@props(['title' => 'Downloader'])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title }}</title>

        <meta name="theme-color" content="#03ac0e">
        <meta name="mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-title" content="Downloader">
        <meta name="apple-mobile-web-app-status-bar-style" content="default">

        <link rel="manifest" href="{{ route('downloader.manifest') }}">
        <link rel="apple-touch-icon" href="{{ asset('icons/apple-touch-icon.png') }}">
        <link rel="icon" type="image/png" href="{{ asset('icons/downloader-192.png') }}">

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=manrope:400,500,600,700,800&display=swap" rel="stylesheet" />

        @livewireStyles
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased">
        <main class="mx-auto flex min-h-screen w-full max-w-md flex-col gap-5 px-4 pb-10 pt-6">
            <header class="flex items-center justify-between gap-3">
                <span class="text-sm font-extrabold tracking-tight">Laravel Tools</span>

                <button
                    type="button"
                    data-pwa-install
                    class="hidden rounded-full border border-[rgb(var(--app-brand))] px-3 py-1.5 text-xs font-bold text-[rgb(var(--app-brand-deep))]"
                >
                    Install aplikasi
                </button>
            </header>

            {{ $slot }}

            <p
                data-pwa-ios-hint
                class="hidden rounded-xl border border-dashed border-[rgb(var(--app-line))] px-3 py-2 text-xs text-[rgb(var(--app-muted))]"
            >
                Tambahkan ke layar utama: tekan tombol Bagikan lalu pilih "Tambah ke Layar Utama".
            </p>
        </main>

        @livewireScripts

        <script>
            (function () {
                if ('serviceWorker' in navigator) {
                    window.addEventListener('load', function () {
                        navigator.serviceWorker.register(@js(route('downloader.service-worker')), { scope: '/unduh' })
                            .catch(function () {});
                    });
                }

                var installButton = document.querySelector('[data-pwa-install]');
                var iosHint = document.querySelector('[data-pwa-ios-hint]');
                var isStandalone = window.matchMedia('(display-mode: standalone)').matches
                    || window.navigator.standalone === true;

                if (isStandalone) {
                    return;
                }

                if (/iphone|ipad|ipod/i.test(window.navigator.userAgent)) {
                    if (iosHint) {
                        iosHint.classList.remove('hidden');
                    }

                    return;
                }

                var deferredPrompt = null;

                window.addEventListener('beforeinstallprompt', function (event) {
                    event.preventDefault();
                    deferredPrompt = event;

                    if (installButton) {
                        installButton.classList.remove('hidden');
                    }
                });

                if (installButton) {
                    installButton.addEventListener('click', function () {
                        if (! deferredPrompt) {
                            return;
                        }

                        deferredPrompt.prompt();
                        deferredPrompt.userChoice.then(function () {
                            deferredPrompt = null;
                            installButton.classList.add('hidden');
                        });
                    });
                }
            })();
        </script>
    </body>
</html>
