<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RestockOrderAdjustment extends Model
{
    public const SOURCE_WAREHOUSE = 'warehouse';
    public const SOURCE_REVIEWER = 'reviewer';
    public const SOURCE_SYSTEM = 'system';

    protected $fillable = [
        'restock_order_id',
        'restock_batch_id',
        'old_quantity',
        'new_quantity',
        'source',
        'user_id',
        'actor_name',
        'notes',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(RestockOrder::class, 'restock_order_id');
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(RestockBatch::class, 'restock_batch_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function sourceLabel(): string
    {
        return match ($this->source) {
            self::SOURCE_WAREHOUSE => __('Warehouse'),
            self::SOURCE_REVIEWER => __('Buyer / Reviewer'),
            default => __('System'),
        };
    }
}
