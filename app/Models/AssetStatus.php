<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;


class AssetStatus extends Model
{
    use HasFactory;


    protected $fillable = ['asset_status', 'color_id'];

    /**
     * Find a status by its English name (safe for JSON columns).
     */
    public static function findByEnglishName(string $name): ?self
    {
        return static::where('asset_status', $name)->first();
    }

    public function color()
    {
        return $this->belongsTo(Color::class);
    }
}
