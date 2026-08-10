<?php

namespace App\Models;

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
        'u_position',
        'u_size',
        'management_ip',
        'service_ip',
        'power_watts',
        'status',
        'warranty_expiration',
        'notes',
    ];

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
