<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Device extends Model
{
    use HasFactory;

    protected $fillable = [
        'location_id',
        'rack_id',
        'device_type_id',
        'device_name',
        'brand',
        'model',
        'serial_number',
        'asset_tag',
        'u_position',
        'u_size',
        'management_ip',
        'service_ip',
        'mac_address',
        'power_watts',
        'status',
        'purchase_date',
        'warranty_months',
        'warranty_expiration',
        'purchase_cost',
        'vendor',
        'po_number',
        'notes',
        'coord_x',
        'coord_y',
        'area',
    ];

    protected $casts = [
        'purchase_date' => 'date',
        'warranty_expiration' => 'date',
        'purchase_cost' => 'decimal:2',
    ];

    protected $appends = ['floor_address', 'warranty_period_label', 'warranty_remaining_label'];

    public function getFloorAddressAttribute(): ?string
    {
        if ($this->coord_x !== null && $this->coord_y !== null) {
            return 'X' . $this->coord_x . 'Y' . $this->coord_y;
        }
        return null;
    }

    /**
     * Format warranty period (e.g., "1 năm", "2 năm", "6 tháng").
     */
    public function getWarrantyPeriodLabelAttribute(): ?string
    {
        if (!$this->warranty_months) {
            if ($this->purchase_date && $this->warranty_expiration) {
                $months = (int) round($this->purchase_date->diffInMonths($this->warranty_expiration));
                return static::formatMonthsToLabel($months);
            }
            return null;
        }

        return static::formatMonthsToLabel($this->warranty_months);
    }

    /**
     * Format remaining warranty status (e.g., "Còn 10 tháng", "Còn 1 năm 2 tháng", "Hết bảo hành").
     */
    public function getWarrantyRemainingLabelAttribute(): ?string
    {
        if (!$this->warranty_expiration) {
            return __('Chưa có thông tin');
        }

        $now = Carbon::now()->startOfDay();
        $expiry = Carbon::parse($this->warranty_expiration)->startOfDay();

        if ($expiry->isPast()) {
            $diffMonths = (int) round($expiry->diffInMonths($now));
            if ($diffMonths == 0) {
                return __('Hết hạn tháng này');
            }
            return __('Đã hết hạn (:time trước)', ['time' => static::formatMonthsToLabel($diffMonths)]);
        }

        $diffMonths = (int) ceil($now->diffInFloatMonths($expiry));

        if ($diffMonths <= 0) {
            return __('Sắp hết hạn tháng này');
        }

        return __('Còn :time', ['time' => static::formatMonthsToLabel($diffMonths)]);
    }

    public static function formatMonthsToLabel(int $months): string
    {
        if ($months <= 0) {
            return '0 tháng';
        }

        if ($months % 12 === 0) {
            $years = $months / 12;
            return $years . ' năm';
        }

        if ($months > 12) {
            $years = floor($months / 12);
            $remMonths = $months % 12;
            return $years . ' năm ' . $remMonths . ' tháng';
        }

        return $months . ' tháng';
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(DeviceLocation::class, 'location_id');
    }

    public function rack(): BelongsTo
    {
        return $this->belongsTo(Rack::class);
    }

    public function deviceType(): BelongsTo
    {
        return $this->belongsTo(DeviceType::class, 'device_type_id');
    }

    public function scopeUnracked($query)
    {
        return $query->whereNull('rack_id')->orWhereNull('u_position')->orWhere('u_position', '');
    }
}

