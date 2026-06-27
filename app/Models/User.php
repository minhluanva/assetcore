<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Filament\Models\Contracts\FilamentUser;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;
use Filament\Panel;

class User extends Authenticatable implements FilamentUser
{
    use HasFactory, Notifiable, HasRoles;

    protected $fillable = [
        'name',
        'email',
        'password',
        'locale',
        'id_num',
        'google_id',
        'microsoft_id',
        'manv',
        'username',
        'department',
        'default_signature',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];

    public function assignments()
    {
        return $this->hasMany(Assignment::class, 'employee_id', 'manv');
    }

    public function canAccessFilament(): bool
    {
        return true;
    }

    public function canAccessPanel(Panel $panel): bool
    {
        if ($panel->getId() === 'admin') {
            // Chặn user không có bất kỳ Role nào
            if ($this->roles->count() === 0) {
                return false;
            }

            // Chặn user chỉ có duy nhất quyền 'employee' (End-user)
            if ($this->roles->count() === 1 && $this->hasRole('employee')) {
                return false;
            }

            // Nếu đạt chuẩn, cho phép vào admin!
            return true;
        }

        // Với App Panel (dành cho người dùng thường), mặc định ai cũng vào được
        if ($panel->getId() === 'app') {
            return true;
        }

        return true;
    }
}
    // public function roles()
    // {
    //     return $this->belongsToMany(Role::class, 'user_roles');
    // }

    // public function hasRole($role)
    // {
    //     return $this->roles()->where('name', $role)->exists();
    // }

    // public function hasAnyRole($roles)
    // {
    //     return $this->roles()->whereIn('name', (array) $roles)->exists();
    // }