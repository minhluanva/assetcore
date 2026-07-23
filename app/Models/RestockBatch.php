<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class RestockBatch extends Model
{
    public const STATUS_PENDING_REVIEW = 'pending_review';
    public const STATUS_CONFIRMED = 'confirmed';
    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'token',
        'token_expires_at',
        'user_id',
        'recipient_email',
        'cc_emails',
        'notes',
        'status',
        'reviewer_notes',
        'reviewed_at',
        'sent_at',
        'last_resent_at',
    ];

    protected $casts = [
        'cc_emails' => 'array',
        'token_expires_at' => 'datetime',
        'reviewed_at' => 'datetime',
        'sent_at' => 'datetime',
        'last_resent_at' => 'datetime',
    ];

    public static function generateToken(): string
    {
        return Str::random(64);
    }

    public function isExpired(): bool
    {
        return $this->token_expires_at->isPast();
    }

    public function isReviewable(): bool
    {
        return $this->status === self::STATUS_PENDING_REVIEW && ! $this->isExpired();
    }

    public function reviewUrl(): string
    {
        return url(route('restock-review.show', ['token' => $this->token], false));
    }

    public function renewReviewAccess(int $days = 7): void
    {
        $this->update([
            'token' => self::generateToken(),
            'token_expires_at' => now()->addDays($days),
        ]);
    }

    public function extendReviewAccess(int $days = 7): void
    {
        $this->update([
            'token_expires_at' => now()->addDays($days),
        ]);
    }

    public function canResendReviewEmail(): bool
    {
        return $this->status === self::STATUS_PENDING_REVIEW
            && $this->orders()->where('status', RestockOrder::STATUS_PENDING_REVIEW)->exists();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(RestockOrder::class);
    }
}
