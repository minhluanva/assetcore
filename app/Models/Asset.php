<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Asset extends Model
{
    use HasFactory;

    protected $fillable = [
        'asset_type',
        'asset_status',
        'model_id',
        'cost_code',
        'Asset_Code',
        'remarks',
        'factory_id',
        'warehouse_outbound_id',
        'department',
        'area',
    ];
    
    protected static function booted()
    {
        static::deleting(function ($asset) {
            // Cascade delete related records to maintain synchronization
            $asset->hardware()?->delete();
            $asset->software()?->delete();
            $asset->peripherals()?->delete();
            $asset->assignments()?->delete();
        });
    }

    // public function brand()
    // {
    //     // Access brand through model relationship
    //     return $this->model?->brand;
    // }

    public function model()
    {
        return $this->belongsTo(ProductModel::class);
    }

    public function hardware()
    {
        return $this->hasOne(Hardware::class);
    }
    public function software()
    {
        return $this->hasOne(Software::class);
    }

    public function peripherals()
    {
        return $this->hasOne(Peripheral::class);
    }

    public function costCode()
    {
        return $this->belongsTo(CostCode::class, 'cost_code', 'id');
    }

    public function factory()
    {
        return $this->belongsTo(DeviceLocation::class, 'factory_id');
    }

    public function warehouseOutbound()
    {
        return $this->belongsTo(WarehouseOutbound::class, 'warehouse_outbound_id');
    }

    public function scopeForFactory(Builder $query, ?int $factoryId): Builder
    {
        if ($factoryId === null) {
            return $query;
        }

        return $query->where('assets.factory_id', $factoryId);
    }

    public function scopeForCategory(Builder $query, string|array $category): Builder
    {
        $categories = (array) $category;
        $typeIds = [];
        foreach ($categories as $cat) {
            $typeIds = array_merge($typeIds, HardwareType::getTypeIdsByCategory($cat));
        }

        return $query->whereHas('hardware', fn (Builder $q) => $q->whereIn('hardware_type', array_values(array_unique($typeIds)) ?: [-1]));
    }

    public function installedSoftware()
    {
        return $this->hasManyThrough(
            Software::class,
            HardwareSoftware::class,
            'hardware_asset_id', // Foreign key on hardware_software
            'asset_id', // Foreign key on software
            'id', // Local key on hardware
            'software_asset_id' // Local key on pivot
        );
    }

    public function installedHardware()
    {
        return $this->hasManyThrough(
            Hardware::class,
            HardwareSoftware::class,
            'software_asset_id', // Foreign key on hardware_software
            'asset_id', // Foreign key on hardware
            'id', // Local key on assets
            'hardware_asset_id' // Local key on pivot
        );
    }


    public function purchases()
    {
        return $this->hasMany(Purchase::class);
    }

    public function lifecycle()
    {
        return $this->hasOne(Lifecycle::class);
    }

    public function assignments()
    {
        return $this->hasMany(Assignment::class);
    }

    public function supportTickets()
    {
        return $this->hasMany(SupportTicket::class);
    }

    /**
     * Handover protocols linked to this asset through its assignments.
     */
    public function handovers(): Builder
    {
        return Handover::query()
            ->whereHas('assignments', fn (Builder $query) => $query->where('asset_id', $this->getKey()));
    }

    public function currentAssignment()
    {
        return $this->hasOne(Assignment::class)->latestOfMany();
    }

    public function assetStatus()
    {
        return $this->belongsTo(AssetStatus::class, 'asset_status', 'id');
    }

    public function getDetailsAttribute()
    {
        // Prefer joined aliases when present (used by table queries) to avoid extra relation queries.
        if ($this->asset_type === 'hardware') {
            $hw = $this->hardware;

            if ($hw) {
                if (array_key_exists('hardware_specifications', $this->attributes) && !empty($this->attributes['hardware_specifications'])) {
                    return (string) $this->attributes['hardware_specifications'];
                }

                if (!empty($hw->specifications)) {
                    return (string) $hw->specifications;
                }

                $parts = array_filter([
                    $hw->cpu,
                    $hw->ram,
                    trim("{$hw->storage_capacity} {$hw->storage_type}"),
                    $hw->gpu,
                ]);

                if (! empty($parts)) {
                    return implode(' | ', $parts);
                }
            }
        }

        if ($this->asset_type === 'software') {
            if (array_key_exists('software_version', $this->attributes)) {
                return (string) ($this->attributes['software_version'] ?? '');
            }

            return (string) ($this->software?->version ?? '');
        }

        if ($this->asset_type === 'peripherals') {
            if (array_key_exists('peripherals_specifications', $this->attributes)) {
                return (string) ($this->attributes['peripherals_specifications'] ?? '');
            }

            return (string) ($this->peripherals?->specifications ?? '');
        }

        return '';
    }

    public function getAssetAttribute(): ?string
    {
        // Ưu tiên hiển thị cấu hình / thông số (details) trước
        $name = $this->details;

        // Nếu không có thông số, thử lấy Brand + Model
        if (!$name && $this->model && $this->model->brand) {
            if ($this->asset_type === 'software') {
                $name = $this->model->brand->name;
            } else {
                $name = "{$this->model->brand->name} {$this->model->name}";
            }
        }

        // Nếu vẫn không có, trả về Mã Tài Sản hoặc N/A
        if (!$name) {
            return $this->Asset_Code ?: 'N/A';
        }

        return $name;
    }
}
