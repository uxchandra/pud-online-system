<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

abstract class Controller
{
    public const PER_PAGE_OPTIONS = [10, 20, 50, 100];

    /**
     * Jumlah baris per halaman dari ?per_page=, dibatasi ke PER_PAGE_OPTIONS.
     * ?per_page=all menampilkan semua data dalam satu halaman.
     */
    protected function perPage(Request $request, int $default = 20): int
    {
        if ($request->input('per_page') === 'all') {
            return PHP_INT_MAX;
        }

        $perPage = (int) $request->input('per_page');

        return in_array($perPage, self::PER_PAGE_OPTIONS, true) ? $perPage : $default;
    }
}
