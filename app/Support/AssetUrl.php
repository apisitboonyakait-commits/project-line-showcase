<?php

namespace App\Support;

class AssetUrl
{
    public static function resolve(?string $path, ?string $fallback = null, bool $requireHttps = false): string
    {
        $candidate = trim((string) ($path ?: $fallback ?: ''));
        if ($candidate === '') {
            return '';
        }

        if (str_starts_with($candidate, 'https://')) {
            return $candidate;
        }

        if (str_starts_with($candidate, 'http://')) {
            return $requireHttps ? 'https://'.substr($candidate, 7) : $candidate;
        }

        $url = asset(ltrim($candidate, '/'));
        if ($requireHttps && str_starts_with($url, 'http://')) {
            return 'https://'.substr($url, 7);
        }

        return $url;
    }
}
