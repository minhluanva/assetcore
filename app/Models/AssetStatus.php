<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class AssetStatus extends Model
{
    use HasFactory;

    protected $fillable = ['asset_status', 'color_id'];

    /**
     * Cache trong request hiện tại — tránh query lặp lại khi gọi nhiều lần trong 1 loop.
     */
    protected static array $nameCache = [];

    /**
     * Find a status by its English name (safe for JSON columns).
     */
    public static function findByEnglishName(string $name): ?self
    {
        if (array_key_exists($name, static::$nameCache)) {
            return static::$nameCache[$name];
        }

        return static::$nameCache[$name] = static::where('asset_status', $name)->first();
    }

    /**
     * Find a status by English name, cached for 24 hours.
     * Cache tự động bị xóa khi AssetStatus được lưu/xóa (xem AssetStatusObserver).
     */
    public static function findByEnglishNameCached(string $name): ?self
    {
        $key = 'asset_status_by_name_' . md5($name);

        $cachedNames = Cache::get('asset_status_cached_names', []);
        if (!in_array($name, $cachedNames)) {
            $cachedNames[] = $name;
            Cache::forever('asset_status_cached_names', $cachedNames);
        }

        return Cache::remember($key, 86400, fn () => static::findByEnglishName($name));
    }

    /**
     * Xóa toàn bộ cache liên quan đến AssetStatus.
     * Được gọi bởi AssetStatusObserver khi record thay đổi.
     */
    public static function clearNameCache(): void
    {
        $cachedNames = Cache::get('asset_status_cached_names', []);
        foreach ($cachedNames as $name) {
            Cache::forget('asset_status_by_name_' . md5($name));
        }

        Cache::forget('asset_status_cached_names');
        static::$nameCache = [];
    }

    public function color()
    {
        return $this->belongsTo(Color::class);
    }
}