<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Menu extends Model
{
    protected $fillable = [
        'name',
        'key',
        'route_name',
        'icon',
        'group',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Roles yang memiliki akses ke menu ini.
     */
    public function roles()
    {
        return $this->belongsToMany(Role::class, 'role_menu_permissions');
    }

    /**
     * Scope: hanya menu yang aktif, diurutkan.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true)->orderBy('sort_order');
    }
}
