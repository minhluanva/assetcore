<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class NetworkInfrastructure extends Model
{
    use HasFactory;

    protected $table = 'network_infrastructure';

    protected $fillable = [
        'category',
        'name',
        'asset_code',
        'connection',
        'ip_address',
        'vlan_id',
        'mac_address',
        'area',
        'ap_type',
        'status',
        'owner',
        'notes',
        'channel',
        'image',
    ];

    /**
     * Scope: only WiFi access points.
     */
    public function scopeWifi(Builder $query): Builder
    {
        return $query->where('category', 'wifi');
    }

    /**
     * Scope: only cameras.
     */
    public function scopeCamera(Builder $query): Builder
    {
        return $query->where('category', 'camera');
    }

    /**
     * Scope: only printers.
     */
    public function scopePrinter(Builder $query): Builder
    {
        return $query->where('category', 'printer');
    }

    /**
     * Scope: only projectors.
     */
    public function scopeProjector(Builder $query): Builder
    {
        return $query->where('category', 'projector');
    }

    /**
     * Scope: only active devices.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }

    protected static function booted(): void
    {
        static::saving(function (NetworkInfrastructure $model) {
            // Auto rename image to IP address if IP is available
            if ($model->category === 'camera' && !empty($model->ip_address) && !empty($model->image)) {
                $disk = \Illuminate\Support\Facades\Storage::disk('public');
                $ext = strtolower(pathinfo($model->image, PATHINFO_EXTENSION)) ?: 'png';
                $cleanIp = trim($model->ip_address);
                $targetRelPath = 'cameras/' . $cleanIp . '.' . $ext;

                if ($model->image !== $targetRelPath && $disk->exists($model->image)) {
                    if ($disk->exists($targetRelPath)) {
                        $disk->delete($targetRelPath);
                    }
                    $disk->move($model->image, $targetRelPath);
                    $model->image = $targetRelPath;
                }
            }
        });

        static::updating(function (NetworkInfrastructure $model) {
            // Delete old image file when image is replaced with a new one
            if ($model->isDirty('image') && $model->getOriginal('image')) {
                $oldPath = $model->getOriginal('image');
                $disk = \Illuminate\Support\Facades\Storage::disk('public');
                if ($oldPath && $oldPath !== $model->image && $disk->exists($oldPath)) {
                    $disk->delete($oldPath);
                }
            }
        });

        static::deleting(function (NetworkInfrastructure $model) {
            // Delete image file from disk when record is deleted
            if ($model->image) {
                $disk = \Illuminate\Support\Facades\Storage::disk('public');
                if ($disk->exists($model->image)) {
                    $disk->delete($model->image);
                }
            }
        });
    }
}
