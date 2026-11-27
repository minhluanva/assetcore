<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Support\Facades\Log;

class Handover extends Model
{
    public function approvalRequest(): MorphOne
    {
        return $this->morphOne(ApprovalRequest::class, 'approvable');
    }

    protected $fillable = [
        'user_id',
        'admin_id',
        'manager_id',
        'internal_control_id',
        'transferor_id',
        'type',
        'condition_notes',
        'admin_signed_at',
        'user_signed_at',
        'manager_signed_at',
        'internal_control_signed_at',
        'user_signature',
        'admin_signature',
        'manager_signature',
        'internal_control_signature',
        'user_signature_path',
        'admin_signature_path',
        'manager_signature_path',
        'internal_control_signature_path',
        'manager_name',
        'internal_control_name',
        'transferor_name_snapshot',
        'recipient_name_snapshot',
        'pdf_path',
    ];

    protected $casts = [
        'admin_signed_at' => 'datetime',
        'user_signed_at' => 'datetime',
        'manager_signed_at' => 'datetime',
        'internal_control_signed_at' => 'datetime',
    ];

    public function assignments()
    {
        return $this->belongsToMany(Assignment::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function admin()
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    public function manager()
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    public function internalControl()
    {
        return $this->belongsTo(User::class, 'internal_control_id');
    }

    public function transferor()
    {
        return $this->belongsTo(User::class, 'transferor_id');
    }

    /**
     * Resolve display name for "Handed over by" (Người giao).
     */
    public function getDisplayTransferorName(): string
    {
        if (filled($this->transferor_name_snapshot)) {
            return $this->transferor_name_snapshot;
        }

        if ($this->transferor?->name) {
            return $this->transferor->name;
        }

        if (strtolower((string) $this->type) === 'outbound') {
            return $this->admin?->name ?? __('IT Warehouse');
        }

        $firstAssignmentUser = $this->relationLoaded('assignments')
            ? $this->assignments->first()?->user?->name
            : null;

        return $firstAssignmentUser ?? $this->admin?->name ?? __('N/A');
    }

    /**
     * Resolve display name for "Received by" (Người nhận).
     */
    public function getDisplayRecipientName(): string
    {
        if (filled($this->recipient_name_snapshot)) {
            return $this->recipient_name_snapshot;
        }

        if ($this->user?->name) {
            return $this->user->name;
        }

        if (strtolower((string) $this->type) === 'inbound') {
            return $this->admin?->name ?? __('IT Warehouse');
        }

        return __('N/A');
    }

    public function accountingLogs(): HasMany
    {
        return $this->hasMany(HandoverAccountingLog::class);
    }

    public function latestAccountingLog(): HasOne
    {
        return $this->hasOne(HandoverAccountingLog::class)->latestOfMany();
    }

    public function notifyCompletion(): void
    {
        if (! $this->isFullySigned()) {
            return;
        }

        try {
            $this->sendCompletionNotifications();
        } catch (\Throwable $e) {
            Log::error('Failed to send handover completion notifications', [
                'handover_id' => $this->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    protected function sendCompletionNotifications(): void
    {
        $service = app(\App\Services\HandoverExportService::class);
        $attachmentData = [];

        try {
            $attachmentData = [[
                'data' => $service->exportToPdf($this),
                'name' => $service->filename($this),
                'options' => ['mime' => 'application/pdf'],
            ]];
        } catch (\Throwable $e) {
            Log::error('Failed to generate PDF for handover completion notifications', [
                'handover_id' => $this->id,
                'error' => $e->getMessage(),
            ]);
        }

        $originalLocale = app()->getLocale();

        try {
            if ($this->user && $this->user->email) {
                try {
                    app()->setLocale($this->user->locale ?? config('app.locale'));

                    $this->user->notify((new \App\Notifications\FlexibleNotification([
                        'title' => __('Handover Protocol Completed'),
                        'message' => __('All parties have signed the handover protocol (:id). You can find the official document attached.', ['id' => $this->id]),
                        'actionLabel' => __('View in App'),
                        'actionUrl' => url('/user/handovers'),
                        'type' => 'success',
                        'attachmentData' => $attachmentData ?: null,
                    ]))->locale(app()->getLocale()));
                } catch (\Throwable $e) {
                    Log::error('Failed to send handover completion notification to user', [
                        'handover_id' => $this->id,
                        'user_id' => $this->user->id,
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            if ($this->admin && $this->admin->email) {
                try {
                    app()->setLocale($this->admin->locale ?? config('app.locale'));

                    $this->admin->notify((new \App\Notifications\FlexibleNotification([
                        'title' => __('Handover Protocol Completed'),
                        'message' => __('All parties have signed the handover protocol (:id). You can find the official document attached.', ['id' => $this->id]),
                        'actionLabel' => __('View in App'),
                        'actionUrl' => url('/admin/handovers'),
                        'type' => 'success',
                        'attachmentData' => $attachmentData ?: null,
                    ]))->locale(app()->getLocale()));
                } catch (\Throwable $e) {
                    Log::error('Failed to send handover completion notification to admin', [
                        'handover_id' => $this->id,
                        'admin_id' => $this->admin->id,
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            try {
                $this->notifyAccountingIfEnabled();
            } catch (\Throwable $e) {
                Log::error('Failed to send auto-send notification to accounting', [
                    'handover_id' => $this->id,
                    'error' => $e->getMessage(),
                ]);
            }
        } finally {
            app()->setLocale($originalLocale);
        }
    }

    protected function notifyAccountingIfEnabled(): void
    {
        $accountingService = app(\App\Services\HandoverAccountingService::class);

        if (! $accountingService->shouldAutoSend($this)) {
            return;
        }

        $settings = MailSetting::where('is_active', true)->first();
        if (! $settings) {
            return;
        }

        try {
            $log = $accountingService->send(
                handover: $this,
                recipients: $settings->mail_group,
                note: __('A fully signed handover protocol (:id) is attached for Accounting.', ['id' => $this->id]),
                sentBy: null,
                subject: __('Handover Protocol Completed'),
                cc: $settings->accounting_cc
            );

            if ($log->status === 'failed') {
                \Filament\Notifications\Notification::make()
                    ->title(__('Handover signed successfully, but mail to Accounting failed'))
                    ->body(__('The signature was recorded, but we could not email Accounting. Please send it manually from the Handovers table.'))
                    ->warning()
                    ->persistent()
                    ->send();
            }
        } catch (\Throwable $e) {
            Log::error('Failed during auto-send delivery to accounting', [
                'handover_id' => $this->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    public function isFullySigned(): bool
    {
        return ! is_null($this->user_signed_at)
            && ! is_null($this->admin_signed_at)
            && ! is_null($this->manager_signed_at)
            && ! is_null($this->internal_control_signed_at);
    }

    public function scopeFullySigned($query)
    {
        return $query->whereNotNull('user_signed_at')
            ->whereNotNull('admin_signed_at')
            ->whereNotNull('manager_signed_at')
            ->whereNotNull('internal_control_signed_at');
    }
}
