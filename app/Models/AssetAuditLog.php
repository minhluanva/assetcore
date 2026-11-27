<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssetAuditLog extends Model
{
    protected $fillable = [
        'user_id',
        'asset_id',
        'action',
        'description',
        'old_values',
        'new_values',
        'ip_address',
    ];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    public static function record(
        string $action,
        ?string $description = null,
        ?int $assetId = null,
        ?array $oldValues = null,
        ?array $newValues = null
    ): void {
        try {
            static::create([
                'user_id' => auth()->id(),
                'asset_id' => $assetId,
                'action' => $action,
                'description' => $description,
                'old_values' => $oldValues,
                'new_values' => $newValues,
                'ip_address' => request()?->ip(),
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('AssetAuditLog record failed: ' . $e->getMessage());
        }
    }

    public static function actionOptions(): array
    {
        return [
            'bitlocker_updated' => __('BitLocker Updated'),
            'bitlocker_imported' => __('BitLocker Bulk Imported'),
            'bitlocker_config_updated' => __('BitLocker Config Updated'),
            'hardware_updated' => __('Hardware Updated'),
            'asset_deleted' => __('Asset Deleted'),
            'qr_printed' => __('QR Label Printed'),
        ];
    }
}
