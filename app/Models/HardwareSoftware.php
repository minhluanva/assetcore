<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HardwareSoftware extends Model
{
    protected $table = 'hardware_software';

    protected $fillable = [
        'hardware_asset_id',
        'software_asset_id',
        'software_name',
        'version',
        'remarks',
    ];

    public function hardware()
    {
        return $this->belongsTo(Hardware::class, 'hardware_asset_id', 'asset_id');
    }

    public function softwareAsset()
    {
        return $this->belongsTo(Software::class, 'software_asset_id', 'asset_id');
    }
}
