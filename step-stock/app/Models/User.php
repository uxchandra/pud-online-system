<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\HasMany;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'username',
        'password',
        'role_id',
        'department_id',
        'supplier_id'
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function role()
    {
        return $this->belongsTo(Role::class, 'role_id');
    }

    public function department()
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    public function hasAnyRole($roles)
    {
        return in_array($this->role->role, (array) $roles);
    }

    // Relasi baru untuk multi-department
    public function departments()
    {
        return $this->belongsToMany(Department::class, 'user_departments')
                    ->withPivot('role_type', 'is_primary')
                    ->withTimestamps();
    }

    public function userDepartments()
    {
        return $this->hasMany(UserDepartment::class);
    }

    // Helper method untuk cek apakah user punya multiple departments
    public function hasMultipleDepartments()
    {
        return $this->userDepartments()->count() > 1;
    }

    // Helper method untuk ambil primary department
    public function getPrimaryDepartment()
    {
        $primaryDept = $this->userDepartments()->where('is_primary', true)->first();
        return $primaryDept ? $primaryDept->department : $this->department;
    }

    // Helper method untuk ambil departments berdasarkan role
    public function getDepartmentsByRole($roleType)
    {
        return $this->userDepartments()
                    ->where('role_type', $roleType)
                    ->with('department')
                    ->get()
                    ->pluck('department');
    }

    public function getUserDepartmentIds()
    {
        if ($this->userDepartments && $this->userDepartments->count() > 0) {
            return $this->userDepartments->pluck('department_id')->toArray();
        }
        
        // Fallback ke department lama
        return $this->department_id ? [$this->department_id] : [];
    }

    // Helper method untuk ambil primary department ID
    public function getPrimaryDepartmentId()
    {
        if ($this->userDepartments && $this->userDepartments->count() > 0) {
            $primary = $this->userDepartments->where('is_primary', true)->first();
            return $primary ? $primary->department_id : $this->userDepartments->first()->department_id;
        }
        
        return $this->department_id;
    }

    // Helper method untuk cek akses ke department tertentu
    public function hasAccessToDepartment($departmentId)
    {
        $userDepartmentIds = $this->getUserDepartmentIds();
        return in_array($departmentId, $userDepartmentIds);
    }

    // Helper method untuk ambil departments dengan detail
    public function getUserDepartments()
    {
        if ($this->userDepartments && $this->userDepartments->count() > 0) {
            return $this->userDepartments->map(function ($ud) {
                return [
                    'id' => $ud->department_id,
                    'nama' => $ud->department->nama_departemen,
                    'kode' => $ud->department->kode,
                    'role_type' => $ud->role_type,
                    'is_primary' => $ud->is_primary
                ];
            });
        }
        
        // Fallback to single department
        if ($this->department) {
            return collect([[
                'id' => $this->department->id,
                'nama' => $this->department->nama_departemen,
                'kode' => $this->department->kode,
                'role_type' => 'admin_dept',
                'is_primary' => true
            ]]);
        }
        
        return collect([]);
    }

    public function barangNgs(): HasMany
    {
        return $this->hasMany(BarangNg::class, 'user_id');
    }

    /**
     * Accessor untuk total scan NG oleh user
     */
    public function getTotalScanNgAttribute(): int
    {
        return $this->barangNgs()->count();
    }
}
