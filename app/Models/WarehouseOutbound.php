<?php

// app/Models/WarehouseOutbound.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WarehouseOutbound extends Model
{
    protected $table = 'warehouse_outbound';
    
    public const STATUS_ACTIVE = 'active';
    public const STATUS_CANCELED = 'canceled';

    protected $fillable = [
        'peripheral_type_id',
        'inbound_id',
        'material_id',
        'warehouse_outbound',
        'quantity',
        'unit_price',
        'user_id',
        'department',
        'outbound_month',
        'outbound_date',
        'notes',
        'status',
    ];

    protected $attributes = [
        'status' => self::STATUS_ACTIVE,
    ];

    public function scopeActive($query)
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    protected $casts = [
        'outbound_date' => 'date',
        'unit_price' => 'decimal:2',
    ];

    // Liên kết đến PeripheralType
    public function peripheralType(): BelongsTo
    {
        return $this->belongsTo(PeripheralType::class, 'peripheral_type_id');
    }

    // Liên kết đến WarehouseInbound (null khi tính theo bình quân gia quyền)
    public function inbound(): BelongsTo
    {
        return $this->belongsTo(WarehouseInbound::class, 'inbound_id');
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class, 'material_id');
    }

    // Liên kết đến User
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function assets(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Asset::class, 'warehouse_outbound_id');
    }

    // Tính tổng tiền xuất
    public function getTotalPrice()
    {
        return $this->quantity * $this->unit_price;
    }
}
