<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Material extends Model
{
    protected $fillable = [
        'peripheral_type_id',
        'material_code',
        'material_name',
        'image',
        'unit',
        'current_stock',
        'min_stock',
        'is_recurring',
        'suggestion_threshold_months',
        'description',
    ];

    public function peripheralType(): BelongsTo
    {
        return $this->belongsTo(PeripheralType::class, 'peripheral_type_id');
    }

    public function divisions(): BelongsToMany
    {
        return $this->belongsToMany(Division::class, 'division_material');
    }

    public function inbounds(): HasMany
    {
        return $this->hasMany(WarehouseInbound::class, 'material_id');
    }

    public function latestInbound(): HasOne
    {
        return $this->hasOne(WarehouseInbound::class, 'material_id')->latestOfMany('warehouse_date');
    }

    public static function generateNextAdHocCode(): string
    {
        $lastCode = static::where('material_code', 'like', 'IS-%')
            ->orderByRaw("CAST(SUBSTRING(material_code, 4) AS UNSIGNED) DESC")
            ->value('material_code');

        $nextNum = $lastCode ? ((int) substr($lastCode, 3)) + 1 : 1;

        return 'IS-' . str_pad($nextNum, 4, '0', STR_PAD_LEFT);
    }
}
