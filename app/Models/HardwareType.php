<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;


class HardwareType extends Model
{
    use HasFactory;

    public const CATEGORY_COMPUTER = 'computer';
    public const CATEGORY_MONITOR = 'monitor';
    public const CATEGORY_TOOL = 'tool';
    public const CATEGORY_COMPONENT = 'component';

    protected $primaryKey = 'id';
    public $incrementing = true;
    protected $keyType = 'int';

    protected $fillable = [
        'hardware_type',
        'category',
        'default_lifecycle',
    ];

    protected static function booted(): void
    {
        static::saved(fn () => static::clearCategoryCache());
        static::deleted(fn () => static::clearCategoryCache());
    }

    public static function categoryOptions(): array
    {
        return [
            self::CATEGORY_COMPUTER => __('Computers (Laptop / Desktop)'),
            self::CATEGORY_MONITOR => __('Monitor'),
            self::CATEGORY_TOOL => __('Tools & Equipment'),
            self::CATEGORY_COMPONENT => __('Component / Accessory'),
        ];
    }

    public function scopeCategory(Builder $query, string|array $category): Builder
    {
        return $query->whereIn('category', (array) $category);
    }

    public function scopeComputers(Builder $query): Builder
    {
        return $query->where('category', self::CATEGORY_COMPUTER);
    }

    public function scopeMonitors(Builder $query): Builder
    {
        return $query->where('category', self::CATEGORY_MONITOR);
    }

    public function scopeTools(Builder $query): Builder
    {
        return $query->where('category', self::CATEGORY_TOOL);
    }

    /**
     * Get cached hardware_type IDs belonging to a category.
     *
     * @return int[]
     */
    public static function getTypeIdsByCategory(string $category): array
    {
        return Cache::remember("hardware_types.ids.{$category}", 600, function () use ($category): array {
            $ids = static::query()
                ->where('category', $category)
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();

            // Defensive fallbacks for legacy IDs if category wasn't queried cleanly
            if (empty($ids) && $category === self::CATEGORY_COMPUTER) {
                return [1, 2];
            }
            if (empty($ids) && $category === self::CATEGORY_MONITOR) {
                return [8];
            }

            return $ids;
        });
    }

    /**
     * Options array [id => name] filtered by category.
     *
     * @return array<int, string>
     */
    public static function getOptionsByCategory(string|array $category): array
    {
        return static::query()
            ->whereIn('category', (array) $category)
            ->orderBy('hardware_type')
            ->pluck('hardware_type', 'id')
            ->toArray();
    }

    public static function clearCategoryCache(): void
    {
        foreach ([self::CATEGORY_COMPUTER, self::CATEGORY_MONITOR, self::CATEGORY_TOOL, self::CATEGORY_COMPONENT] as $cat) {
            Cache::forget("hardware_types.ids.{$cat}");
        }
        Cache::forget('hardware.computer_type_groups');
        Cache::forget('filter_hardware_type_options');
        Cache::forget('assignment_tabs.type_counts');
        Cache::forget('sidebar_category_counts_v1');
    }

    public function isComputer(): bool
    {
        return ($this->category ?? self::CATEGORY_COMPUTER) === self::CATEGORY_COMPUTER;
    }

    public function isMonitor(): bool
    {
        return $this->category === self::CATEGORY_MONITOR;
    }

    public function isTool(): bool
    {
        return $this->category === self::CATEGORY_TOOL;
    }

    public function hardware()
    {
        return $this->hasMany(Hardware::class, 'hardware_type', 'id');
    }
}
