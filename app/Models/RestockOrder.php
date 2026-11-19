<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RestockOrder extends Model
{
    use HasFactory;

    protected $fillable = [
        'material_id',
        'quantity_ordered',
        'original_quantity_ordered',
        'quantity_received',
        'status',
        'user_id',
        'restock_batch_id',
        'notes',
        'vendor_email_sent_at',
        'vendor_email_sent_to',
    ];

    protected $casts = [
        'vendor_email_sent_at' => 'datetime',
    ];

    public const STATUS_DRAFT = 'draft';
    public const STATUS_PENDING_REVIEW = 'pending_review';
    public const STATUS_ORDERED = 'ordered';
    public const STATUS_RECEIVED = 'received';
    public const STATUS_CANCELLED = 'cancelled';

    public function isEditable(): bool
    {
        return in_array($this->status, [self::STATUS_DRAFT, self::STATUS_PENDING_REVIEW, self::STATUS_ORDERED], true);
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(RestockBatch::class, 'restock_batch_id');
    }

    public function adjustments(): HasMany
    {
        return $this->hasMany(RestockOrderAdjustment::class);
    }
}
