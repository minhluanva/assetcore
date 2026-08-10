<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Rack extends Model
{
    use HasFactory;

    protected $fillable = ['location_id', 'name', 'position_detail', 'total_u_slots'];

    public function location(): BelongsTo
    {
        return $this->belongsTo(DeviceLocation::class, 'location_id');
    }

    public function devices(): HasMany
    {
        return $this->hasMany(Device::class);
    }

    public function getUsedUSlotsAttribute(): int
    {
        return $this->devices()->sum('u_size');
    }

    public function getRemainingUSlotsAttribute(): int
    {
        return max(0, $this->total_u_slots - $this->used_u_slots);
    }
}
