<?php

namespace App\Helpers;

use Illuminate\Support\Facades\Auth;

class RoleHelper
{
    public static function canSeeHarga()
    {
        $user = Auth::user();

        // Kalau belum login, anggap tidak bisa lihat harga
        if (!$user || !$user->role) return false;

        return !in_array($user->role->role, ['admin divisi', 'kepala divisi']);
    }
}
