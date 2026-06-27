<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;


class Material extends Model
{


    protected $fillable = [
        'peripheral_type_id',
        'material_code',
        'material_name',
        'image',
        'unit',
        'current_stock',
        'min_stock',
        'is_recurring',
        'suggestion_threshold_months',
        'description',
    ];

    public function peripheralType(): BelongsTo
    {
        return $this->belongsTo(PeripheralType::class, 'peripheral_type_id');
    }

    public function divisions(): BelongsToMany
    {
        return $this->belongsToMany(Division::class, 'division_material');
    }
}
