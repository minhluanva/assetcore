<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;


class HardwareType extends Model
{
    use HasFactory;


    protected $primaryKey = 'id';
    public $incrementing = true;
    protected $keyType = 'int';

    protected $fillable = [
        'hardware_type',
        'default_lifecycle',
    ];

    public function hardware()
    {
        return $this->hasMany(Hardware::class, 'hardware_type', 'id');
    }
}
