<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DeviceLocation extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'description', 'type', 'parent_id', 'is_active'];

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

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
