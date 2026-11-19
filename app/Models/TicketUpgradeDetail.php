<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TicketUpgradeDetail extends Model
{
    protected $fillable = [
        'support_ticket_id',
        'component',
        'current_value',
        'requested_value',
        'approved_value',
    ];

    public function supportTicket()
    {
        return $this->belongsTo(SupportTicket::class);
    }

    /**
     * Available hardware components for upgrade tracking.
     */
    public static function componentOptions(): array
    {
        return [
            'cpu' => 'CPU',
            'ram' => 'RAM',
            'storage_type' => __('Storage Type'),
            'storage_capacity' => __('Storage Capacity'),
            'gpu' => 'GPU',
            'os' => __('Operating System'),
        ];
    }
}
