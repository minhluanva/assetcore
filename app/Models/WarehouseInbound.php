<?php

// app/Models/WarehouseInbound.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Vendor;

class WarehouseInbound extends Model
{
    protected $table = 'warehouse_inbound';
    
    protected $fillable = [
        'peripheral_type_id',
        'invoice_code',
        'receipt_number',
        'material_id',
        'unit',
        // 'model_id',
        'quantity',
        'total_price',
        'vendor_id',
        'warehouse_month',
        'warehouse_date',
        'notes',
    ];

    protected $casts = [
        'warehouse_date' => 'date',
        'total_price' => 'decimal:2',
    ];
    public function inbound()
    {
        return $this->belongsTo(WarehouseInbound::class, 'inbound_id');
    }
    // Liên kết đến PeripheralType
    public function peripheralType(): BelongsTo
    {
        return $this->belongsTo(PeripheralType::class, 'peripheral_type_id');
    }

    // Liên kết đến ProductModel
    // public function model(): BelongsTo
    // {
    //     return $this->belongsTo(ProductModel::class, 'model_id');
    // }
    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class, 'material_id');
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'vendor_id');
    }
    // Liên kết đến WarehouseOutbound (1 lô nhập có nhiều xuất)
    public function outbounds(): HasMany
    {
        return $this->hasMany(WarehouseOutbound::class, 'inbound_id');
    }

    /**
     * Đơn giá trung bình = tổng tiền / số lượng (user nhập tổng tiền đơn hàng, không nhập đơn giá)
     */
    public function getUnitPriceAttribute(): float
    {
        return $this->quantity > 0 ? (float) ($this->total_price / $this->quantity) : 0;
    }

    /**
     * Tổng tiền có VAT 8%
     */
    public function getTotalPriceWithVatAttribute(): float
    {
        return (float) ($this->total_price * 1.08);
    }

    // Tính số lượng còn lại của lô này (chỉ phiếu xuất còn hiệu lực)
    public function getRemainingQuantity()
    {
        $outboundQty = $this->outbounds()->where('status', \App\Models\WarehouseOutbound::STATUS_ACTIVE)->sum('quantity');
        return $this->quantity - $outboundQty;
    }

    // Tính tổng tiền nhập (total_price đã là tổng tiền của đơn hàng)
    public function getTotalPrice()
    {
        return $this->total_price;
    }

    /**
     * Tính tồn kho theo peripheral_type_id và model_id
     */
    public static function getAvailableStock(int $peripheralTypeId, ?int $modelId = null): int
    {
        $inboundQuery = self::where('peripheral_type_id', $peripheralTypeId);
        if ($modelId) {
            $inboundQuery->where('model_id', $modelId);
        }
        $totalInbound = $inboundQuery->sum('quantity');

        $outboundQuery = \App\Models\WarehouseOutbound::active()
            ->where('peripheral_type_id', $peripheralTypeId)
            ->whereHas('inbound', function($q) use ($modelId) {
                if ($modelId) {
                    $q->where('model_id', $modelId);
                }
            });
        $totalOutbound = $outboundQuery->sum('quantity');

        return max(0, $totalInbound - $totalOutbound);
    }

    /**
     * Tính tồn kho theo peripheral_type_id và material_id (dùng cho bình quân gia quyền)
     */
    public static function getAvailableStockByMaterial(int $peripheralTypeId, ?int $materialId): int
    {
        $inboundQuery = self::where('peripheral_type_id', $peripheralTypeId);
        if ($materialId !== null) {
            $inboundQuery->where('material_id', $materialId);
        }
        $totalInbound = $inboundQuery->sum('quantity');

        $outboundQuery = \App\Models\WarehouseOutbound::active()
            ->where('peripheral_type_id', $peripheralTypeId);
        if ($materialId !== null) {
            $outboundQuery->where(function ($q) use ($materialId) {
                $q->where('material_id', $materialId)
                    ->orWhereHas('inbound', fn ($q2) => $q2->where('material_id', $materialId));
            });
        }
        $totalOutbound = $outboundQuery->sum('quantity');

        return max(0, $totalInbound - $totalOutbound);
    }

    /**
     * Tổng tồn kho theo peripheral_type_id (tất cả vật tư) - dùng cho form Create Outbound khi chưa chọn material
     */
    public static function getTotalStockByPeripheralType(int $peripheralTypeId): int
    {
        $totalInbound = self::where('peripheral_type_id', $peripheralTypeId)->sum('quantity');
        $totalOutbound = \App\Models\WarehouseOutbound::active()
            ->where('peripheral_type_id', $peripheralTypeId)->sum('quantity');
        return max(0, $totalInbound - $totalOutbound);
    }

    /**
     * Tổng số lượng đã xuất theo (peripheral_type_id, material_id) - dùng cho bảng Warehouse Inbound
     */
    public static function getTotalOutboundByMaterial(int $peripheralTypeId, ?int $materialId): int
    {
        $q = \App\Models\WarehouseOutbound::active()
            ->where('peripheral_type_id', $peripheralTypeId);
        if ($materialId !== null) {
            $q->where(function ($query) use ($materialId) {
                $query->where('material_id', $materialId)
                    ->orWhereHas('inbound', fn ($q2) => $q2->where('material_id', $materialId));
            });
        } else {
            $q->whereNull('material_id');
        }
        return (int) $q->sum('quantity');
    }
}