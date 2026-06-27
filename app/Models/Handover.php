<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Support\Facades\Storage;

class Handover extends Model
{
    protected static function booted(): void
    {
        static::deleting(function (Handover $handover) {
            // Xóa file PDF khỏi disk khi xóa biên bản bàn giao
            if ($handover->pdf_path && Storage::disk('public')->exists($handover->pdf_path)) {
                Storage::disk('public')->delete($handover->pdf_path);
            }
        });
    }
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

    public function notifyCompletion()
    {
        if ($this->isFullySigned()) {
            $service = app(\App\Services\HandoverExportService::class);
            $pdfPath = $service->exportToPdf($this);

            $originalLocale = app()->getLocale();

            // Notify Recipient
            if ($this->user && $this->user->email) {
                app()->setLocale($this->user->locale ?? config('app.locale'));
                
                $data = [
                    'title' => __('Handover Protocol Completed'),
                    'message' => __('All parties have signed the handover protocol (:id). You can find the official document attached.', ['id' => $this->id]),
                    'actionLabel' => __('View in App'),
                    'actionUrl' => url('/app/handovers'),
                    'type' => 'success',
                    'attachments' => [$pdfPath],
                ];
                
                $this->user->notify((new \App\Notifications\FlexibleNotification($data))->locale(app()->getLocale()));
            }

            // Notify Admin
            if ($this->admin && $this->admin->email) {
                app()->setLocale($this->admin->locale ?? config('app.locale'));
                
                $data = [
                    'title' => __('Handover Protocol Completed'),
                    'message' => __('All parties have signed the handover protocol (:id). You can find the official document attached.', ['id' => $this->id]),
                    'actionLabel' => __('View in App'),
                    'actionUrl' => url('/admin/handovers'),
                    'type' => 'success',
                    'attachments' => [$pdfPath],
                ];
                
                $this->admin->notify((new \App\Notifications\FlexibleNotification($data))->locale(app()->getLocale()));
            }

            app()->setLocale($originalLocale);
        }
    }

    public function isFullySigned(): bool
    {
        return !is_null($this->user_signed_at) && 
               !is_null($this->admin_signed_at) && 
               !is_null($this->manager_signed_at) && 
               !is_null($this->internal_control_signed_at);
    }
}
