<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;


class AssignmentStatus extends Model
{
    use HasFactory;


    protected $fillable = ['assignment_status'];

    /**
     * Find a status by its English name (safe for JSON columns).
     */
protected static array $nameCache = [];

public static function findByEnglishName(string $name): ?self
{
    if (array_key_exists($name, static::$nameCache)) {
        return static::$nameCache[$name];
    }

    return static::$nameCache[$name] = static::where('assignment_status', $name)->first();
}
    /**
     * Find a status by English name, cached for 24 hours.
     * Cache tự động bị xóa khi AssignmentStatus được lưu/xóa (xem AssignmentStatusObserver).
     */
    public static function findByEnglishNameCached(string $name): ?self
    {
        $key = 'assignment_status_by_name_' . md5($name);

        // Lưu vết tên status đã được cache
        $cachedNames = Cache::get('assignment_status_cached_names', []);
        if (!in_array($name, $cachedNames)) {
            $cachedNames[] = $name;
            Cache::forever('assignment_status_cached_names', $cachedNames);
        }

        return Cache::remember($key, 86400, fn () => static::findByEnglishName($name));
    }

    /**
     * Xóa toàn bộ cache liên quan đến AssignmentStatus.
     * Được gọi bởi AssignmentStatusObserver khi record thay đổi.
     */
    public static function clearNameCache(): void
    {
        $cachedNames = Cache::get('assignment_status_cached_names', []);
        foreach ($cachedNames as $name) {
            Cache::forget('assignment_status_by_name_' . md5($name));
        }

        Cache::forget('assignment_status_cached_names');

        // Xóa cache danh sách IDs dùng trong AssetsTable widget
        Cache::forget('assignment_status_active_ids');
    }

    public function assignments()
    {
        return $this->hasMany(Assignment::class);
    }

    public function assignmentStatus()
    {
        return $this->belongsTo(AssignmentStatus::class, 'assignment_status', 'id');
    }

    public function color()
    {
        return $this->belongsTo(Color::class);
    }

    public function getColor()
    {
        return $this->color->name ?? 'gray';
    }
}
