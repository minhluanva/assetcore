<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class AssetStatus extends Model
{
    use HasFactory;

    protected $fillable = ['asset_status', 'color_id', 'requires_bitlocker'];

    protected $casts = [
        'requires_bitlocker' => 'boolean',
    ];

    protected static ?array $bitlockerRequiredIdsCache = null;
    protected static ?array $bitlockerExcludedMapCache = null;

    /**
     * Return IDs of asset statuses that require BitLocker.
     *
     * @return int[]
     */
    public static function getBitlockerRequiredStatusIds(): array
    {
        if (static::$bitlockerRequiredIdsCache !== null) {
            return static::$bitlockerRequiredIdsCache;
        }

        return static::$bitlockerRequiredIdsCache = Cache::remember(
            'asset_status.bitlocker_required_ids',
            3600,
            fn () => static::query()
                ->where('requires_bitlocker', true)
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all()
        );
    }

    /**
     * Return names of asset statuses that are excluded from BitLocker requirement, keyed by ID.
     *
     * @return array<int, string>
     */
    public static function getBitlockerExcludedStatusMap(): array
    {
        if (static::$bitlockerExcludedMapCache !== null) {
            return static::$bitlockerExcludedMapCache;
        }

        return static::$bitlockerExcludedMapCache = Cache::remember(
            'asset_status.bitlocker_excluded_map',
            3600,
            fn () => static::query()
                ->where('requires_bitlocker', false)
                ->pluck('asset_status', 'id')
                ->filter()
                ->all()
        );
    }

    /**
     * Return names of asset statuses that are excluded from BitLocker requirement.
     *
     * @return string[]
     */
    public static function getBitlockerExcludedStatusNames(): array
    {
        return array_values(static::getBitlockerExcludedStatusMap());
    }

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
        Cache::forget('asset_status.bitlocker_required_ids');
        Cache::forget('asset_status.bitlocker_excluded_map');
        static::$nameCache = [];
        static::$bitlockerRequiredIdsCache = null;
        static::$bitlockerExcludedMapCache = null;
    }

    public function color()
    {
        return $this->belongsTo(Color::class);
    }
}