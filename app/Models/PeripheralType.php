<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

use Illuminate\Database\Eloquent\Relations\HasMany;

use Spatie\Translatable\HasTranslations;

class PeripheralType extends Model
{
    use HasFactory;
    use HasTranslations;

    public $translatable = ['peripherals_type'];


    protected $primaryKey = 'id';
    public $incrementing = true;
    protected $keyType = 'int';

    protected $table = 'peripherals_types';

    protected $fillable = [
        'peripherals_type',
        'icon',
        'bg_color',
        'quantity_in_stock',
        'default_lifecycle',
        'asset_category',
        'default_hardware_type_id',
        'suggestion_min_stock',
    ];

    /**
     * Các loại linh kiện/phụ kiện được phép dùng cho luồng kho
     * (bàn phím, chuột, mực in, RAM).
     */
    public const CONSUMABLE_TYPES = [
        'Keyboard',
        'Mouse',
        'RAM',
        'Ink',
        'Printer Ink',
        'Mực in',
        'Bàn phím',
        'Chuột',
        'Cartridge',
        'Sata Cable',
        'Hard drive',
        'RJ45 Connector',
        'Other'
    ];

    /**
     * Scope chỉ lấy các loại phụ kiện tiêu hao được phép.
     * Matches against the English value stored in JSON.
     */
    public function scopeConsumables(Builder $query): Builder
    {
        return $query->whereIn('peripherals_type', self::CONSUMABLE_TYPES);
    }

    /**
     * Lấy options (id => tên) cho các loại tiêu hao.
     */
    public static function consumableOptions(): array
    {
        $locale = app()->getLocale();
        return static::query()
            ->consumables()
            ->get()
            ->pluck('peripherals_type', 'id')
            ->toArray();
    }

    public function defaultHardwareType()
    {
        return $this->belongsTo(HardwareType::class, 'default_hardware_type_id');
    }

    public function isTrackableAsset(): bool
    {
        return !empty($this->asset_category);
    }

    public function peripherals()
    {
        return $this->hasMany(Peripheral::class);
    }

    // Liên kết đến Periphera

    // Liên kết đến WarehouseInbound
    public function inbounds(): HasMany
    {
        return $this->hasMany(WarehouseInbound::class, 'peripheral_type_id');
    }

    // Liên kết đến WarehouseOutbound
    public function outbounds(): HasMany
    {
        return $this->hasMany(WarehouseOutbound::class, 'peripheral_type_id');
    }

    // Tính tổng số lượng trong kho (chỉ phiếu xuất còn hiệu lực)
    public function getTotalStock()
    {
        $totalInbound = $this->inbounds()->sum('quantity');
        $totalOutbound = $this->outbounds()->active()->sum('quantity');
        return $totalInbound - $totalOutbound;
    }
}
