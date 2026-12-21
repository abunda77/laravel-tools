<?php

namespace App\Support\Providers;

/**
 * Konfigurasi bersama provider FerdevAPI (https://api.ferdev.me).
 *
 * Base URL diatur lewat env TOOLS_PROVIDER_BASE_URL / config('services.ferdev.base_url').
 */
class FerdevProvider
{
    public const DEFAULT_BASE_URL = 'https://api.ferdev.me';

    public static function baseUrl(): string
    {
        return rtrim((string) config('services.ferdev.base_url', self::DEFAULT_BASE_URL), '/');
    }
}
