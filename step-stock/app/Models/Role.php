<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Spatie\Permission\Models\Permission;
class Role extends Model
{
    use HasFactory;
    protected $guarded = ['id'];

    // 1 Roles bisa dimiliki banyak user
    public function users()
    {
        return $this->hasMany(User::class, 'user_id');
    }

    public function permissions()
    {
        return $this->belongsToMany(Permission::class, 'role_has_permissions');
    }
}
