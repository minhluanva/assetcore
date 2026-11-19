<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SupportTicket extends Model
{
    protected $fillable = [
        'type',
        'user_id',
        'asset_id',
        'assigned_to',
        'issue_description',
        'priority',
        'status',
        'resolved_at',
        'resolution_notes',
        'scheduled_date',
        'completed_date',
        'linked_ticket_id',
        'mail_sent',
    ];

    protected $casts = [
        'resolved_at' => 'datetime',
        'scheduled_date' => 'date',
        'completed_date' => 'date',
        'mail_sent' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::updated(function (SupportTicket $ticket) {
            // Auto-update hardware when an upgrade or maintenance ticket with upgrade details is resolved
            if (
                in_array($ticket->type, ['upgrade', 'maintenance'])
                && $ticket->status === 'Resolved'
                && $ticket->isDirty('status')
                && $ticket->asset_id
                && $ticket->upgradeDetails()->exists()
            ) {
                $ticket->applyUpgradeToHardware();
            }
        });
    }

    /**
     * Apply approved upgrade values to the hardware record.
     * Uses approved_value if set, otherwise falls back to requested_value.
     * The original current_value is preserved in ticket_upgrade_details as history.
     */
    public function applyUpgradeToHardware(): void
    {
        $hardware = $this->asset?->hardware;

        if (! $hardware) {
            return;
        }

        $componentToColumn = [
            'cpu' => 'cpu',
            'ram' => 'ram',
            'storage_type' => 'storage_type',
            'storage_capacity' => 'storage_capacity',
            'gpu' => 'gpu',
            'os' => 'os',
        ];

        $upgradedSummary = [];

        foreach ($this->upgradeDetails as $detail) {
            $column = $componentToColumn[$detail->component] ?? null;
            $newValue = $detail->approved_value ?: $detail->requested_value;

            if ($column && in_array($column, $hardware->getFillable())) {
                $hardware->{$column} = $newValue;
            }

            if (! empty($newValue)) {
                $upgradedSummary[] = strtoupper($detail->component) . ": {$newValue}";
            }

            // Also update legacy specifications text if it contains the old value
            if (! empty($detail->current_value) && ! empty($hardware->specifications) && ! empty($newValue)) {
                $hardware->specifications = str_ireplace($detail->current_value, $newValue, $hardware->specifications);
            }
        }

        $hardware->save();

        // Automatically send email notification to assigned user when maintenance/upgrade is completed
        $user = $this->user ?: $this->asset?->currentAssignment?->user;
        if ($user && $user->email) {
            try {
                $specsText = ! empty($upgradedSummary) ? implode(', ', $upgradedSummary) : __('Hardware updated');
                $typeTitle = $this->type === 'maintenance'
                    ? __('Maintenance & Hardware Upgrade Completed')
                    : __('Asset Hardware Upgraded');

                $user->notify(new \App\Notifications\FlexibleNotification([
                    'via' => ['mail'],
                    'title' => $typeTitle,
                    'message' => __('Your assigned device (:code - :name) has completed maintenance/upgrade: :specs.', [
                        'code' => $this->asset?->Asset_Code ?? 'N/A',
                        'name' => $this->asset?->asset ?? 'Device',
                        'specs' => $specsText,
                    ]),
                    'actionLabel' => __('View Tickets'),
                    'actionUrl' => url('/user/support-tickets'),
                    'type' => 'info',
                ]));
                $this->updateQuietly(['mail_sent' => true]);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::error("Failed sending ticket completion email to user {$user->id}: " . $e->getMessage());
            }
        }
    }

    // --- Relations ---

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function asset()
    {
        return $this->belongsTo(Asset::class);
    }

    public function assignedTo()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function upgradeDetails()
    {
        return $this->hasMany(TicketUpgradeDetail::class);
    }

    public function linkedTicket()
    {
        return $this->belongsTo(SupportTicket::class, 'linked_ticket_id');
    }

    public function childTickets()
    {
        return $this->hasMany(SupportTicket::class, 'linked_ticket_id');
    }

    // --- Scopes ---

    public function scopeOfType($query, string $type)
    {
        return $query->where('type', $type);
    }
}
