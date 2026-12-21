# Changelog

Semua perubahan penting pada proyek ini akan dicatat di file ini.

Format berdasarkan [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
dan proyek ini mengikuti [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

---

## [Unreleased]

### Added
- Operations: **Info System** (menu **Operations -> Info System**) — halaman monitoring server read-only dengan tab Ringkasan, Sistem Operasi, PHP, Modul PHP, Composer, dan Runtime & Infra. Komponen `app/Livewire/Operations/InfoSystem.php` + probe `app/Support/SystemInfo.php`, tombol Refresh (bersihkan cache probe) dan toggle auto refresh 30 detik; referensi portabel di `INFO_SYSTEM_PAGE.md`
- Internet: **World Clock** (menu **Modules -> Internet -> World Clock**) — waktu real-time 25 kota / 5 region (diurutkan berdasarkan offset GMT), waktu server & Jakarta, plus time converter dari Jakarta ke timezone lain. Update per detik di browser memakai `Intl` API tanpa dependency eksternal (`app/Livewire/Internet/WorldClock.php`)
- Image AI: **Generate Image Z** (menu **Modules -> Image AI -> Generate Image Z**) — generate gambar memakai Z-Image API (`https://api.kie.ai`, model `z-image`) dengan API key `kieai_provider`. Service `app/Services/ImageAi/ZImageService.php` + komponen `app/Livewire/ImageAi/GenerateImageZ.php`; opsi `prompt`, `aspectRatio` (1:1, 4:3, 3:4, 16:9, 9:16), `nsfwChecker`; tersedia tanpa gate `FREEPIK_ENABLED`
- Downloader publik: halaman `/unduh` di luar login admin (`downloader.public`) dengan kunci password sederhana — route `/unduh/kunci`, `App\Support\Downloader\DownloaderAccess` (session + cookie terenkripsi `downloader_unlock`, durasi `PUBLIC_DOWNLOADER_REMEMBER_DAYS`), middleware `EnsureDownloaderUnlocked`, dan rate limit 5 percobaan password/menit per IP. Route otomatis 404 kalau `PUBLIC_DOWNLOADER_PASSWORD` kosong
- Downloader publik: komponen `app/Livewire/Downloader/PublicDownloader.php` — satu input link dengan deteksi provider otomatis (`App\Support\Downloader\DownloaderProviderDetector`: Instagram, TikTok, Facebook, YouTube Shorts, YouTube MP4) atau pilih manual, rate limit 20 unduhan/menit per IP
- Downloader publik: dukungan **PWA** — manifest `GET /unduh/manifest.webmanifest` (`App\Support\Downloader\DownloaderManifest`), service worker `GET /unduh/service-worker.js` (precache manifest + ikon, halaman offline), layout `downloader-layout`, dan ikon di `public/icons/` (`downloader-192.png`, `downloader-512.png`, `downloader-maskable-512.png`, `apple-touch-icon.png`)
- Authentication: REST API `v1` (`/api/v1/auth/*`) — token Sanctum kini punya masa berlaku dari env `SANCTUM_TOKEN_EXPIRATION` (default 7 hari / `10080` menit), dan `device_name` dibatasi maksimal 255 karakter
- Authentication: HTTP Basic Authentication untuk endpoint dokumentasi API (`/docs/api`) dengan konfigurasi environment `DOCS_BASIC_AUTH_USERNAME` dan `DOCS_BASIC_AUTH_PASSWORD` (middleware `DocsBasicAuth`, config `docs.basic_auth`, Gate `viewApiDocs`, dokumentasi di `docs/api-docs-authentication.md`)
- Authentication: REST API `v1` (`/api/v1/auth/*`) menggunakan Laravel Sanctum Personal Access Token — login, logout, logout-all (hapus semua token), me (info user), tokens (daftar token aktif), revoke-token (hapus token tertentu)
- Bookmark (menu **Modules -> Internet -> Bookmark**): simpan tautan dengan link preview otomatis (title, Open Graph image, deskripsi via `BookmarkPreviewService`), kategori dinamis, pencarian & filter, dan soft delete
- Bookmark: REST API `v1` (`/api/v1/bookmarks` & `/api/v1/bookmark-categories`) menggunakan Laravel Sanctum Personal Access Token — list + pagination + filter, simpan, detail, update, hapus, preview metadata tanpa simpan
- Dependency: `laravel/sanctum` untuk autentikasi API (Personal Access Token)
- Downloader: YouTube Shorts provider (endpoint `/downloader/ytshorts`) + sidebar menu "Download Youtube Short"
- Downloader: YouTube MP4 provider (endpoint `/downloader/ytmp4`) + sidebar menu "Download Youtube MP4"
- Image AI: Image2Prompt
- ApiFreaks: IP Geolocation Lookup
- Dependency: `binarybuilds/laritor-client` (^3.0)
- Tools: QR Code Generator (menu **Modules -> Tools -> QR Code**) dengan generate PNG/JPG, preview base64, download file temporary, dan cleanup otomatis/manual
- Tools: Holiday (menu **Modules -> Tools -> Holiday**) untuk jadwal libur nasional Indonesia menggunakan API.co.id (`apicoid_provider`): daftar libur per tahun, cek tanggal, dan libur mendatang (dihitung dari field `is_upcoming`/`days_until` pada endpoint `/holidays/indonesia` karena endpoint `/holidays/indonesia/upcoming` tidak tersedia di API)
- Tools: Wilayah API (menu **Modules -> Tools -> Wilayah API**) untuk menelusuri wilayah administrasi Indonesia (provinsi, kabupaten/kota, kecamatan, desa/kelurahan) menggunakan API.co.id (`apicoid_provider`): hierarki bertahap dengan filter nama per level, kode wilayah, kode pos, dan status `is_courier_support`
- Command: `cleanup:temporary-uploads` untuk membersihkan temporary upload Livewire dan file QR Code kedaluwarsa
- Internet: **Gold Price** (menu **Modules -> Internet -> Gold Price**) — harga emas (XAU) per gram 24k dalam USD dan IDR beserta tabel pergerakan 7 hari terakhir. Menggunakan `GoldPriceService` (`app/Services/Internet/GoldPriceService.php`) ke goldapi.io (`/api/XAU/USD/{YYYYMMDD}`, header `x-access-token`, key `goldapi_provider`) dengan konversi kurs `USDIDR` dari `CurrencyExchangeRateService` (`apicoid_provider`), plus komponen `app/Livewire/Internet/GoldPrice.php`
- ChatBot: provider **OpenRouter** (`openrouter`) — ditambahkan di `LlmModelManager`, `LlmCredentialResolver` (key dari `api_keys` name `openrouter`, fallback `OPENROUTER_API_KEY`), dan `ChatResponder` (mapping ke `Lab::OpenRouter`), dengan 2 model awal di `LlmModelSeeder`

### Changed
- Dependency: pemutakhiran `composer.lock` dan `package-lock.json` (28/11, 05/12, 18/12/2026)
- Provider: base URL provider Ferdev dipusatkan di `App\Support\Providers\FerdevProvider::baseUrl()` (env `TOOLS_PROVIDER_BASE_URL` / `config('services.ferdev.base_url')`, default `https://api.ferdev.me`) dan dipakai oleh `DownloaderService`, `Image2PromptService`, `WhoisService`, `CekResiService`, serta seluruh service Search (Tokopedia, Unsplash, Google Image, TikTok Video, Anime Quotes, Youtube) — sebelumnya URL ditulis langsung di tiap service (`https://api.ferdev.my.id`)
- ChatBot: dropdown provider pada form chat kini dibangun dinamis dari `llm_models` yang `is_active` (bukan daftar hardcoded), validasi `provider` memakai `Rule::in()`, dan `mount()` memvalidasi provider terpilih agar tidak jatuh ke provider yang tidak punya model aktif
- Bookmark: dokumentasi lengkap di `BOOKMARK.md` (fitur, struktur database, endpoint API `v1`, format response, error handling, contoh integrasi cURL/JS/Dart/Kotlin/PHP)
- Downloader: workbench `mount()` menerima `selectedProvider` opsional agar halaman ytshorts bisa pre-select provider
- Downloader: validation rule `selectedProvider` ditambah `ytshorts`; stat provider count dijadikan dinamis
- Downloader: validation rule `selectedProvider` ditambah `ytmp4`; provider `ytmp4` ditambah ke `DownloaderService::PROVIDERS` (endpoint `/downloader/ytmp4`)
- Update README — dokumentasi fitur Downloader (Instagram, TikTok, Facebook, YouTube Shorts, YouTube MP4)
- Update README — dokumentasi fitur Gold Price dan provider ChatBot OpenRouter
- Update README — dokumentasi Info System, World Clock, Bookmark, Generate Image Z, halaman unduh publik `/unduh` (password gate + PWA), REST API `v1` + dokumentasi API, Login Throttle, konfigurasi `.env` baru, serta pembaruan base URL provider Ferdev ke `https://api.ferdev.me`
- Update CLAUDE.md

### Fixed
- Authentication: proteksi brute-force login (`App\Services\Auth\LoginThrottle`) dipakai bersama oleh login web (`/login`) dan login API (`/api/v1/auth/login`) dengan tiga kunci sekaligus (`email+IP` 5, `email` 10, `IP` 30 percobaan per 60 detik) sehingga tidak bisa dilewati dengan memalsukan `X-Forwarded-For`. Kunci di-hash, hitungan dibersihkan saat login berhasil, dan konfigurasinya lewat env `LOGIN_THROTTLE_EMAIL_IP`, `LOGIN_THROTTLE_EMAIL`, `LOGIN_THROTTLE_IP`, `LOGIN_THROTTLE_DECAY_SECONDS` (`config/tools.php` -> `login_throttle`)
- ChatBot: kegagalan web search Perplexity tidak lagi membatalkan seluruh request chat — error di-`report()` dan user mendapat pesan status, lalu percakapan lanjut tanpa source context
- ChatBot: provider aktif yang tersimpan di state tidak lagi menyisakan provider tanpa model (mis. `perplexity` tanpa model aktif) yang membuat pengiriman pesan gagal; provider otomatis di-reset ke provider aktif pertama

---

## [1.1.0] - 2026-06-24

### Added
- Image AI: Image2Prompt
- Character Sheet menu
- Freepik Image Search

### Changed
- Update README — dokumentasi Image AI service
- Update Composer dependencies

### Removed
- Nonaktifkan Freepik service (feature-gated)

---

## [1.0.0] - 2026-04-29

### Added
- Anime Quotes
- Wall Meter
- Apify Service
- YouTube Finder & Channel
- ApiFreaks Service
- Calculator PVC
- YouTube Search
- Send WhatsApp
- Search Unsplash & Google Image
- TikTok Video
- Tokopedia Search
- Whois & Cek Resi
- ChatBot (Laravel AI SDK)
- Video Generation (Freepik)
- Proxy Validation
- Backup API Key (export/import)
- Button Copy to Text
- Exchange API (api.co.id)
- Image2Prompt (Freepik)
- Submenu Sidebar
- Laravel Boost
- Split Cash
- Image Generation (Freepik)

### Changed
- Update halaman login (Laravel Breeze)
- Update route register & gitignore
- Update README

### Fixed
- Bug minor API Key Manager
- Menu dropdown slow
- Device ID send WhatsApp
- Bug cek proxy validate
- HTTPS forward proto
- Test case data hilang
- Split Cash

### Removed
- Docs (dipindahkan)

---

## Versi 1.0 Aplikasi Tools — 2026-04-07

Rilis perdana Laravel Tools — panel admin internal yang menyatukan integrasi API eksternal dan skrip kustom.
