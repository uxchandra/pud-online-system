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
     * Izin aksi yang diberikan ke role ini (lihat tabel permissions).
     */
    public function permissions()
    {
        return $this->belongsToMany(Permission::class, 'role_permissions')->withTimestamps();
    }

    /** @var array<int, string>|null key menu aktif, di-cache per instance (satu request) */
    private ?array $menuKeyCache = null;

    /** @var array<int, string>|null key izin, di-cache per instance (satu request) */
    private ?array $permissionKeyCache = null;

    public function isAdmin(): bool
    {
        return $this->name === 'admin';
    }

    /**
     * Cek apakah role memiliki akses ke menu tertentu (berdasarkan key). Admin selalu boleh.
     */
    public function hasMenuAccess(string $menuKey): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        $this->menuKeyCache ??= $this->menus()->pluck('key')->all();

        return in_array($menuKey, $this->menuKeyCache, true);
    }

    /**
     * Cek izin aksi (key permission). Izin hanya berlaku bila menunya juga aktif untuk role ini.
     */
    public function hasPermission(string $key): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        $this->permissionKeyCache ??= $this->permissions()
            ->join('menus', 'menus.id', '=', 'permissions.menu_id')
            ->where('menus.is_active', true)
            ->whereIn('menus.id', $this->menus()->select('menus.id'))
            ->pluck('permissions.key')
            ->all();

        return in_array($key, $this->permissionKeyCache, true);
    }

    /** Kosongkan cache setelah menu/izin role diubah. */
    public function flushAccessCache(): void
    {
        $this->menuKeyCache = null;
        $this->permissionKeyCache = null;
    }
}
