<?php

namespace App\Support;

/**
 * Deteksi browser lama yang belum mengenal warna CSS modern (oklch, color-mix, light-dark)
 * yang dipakai Tabler 1.6, mis. WebView di handheld scanner AutoID SEUIC (Android 9).
 * Browser seperti ini diberi tabler.compat.css (warna sudah dikonversi ke rgb).
 */
class BrowserLama
{
    public static function cek(?string $userAgent = null): bool
    {
        $ua = $userAgent ?? (string) request()->userAgent();

        // Chrome / Android WebView / Samsung Internet: oklch & color-mix baru ada di Chrome 111
        if (preg_match('/(?:Chrome|Chromium|CriOS)\/(\d+)/', $ua, $m)) {
            return (int) $m[1] < 111;
        }

        // Firefox: color-mix & oklch baru ada di Firefox 113
        if (preg_match('/Firefox\/(\d+)/', $ua, $m)) {
            return (int) $m[1] < 113;
        }

        return false;
    }

    // Path stylesheet Tabler yang sesuai untuk browser saat ini
    public static function tablerCss(): string
    {
        return self::cek()
            ? 'assets/vendor/tabler-1.6.1/tabler.compat.css'
            : 'assets/vendor/tabler-1.6.1/tabler.min.css';
    }
}
