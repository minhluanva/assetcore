<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Hardware extends Model
{
    use HasFactory;

    protected $primaryKey = 'asset_id'; // Specify the primary key if it's not the default 'id'

    protected $fillable = [
        'asset_id',
        'hardware_type',
        'IS_Code',
        'Asset_Code',
        'specifications',
        'cpu',
        'ram',
        'storage_type',
        'storage_capacity',
        'gpu',
        'os',
        'manufacturer',
        'warranty_expiration',
        'mac_address',
        'accessories',
        'remarks',
        'bitlocker_status',
        'bitlocker_key_id',
        'bitlocker_recovery_key',
        'bitlocker_reason',
    ];

    protected $casts = [
        'bitlocker_recovery_key' => 'encrypted',
    ];

    public function asset()
    {
        return $this->belongsTo(Asset::class, 'asset_id', 'id');
    }

    public function software()
    {
        return $this->belongsToMany(
            Software::class,
            'hardware_software',
            'hardware_asset_id',
            'software_asset_id'
        );
    }

    public function installedSoftwareRecords()
    {
        return $this->hasMany(HardwareSoftware::class, 'hardware_asset_id', 'asset_id');
    }

    public function hardwareType()
    {
        return $this->belongsTo(HardwareType::class, 'hardware_type', 'id');
    }

    // Override the getRouteKeyName method
    public function getRouteKeyName()
    {
        return 'asset_id';
    }
}
