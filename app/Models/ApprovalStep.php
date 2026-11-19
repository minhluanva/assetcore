<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApprovalStep extends Model
{
    protected $fillable = [
        'approval_flow_id',
        'name',
        'key',
        'role',
        'user_id',
        'dynamic_role',
        'sort_order',
        'require_signature',
    ];

    protected $casts = [
        'require_signature' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function flow(): BelongsTo
    {
        return $this->belongsTo(ApprovalFlow::class, 'approval_flow_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
