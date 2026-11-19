<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HandoverAccountingLog extends Model
{
    protected $fillable = [
        'handover_id',
        'sent_by',
        'sent_to',
        'sent_cc',
        'note',
        'status',
        'error_message',
    ];

    public function handover(): BelongsTo
    {
        return $this->belongsTo(Handover::class);
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sent_by');
    }
}
