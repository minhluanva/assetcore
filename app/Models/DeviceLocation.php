<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;

class DeviceLocation extends Model
{
    use HasFactory;

    public const TYPE_FACTORY = 'factory';
    public const TYPE_BRANCH = 'branch';
    public const TYPE_COMPANY = 'company';
    public const TYPE_DATA_CENTER = 'data_center';
    public const TYPE_ROOM = 'room';

    protected $fillable = ['name', 'description', 'type', 'parent_id', 'is_active'];

    protected static function booted(): void
    {
        static::saved(fn () => static::clearOptionsCache());
        static::deleted(fn () => static::clearOptionsCache());
    }

    public static function typeOptions(): array
    {
        return [
            self::TYPE_FACTORY => __('Factory'),
            self::TYPE_BRANCH => __('Branch / Office'),
            self::TYPE_COMPANY => __('Company'),
            self::TYPE_DATA_CENTER => __('Data Center'),
            self::TYPE_ROOM => __('Server Room'),
        ];
    }

    /**
     * Ordered active locations (factories first, then alphabetical) for global selectors/filters.
     *
     * @return array<int, string>
     */
    public static function getSelectOptions(): array
    {
        return Cache::remember('device_locations.select_options', 600, function (): array {
            return static::active()
                ->orderByRaw("CASE WHEN type = 'factory' THEN 0 ELSE 1 END")
                ->orderBy('name')
                ->pluck('name', 'id')
                ->toArray();
        });
    }

    public static function clearOptionsCache(): void
    {
        Cache::forget('device_locations.select_options');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(DeviceLocation::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(DeviceLocation::class, 'parent_id');
    }

    public function racks(): HasMany
    {
        return $this->hasMany(Rack::class, 'location_id');
    }

    public function assets(): HasMany
    {
        return $this->hasMany(Asset::class, 'factory_id');
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'factory_id');
    }

    public function networkInfrastructures(): HasMany
    {
        return $this->hasMany(NetworkInfrastructure::class, 'location_id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeFactories($query)
    {
        return $query->where('type', self::TYPE_FACTORY);
    }
}
