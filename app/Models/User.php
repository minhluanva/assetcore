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
        'factory_id',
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

    public function factory(): BelongsTo
    {
        return $this->belongsTo(DeviceLocation::class, 'factory_id');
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

    /**
     * Tập trung logic tìm kiếm nhân viên về 1 nơi duy nhất.
     * Hỗ trợ tìm theo nhiều từ (multi-word): mỗi từ phải khớp ít nhất 1 trong các trường.
     * Khi cần thêm trường mới (email, mã phòng ban...), chỉ cần sửa method này.
     *
     * @param  string  $search  Chuỗi tìm kiếm (có thể chứa khoảng trắng)
     * @param  int     $limit   Giới hạn số kết quả trả về
     * @return \Illuminate\Database\Eloquent\Builder
     */
    /**
     * Scope Eloquent query tìm kiếm nhân viên theo từ khóa.
     * Dùng trực tiếp trong Query Builder hoặc trong relationship (whereHas).
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @param  string  $search
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeSearchByTerm(\Illuminate\Database\Eloquent\Builder $query, string $search): \Illuminate\Database\Eloquent\Builder
    {
        $search = trim($search);
        if ($search === '') {
            return $query;
        }

        return $query->where(function ($q) use ($search) {
            $terms = preg_split('/\s+/', $search) ?: [];
            foreach ($terms as $term) {
                $term = trim($term);
                if ($term === '') {
                    continue;
                }
                $q->where(function ($inner) use ($term) {
                    $inner->where('manv', 'like', "%{$term}%")
                        ->orWhere('name', 'like', "%{$term}%")
                        ->orWhere('department', 'like', "%{$term}%");
                });
            }
        });
    }

    /**
     * Static method tiện ích cho Select Search dropdown (có limit 50).
     */
    public static function searchByTerm(string $search, int $limit = 50): \Illuminate\Database\Eloquent\Builder
    {
        return static::query()->searchByTerm($search)->limit($limit);
    }

    /**
     * Format một User thành option label chuẩn cho Filament Select.
     * Dạng: "MNV - Họ Tên (Phòng ban)"
     */
    public static function toSelectOption(self $user): string
    {
        $label = "{$user->manv} - {$user->name}";
        if ($user->department) {
            $label .= " ({$user->department})";
        }

        return $label;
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
