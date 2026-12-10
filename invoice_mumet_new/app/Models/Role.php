<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    protected $fillable = [
        'name',
        'description',
    ];

    /**
     * Get all users with this role
     */
    public function users()
    {
        return $this->hasMany(User::class);
    }

    /**
     * Menus yang diizinkan untuk role ini.
     */
    public function menus()
    {
        return $this->belongsToMany(Menu::class, 'role_menu_permissions')
                    ->where('is_active', true)
                    ->orderBy('sort_order');
    }

    /**
     * Cek apakah role memiliki akses ke menu tertentu (berdasarkan key).
     */
    public function hasMenuAccess(string $menuKey): bool
    {
        return $this->menus()->where('key', $menuKey)->exists();
    }
}
