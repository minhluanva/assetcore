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
        'default_signature_version',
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
            // Cháº·n user khÃ´ng cÃ³ báº¥t ká»³ Role nÃ o
            if ($this->roles->count() === 0) {
                return false;
            }

            // Cháº·n user chá»‰ cÃ³ duy nháº¥t quyá»n 'employee' (End-user)
            if ($this->roles->count() === 1 && $this->hasRole('employee')) {
                return false;
            }

            // Náº¿u Ä‘áº¡t chuáº©n, cho phÃ©p vÃ o admin!
            return true;
        }

        // Vá»›i App Panel (dÃ nh cho ngÆ°á»i dÃ¹ng thÆ°á»ng), máº·c Ä‘á»‹nh ai cÅ©ng vÃ o Ä‘Æ°á»£c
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
