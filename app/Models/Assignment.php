<?php

namespace App\Models;

use Illuminate\Contracts\Database\Query\Builder as QueryBuilder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Assignment extends Model
{
    use HasFactory;

    // Ensure Assignment always uses the default connection (fb_assets)
    protected $connection = 'mysql';

    protected $fillable = [
        'asset_id',
        'employee_id', // Store manv value here
        'assigned_department',
        'assigned_location',
        'assignment_status',
        'start_date',
        'end_date',
        'remarks',
    ];

    protected static function booted()
    {
        static::deleted(function ($assignment) {
            if ($asset = $assignment->asset) {
                \App\Helpers\AssetStatusResolver::sync($asset);
            }
        });
    }

    public function asset()
    {
        return $this->belongsTo(Asset::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'employee_id', 'manv');
    }

    public function optionToBuy()
    {
        return $this->hasOne(OptionToBuy::class);
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(AssignmentStatus::class, 'assignment_status');
    }

    public function handovers()
    {
        return $this->belongsToMany(Handover::class);
    }

    /**
     * Assignments that represent assets currently held by an employee.
     */
    public function scopeCurrentlyInUse(Builder $query, ?string $employeeManv = null): Builder
    {
        $activeStatusId = AssignmentStatus::findByEnglishName('Active')?->id;

        $applyOpenAssignmentRules = function (QueryBuilder $q) use ($employeeManv, $activeStatusId): void {
            $q->whereNull('end_date')
                ->when(
                    filled($employeeManv),
                    fn (QueryBuilder $inner) => $inner->where('employee_id', $employeeManv)
                )
                ->when(
                    $activeStatusId,
                    fn (QueryBuilder $inner) => $inner->where('assignment_status', $activeStatusId),
                    fn (QueryBuilder $inner) => $inner->where(function ($holder) {
                        $holder->where(function ($emp) {
                            $emp->whereNotNull('employee_id')->where('employee_id', '!=', '');
                        })->orWhere(function ($dept) {
                            $dept->whereNotNull('assigned_department')->where('assigned_department', '!=', '');
                        })->orWhere(function ($loc) {
                            $loc->whereNotNull('assigned_location')->where('assigned_location', '!=', '');
                        });
                    })
                );
        };

        return $query
            ->where($applyOpenAssignmentRules)
            ->whereIn('id', function ($sub) use ($applyOpenAssignmentRules) {
                $sub->selectRaw('MAX(id)')
                    ->from('assignments')
                    ->where($applyOpenAssignmentRules)
                    ->groupBy('asset_id');
            });
    }

    public function isAssignedToHolder(): bool
    {
        return filled($this->employee_id)
            || filled($this->assigned_department)
            || filled($this->assigned_location);
    }

    public function getDisplayHolderAttribute(): ?string
    {
        if (filled($this->employee_id) && $this->user) {
            return $this->user->name;
        }

        if (filled($this->assigned_location) && filled($this->assigned_department)) {
            return "{$this->assigned_department} — {$this->assigned_location}";
        }

        return $this->assigned_location ?: ($this->assigned_department ?: ($this->employee_id ?: null));
    }

    public function getDisplayDepartmentAttribute(): ?string
    {
        return $this->assigned_department
            ?: $this->user?->department
            ?: $this->asset?->department;
    }

    public function getDisplayLocationAttribute(): ?string
    {
        return $this->assigned_location ?: $this->asset?->area;
    }

    public function getRouteKey()
    {
        return $this->id ?: "asset_" . $this->asset_id;
    }

    public function resolveRouteBinding($value, $field = null)
    {
        if (str_starts_with($value, 'asset_')) {
            $assetId = str_replace('asset_', '', $value);
            $assignment = new self();
            $assignment->asset_id = $assetId;
            $assignment->setRelation('asset', Asset::find($assetId));
            return $assignment;
        }
        return parent::resolveRouteBinding($value, $field);
    }
}
