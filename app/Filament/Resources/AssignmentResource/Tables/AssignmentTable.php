<?php

namespace App\Filament\Resources\AssignmentResource\Tables;

use App\Filament\Resources\Actions\ApproveSaleAction;
use App\Filament\Support\AssignmentActionVisibility;
use App\Filament\Resources\AssignmentResource\Actions\OptionToBuyAction;
use App\Filament\Resources\AssignmentResource\Actions\TransferAction;
use Filament\Tables\Actions\BulkActionGroup;
use Filament\Tables\Actions\DeleteAction;
use Filament\Tables\Actions\DeleteBulkAction;
use Filament\Tables\Actions\BulkAction;
use Filament\Tables\Actions\EditAction;
use Filament\Tables\Actions\ViewAction;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\SelectColumn;
use App\Models\Assignment;
use App\Models\AssignmentStatus;
use Filament\Tables\Actions\ActionGroup;
use App\Models\Handover;
use App\Models\User;
use Carbon\Carbon;
use Filament\Tables\Actions\Action as TableAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\DatePicker;
use Illuminate\Support\Facades\Auth;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class AssignmentTable
{
    public static function make(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function (Builder $query) {
                $activeStatusId = \App\Models\AssignmentStatus::findByEnglishName('Active')?->id;
                $activeCond = $activeStatusId
                    ? "(assignment_status = {$activeStatusId} OR end_date IS NULL)"
                    : "end_date IS NULL";

                // Pick the best assignment per asset using a simpler subquery:
                // Prefer Active/open assignments, then fall back to the latest one.
                $query->rightJoin('assets', 'assignments.asset_id', '=', 'assets.id')
                    ->where(function ($q) use ($activeCond) {
                    $q->whereIn('assignments.id', function ($subQuery) use ($activeCond) {
                        // First try: pick MAX(id) among active/open assignments
                        // If none exist for an asset, the COALESCE picks MAX(id) overall
                        $subQuery->selectRaw("
                                COALESCE(
                                    MAX(CASE WHEN {$activeCond} AND employee_id IS NOT NULL AND employee_id != '' THEN id END),
                                    MAX(id)
                                )
                            ")
                            ->from('assignments')
                            ->groupBy('asset_id');
                    })->orWhereNull('assignments.id');
                })
                    ->where('assets.asset_type', 'hardware')
                    ->join('hardware', 'assets.id', '=', 'hardware.asset_id')
                    ->leftJoin('hardware_types', 'hardware.hardware_type', '=', 'hardware_types.id')
                    ->leftJoin('lifecycles', 'lifecycles.asset_id', '=', 'assets.id')
                    ->leftJoin('software as _sw', '_sw.asset_id', '=', 'assets.id')
                    ->leftJoin('license_types as _lt', '_lt.id', '=', '_sw.license_type')
                    ->select('assignments.*', 'assets.id as asset_id', 'assets.id as asset_primary_id')
                    ->addSelect([
                        'hardware.ram as hw_ram',
                        'hardware.storage_capacity as hw_storage_capacity',
                        'hardware.storage_type as hw_storage_type',
                        'hardware.os as hw_os',
                        'hardware.specifications as hw_specifications',
                        'hardware.bitlocker_status as hw_bitlocker_status',
                        'hardware.bitlocker_reason as hw_bitlocker_reason',
                    ])
                    ->addSelect(\App\Models\Lifecycle::getStatusSqlExpression('lifecycles', 'assets'));

                // Explicitly eager load all relationships
                $query->with([
                    'user',
                    'status',
                    'asset.model.brand',
                    'asset.hardware.hardwareType',
                    'asset.hardware.installedSoftwareRecords',
                    'asset.assetStatus.color',
                    'asset.lifecycle'
                ]);
            })
            ->columns(static::getColumns())
            ->filters(static::getFilters())
            ->actions(static::getActions())
            ->bulkActions(static::getBulkActions())
            ->defaultSort('assignments.id', 'desc')
            ->defaultPaginationPageOption(10)
            ->paginated([10, 25, 50])
            ->deselectAllRecordsWhenFiltered(false)
            ->recordUrl(null);
    }

    protected static function getColumns(): array
    {
        return [
            TextColumn::make('index')
                ->label(__('No'))
                ->rowIndex(), // 🔥 auto 1,2,3...
            // TextColumn::make('asset.id')
            //     ->label('Asset ID')
            //     ->sortable()
            //     ->searchable()
            //     ->url(fn(Assignment $record): string => route('filament.admin.resources.assets.view', ['record' => $record->asset_id])),
            TextColumn::make('asset.Asset_Code')
                ->label(__('Asset Code'))
                ->default(__('N/A'))
                ->formatStateUsing(function ($state, $record) {
                    $displayState = $state ?: __('N/A');
                    $isCode = $record->asset?->hardware?->IS_Code;
                    if ($isCode) {
                        return new \Illuminate\Support\HtmlString("
                            <div class='leading-tight'>
                                <span class='text-sm font-medium'>{$displayState}</span><br>
                                <span class='text-xs text-gray-500'>{$isCode}</span>
                            </div>
                        ");
                    }
                    return $displayState;
                })
                ->sortable()
                ->searchable(query: function ($query, string $search) {
                    return $query->where(function ($q) use ($search) {
                        $q->where('assets.Asset_Code', 'like', "%{$search}%")
                            ->orWhere('hardware.IS_Code', 'like', "%{$search}%");
                    });
                })
                ->url(function (Assignment $record): ?string {
                    return auth()->user()->can('view_assignment')
                        ? \App\Filament\Resources\AssignmentResource::getUrl('view', [
                            'record' => $record->id ?: "asset_" . $record->asset_id
                        ])
                        : null;
                }),
            TextColumn::make('asset.assetStatus.asset_status')
                ->label(__('Status'))
                ->badge()
                ->color(fn($record) => match ($record->asset?->assetStatus?->asset_status) {
                    'Active' => 'success',
                    'Pending' => 'warning',
                    'Lost', 'Stolen' => 'danger',
                    'Disposing' => 'gray',
                    default => 'info',
                })
                ->sortable()
                ->searchable(query: function (Builder $query, string $search) {
                    return $query->whereHas('asset.assetStatus', function ($q) use ($search) {
                        $q->where('asset_status', 'like', "%{$search}%");
                    });
                }),
            TextColumn::make('asset.hardware.hardwareType.hardware_type')
                ->label(__('Hardware Type'))
                ->searchable(query: function ($query, string $search) {
                    return $query->where('hardware_types.hardware_type', 'like', "%{$search}%");
                })
                ->sortable()
                ->placeholder(__('N/A')),
            TextColumn::make('specifications')
                ->label(__('Specifications'))
                ->getStateUsing(fn($record) => $record->hw_specifications ?? $record->asset?->hardware?->specifications)
                ->limit(40)
                ->tooltip(fn($record) => $record->hw_specifications ?? $record->asset?->hardware?->specifications)
                ->placeholder(__('N/A'))
                ->toggleable(isToggledHiddenByDefault: false)
                ->searchable(query: fn($query, string $search) => $query->where('hardware.specifications', 'like', "%{$search}%")),
            TextColumn::make('ram')
                ->label(__('RAM'))
                ->getStateUsing(function ($record) {
                    $ram = $record->hw_ram ?? $record->asset?->hardware?->ram;
                    if (!$ram)
                        return null;
                    $ram = trim($ram);
                    return is_numeric($ram) ? "{$ram}GB" : $ram;
                })
                ->placeholder(__('N/A'))
                ->toggleable(isToggledHiddenByDefault: false)
                ->searchable(query: fn($query, string $search) => $query->where('hardware.ram', 'like', "%{$search}%")),
            TextColumn::make('storage')
                ->label(__('Storage'))
                ->getStateUsing(function ($record) {
                    $ssd = $record->hw_storage_type ?? ($record->asset ?? null)?->hardware?->storage_type;
                    $hdd = $record->hw_storage_capacity ?? ($record->asset ?? null)?->hardware?->storage_capacity;

                    $formatUnit = function ($val) {
                        if ($val === null || $val === '')
                            return null;
                        $val = trim($val);
                        if (is_numeric($val)) {
                            $num = (float) $val;
                            if ($num >= 1000) {
                                $tb = round($num / 1000, 2);
                                $tbStr = (string) (intval($tb) == $tb ? intval($tb) : $tb);
                                return "{$tbStr}TB";
                            }
                            if ($num < 32) {
                                $numStr = (string) (intval($num) == $num ? intval($num) : $num);
                                return "{$numStr}TB";
                            }
                            $numStr = (string) (intval($num) == $num ? intval($num) : $num);
                            return "{$numStr}GB";
                        }
                        return $val;
                    };

                    $parts = [];
                    if ($ssd) {
                        $parts[] = "SSD: " . $formatUnit($ssd);
                    }
                    if ($hdd) {
                        $parts[] = "HDD: " . $formatUnit($hdd);
                    }

                    return !empty($parts) ? implode(' | ', $parts) : null;
                })
                ->badge()
                ->color('gray')
                ->listWithLineBreaks()
                ->placeholder(__('N/A'))
                ->toggleable(isToggledHiddenByDefault: false)
                ->searchable(query: fn($query, string $search) => $query->where(function ($q) use ($search) {
                    $q->where('hardware.storage_capacity', 'like', "%{$search}%")
                        ->orWhere('hardware.storage_type', 'like', "%{$search}%");
                })),
            TextColumn::make('os')
                ->label(__('OS'))
                ->getStateUsing(fn($record) => $record->hw_os ?? $record->asset?->hardware?->os)
                ->placeholder(__('N/A'))
                ->toggleable(isToggledHiddenByDefault: false)
                ->searchable(query: fn($query, string $search) => $query->where('hardware.os', 'like', "%{$search}%")),
            TextColumn::make('installed_software')
                ->label(__('Antivirus'))
                ->getStateUsing(function ($record) {
                    $softwareList = $record->asset?->hardware?->installedSoftwareRecords;
                    if (!$softwareList || $softwareList->isEmpty()) {
                        return null;
                    }

                    return $softwareList->map(function ($sw) {
                        $name = $sw->software_name;
                        if (!$name)
                            return null;
                        if ($sw->version) {
                            $name .= " (" . $sw->version . ")";
                        }
                        return $name;
                    })->filter()->values()->toArray();
                })
                ->badge()
                ->separator(',')
                ->placeholder(__('N/A'))
                ->toggleable(isToggledHiddenByDefault: false)
                ->searchable(query: function (Builder $query, string $search) {
                    return $query->whereHas('asset.hardware.installedSoftwareRecords', function ($q) use ($search) {
                        $q->where('software_name', 'like', "%{$search}%")
                            ->orWhere('version', 'like', "%{$search}%");
                    });
                }),
            TextColumn::make('bitlocker_status')
                ->label(__('BitLocker Status1'))
                ->getStateUsing(function ($record) {
                    $hardware = $record->asset?->hardware;
                    if (!$hardware) {
                        return __('N/A');
                    }
                    $resolved = $hardware->resolveEffectiveBitlockerDisplay($record->asset?->asset_status);
                    return $resolved['label'];
                })
                ->badge()
                ->color(function ($record) {
                    $hardware = $record->asset?->hardware;
                    if (!$hardware) {
                        return 'secondary';
                    }
                    $resolved = $hardware->resolveEffectiveBitlockerDisplay($record->asset?->asset_status);
                    return $resolved['color'];
                })
                ->tooltip(function ($record) {
                    $hardware = $record->asset?->hardware;
                    if (!$hardware) {
                        return null;
                    }
                    $resolved = $hardware->resolveEffectiveBitlockerDisplay($record->asset?->asset_status);
                    if ($resolved['status'] === 'enabled') {
                        return $resolved['drives_summary'] ? __('Drive') . ': ' . $resolved['drives_summary'] : null;
                    }
                    return $resolved['reason'] ? __('Reason') . ': ' . $resolved['reason'] : null;
                })
                ->description(function ($record) {
                    $hardware = $record->asset?->hardware;
                    if (!$hardware) {
                        return null;
                    }
                    $resolved = $hardware->resolveEffectiveBitlockerDisplay($record->asset?->asset_status);
                    if ($resolved['status'] === 'enabled') {
                        if (!$resolved['drives_summary']) {
                            return null;
                        }
                        $safeSummary = e($resolved['drives_summary']);
                        return new \Illuminate\Support\HtmlString(
                            "<span class='text-xs font-medium text-emerald-600 dark:text-emerald-400 leading-tight block mt-0.5'>{$safeSummary}</span>"
                        );
                    }
                    if (empty($resolved['reason'])) {
                        return null;
                    }
                    $limited = e(\Illuminate\Support\Str::limit($resolved['reason'], 32));
                    return new \Illuminate\Support\HtmlString(
                        "<span class='text-xs italic text-amber-600 dark:text-amber-400 leading-tight block mt-0.5'>{$limited}</span>"
                    );
                })
                ->sortable(query: fn($query, string $direction) => $query->orderBy('hardware.bitlocker_status', $direction))
                ->toggleable(isToggledHiddenByDefault: false),
            TextColumn::make('bitlocker_recovery_key')
                ->label(__('BitLocker Key'))
                ->getStateUsing(function ($record) {
                    $hardware = $record->asset?->hardware;
                    if (!$hardware) {
                        return null;
                    }
                    $canView = \App\Models\Hardware::canUserViewBitlockerKey();
                    return $hardware->formatBitlockerKeysForDisplay($canView);
                })
                ->copyable(function ($state, $record) {
                    return !empty($state) && $record->asset?->hardware && \App\Models\Hardware::canUserViewBitlockerKey();
                })
                ->extraAttributes(['class' => 'whitespace-pre-line font-mono text-xs'])
                ->placeholder(__('N/A'))
                ->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('user.name')
                ->label(__('Employee'))
                ->formatStateUsing(function ($state, $record) {
                    if (!$record->user)
                        return __('N/A');
                    $manv = $record->user->manv ? "<span class='text-xs text-gray-400'>({$record->user->manv})</span>" : "";
                    $dept = $record->user->department ? "<br><span class='text-xs text-gray-500'>{$record->user->department}</span>" : "";

                    return new \Illuminate\Support\HtmlString("
            <div class='leading-tight'>
                <span class='text-sm font-medium'>{$state}</span> {$manv}
                {$dept}
            </div>
        ");
                })
                ->searchable(query: function ($query, string $search) {
                    return $query->whereHas('user', fn($q) => $q->searchByTerm($search));
                })
                ->sortable(query: function (Builder $query, string $direction) {
                    return $query->orderBy(
                        \App\Models\User::select('department')
                            ->whereColumn('users.id', 'assignments.employee_id')
                            ->limit(1),
                        $direction
                    );
                }),
            TextColumn::make('lifecycle_status')
                ->label(__('Lifecycle Status'))
                ->tooltip(__('Lifecycle Status is determined by the asset type and lifecycle dates'))
                ->getStateUsing(fn($record): string => $record->lifecycle_status_sql ?? ($record->asset?->lifecycle?->getLifecycleStatus() ?? 'Unknown'))
                ->badge()
                ->color(fn(string $state): string => match ($state) {
                    'Active' => 'success',
                    'Nearing Retirement' => 'warning',
                    'End of Life (EOL)' => 'danger',
                    'Renewal Due' => 'warning',
                    'Expired' => 'danger',
                    default => 'gray',
                })
                ->formatStateUsing(fn(string $state): string => __($state))
                ->searchable(query: function (Builder $query, string $search): Builder {
                    $statuses = collect(\App\Models\Lifecycle::getLifecycleStatusOptions())
                        ->keys()
                        ->filter(fn(string $status) => Str::contains(Str::lower($status), Str::lower(trim($search))))
                        ->values();

                    if ($statuses->isEmpty()) {
                        return $query->whereRaw('1 = 0');
                    }

                    return $query->where(function (Builder $statusQuery) use ($statuses) {
                        foreach ($statuses as $status) {
                            $statusQuery->orWhereHas('asset.lifecycle', fn(Builder $lifecycleQuery) => $lifecycleQuery->withLifecycleStatus($status));
                        }
                    });
                })
                ->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('asset.lifecycle.usage_years')
                ->label(__('Usage Age'))
                ->formatStateUsing(function ($state, $record) {
                    $acquisitionDate = $record->asset?->lifecycle?->acquisition_date;
                    if (!$acquisitionDate)
                        return __('N/A');

                    $exactMonths = \Carbon\Carbon::parse($acquisitionDate)->diffInMonths(now(), true);
                    $months = round($exactMonths);

                    if ($months < 1) {
                        return '< 1 ' . __('month');
                    } elseif ($months < 12) {
                        return $months . ' ' . __('months');
                    }

                    $years = round($exactMonths / 12, 1);
                    return $years . ' ' . __('years');
                })
                ->sortable(query: function (Builder $query, string $direction) {
                    return $query->orderBy(
                        \App\Models\Lifecycle::select('acquisition_date')
                            ->whereColumn('lifecycles.asset_id', 'assets.id')
                            ->limit(1),
                        $direction === 'asc' ? 'desc' : 'asc'
                    );
                })
                ->color(fn($record): ?string => match (true) {
                    !$record->asset?->lifecycle?->lifecycle_duration => null,
                    $record->asset?->lifecycle?->usage_years >= $record->asset->lifecycle->lifecycle_duration => 'danger',
                    $record->asset?->lifecycle?->usage_years >= ($record->asset->lifecycle->lifecycle_duration - 3) => 'warning',
                    default => 'success',
                })
                ->searchable(query: function (Builder $query, string $search): Builder {
                    $term = trim(Str::lower($search));
                    preg_match('/\d+/', $term, $matches);
                    $number = isset($matches[0]) ? (int) $matches[0] : null;

                    return $query->whereHas('asset.lifecycle', function (Builder $lifecycleQuery) use ($term, $number, $search) {
                        if ($number !== null) {
                            if (Str::contains($term, ['year', 'years'])) {
                                return $lifecycleQuery->whereRaw('TIMESTAMPDIFF(YEAR, acquisition_date, NOW()) = ?', [$number]);
                            }

                            if (Str::contains($term, ['month', 'months'])) {
                                return $lifecycleQuery
                                    ->whereRaw('TIMESTAMPDIFF(MONTH, acquisition_date, NOW()) = ?', [$number])
                                    ->whereRaw('TIMESTAMPDIFF(YEAR, acquisition_date, NOW()) = 0');
                            }
                        }

                        return $lifecycleQuery->whereRaw("DATE_FORMAT(acquisition_date, '%Y-%m-%d') LIKE ?", ["%{$search}%"]);
                    });
                })
                ->badge()
                ->placeholder(__('N/A'))
                ->toggleable(isToggledHiddenByDefault: false),
            TextColumn::make('start_date')
                ->label(__('Receive Date'))
                ->date(__('date_format'))
                ->placeholder(__('N/A'))
                ->toggleable(isToggledHiddenByDefault: true)
                ->sortable(query: function (Builder $query, string $direction) {
                    return $query->orderBy('assignments.start_date', $direction);
                }),
            TextColumn::make('end_date')
                ->label(__('Return Date'))
                ->date('d/m/Y')
                ->placeholder(__('N/A'))
                ->sortable(query: function (Builder $query, string $direction) {
                    return $query->orderBy('assignments.end_date', $direction);
                })
                ->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('asset.remarks')
                ->label(__('Remarks'))
                ->state(fn($record) => $record->asset?->remarks)
                ->limit(70)
                ->wrap()
                ->tooltip(fn($record) => $record->asset?->remarks)
                ->sortable(query: function (Builder $query, string $direction) {
                    return $query->orderBy('assets.remarks', $direction);
                })
                ->searchable(query: function (Builder $query, string $search) {
                    return $query->where('assets.remarks', 'like', "%{$search}%");
                })
                ->toggleable(isToggledHiddenByDefault: true)
                ->placeholder(__('N/A')),
        ];
    }

    protected static function getFilters(): array
    {
        return [
            SelectFilter::make('hardware_type')
                ->label(__('Filter by Hardware Type'))
                ->indicator(__('Hardware Type'))
                ->searchable()
                ->preload()
                ->options(fn() => \Illuminate\Support\Facades\Cache::remember(
                    'filter_hardware_type_options',
                    3600,
                    fn() => \App\Models\HardwareType::whereHas('hardware.asset.assignments')
                        ->orderBy('hardware_type')
                        ->pluck('hardware_type', 'id')
                        ->toArray()
                ))
                ->query(function (Builder $query, array $data): Builder {
                    if (empty($data['value'])) {
                        return $query;
                    }

                    return $query->where('hardware.hardware_type', $data['value']);
                }),
            SelectFilter::make('department')
                ->label(__('Filter by Department'))
                ->indicator(__('Department'))
                ->searchable()
                ->preload()
                ->options(fn() => \Illuminate\Support\Facades\Cache::remember(
                    'filter_department_options',
                    3600,
                    fn() => \App\Models\User::whereHas('assignments')
                        ->whereNotNull('department')
                        ->where('department', '!=', '')
                        ->distinct()
                        ->orderBy('department')
                        ->pluck('department', 'department')
                        ->toArray()
                ))
                ->query(function (Builder $query, array $data): Builder {
                    if (empty($data['value'])) {
                        return $query;
                    }

                    return $query->whereHas('user', fn(Builder $userQuery) => $userQuery->where('department', $data['value']));
                }),
            SelectFilter::make('lifecycle_status')
                ->label(__('Filter by Lifecycle Status'))
                ->indicator(__('Lifecycle Status'))
                ->options(\App\Models\Lifecycle::getLifecycleStatusOptions())
                ->query(function (Builder $query, array $data): Builder {
                    if (empty($data['value'])) {
                        return $query;
                    }

                    return $query->whereHas(
                        'asset.lifecycle',
                        fn(Builder $lifecycleQuery) => $lifecycleQuery->withLifecycleStatus($data['value'])
                    );
                }),
            SelectFilter::make('installed_software')
                ->label(__('Filter by Antivirus'))
                ->indicator(__('Antivirus'))
                ->searchable()
                ->preload()
                ->options(fn() => \Illuminate\Support\Facades\Cache::remember(
                    'filter_installed_software_options',
                    300,
                    function () {
                        return \App\Models\HardwareSoftware::query()
                            ->whereNotNull('software_name')
                            ->where('software_name', '!=', '')
                            ->distinct()
                            ->orderBy('software_name')
                            ->pluck('software_name', 'software_name')
                            ->toArray();
                    }
                ))
                ->query(function (Builder $query, array $data): Builder {
                    if (empty($data['value'])) {
                        return $query;
                    }

                    return $query->whereHas('asset.hardware.installedSoftwareRecords', function (Builder $swQuery) use ($data) {
                        $swQuery->where('software_name', $data['value']);
                    });
                }),
            SelectFilter::make('bitlocker_status')
                ->label(__('Filter by BitLocker Status'))
                ->indicator(__('BitLocker'))
                ->options([
                    'enabled' => __('Enabled'),
                    'disabled' => __('Disabled'),
                    'not_applicable' => __('Not Required / With Reason'),
                    'not_set' => __('Not Configured'),
                    'not_enabled' => __('Not Enabled (Required Computers)'),
                ])
                ->query(function (Builder $query, array $data): Builder {
                    $value = $data['value'] ?? null;
                    if (empty($value)) {
                        return $query;
                    }

                    $computerIds = \App\Models\Hardware::getComputerHardwareTypeGroups()['computers'];
                    $excludedStatusIds = array_keys(\App\Models\AssetStatus::getBitlockerExcludedStatusMap());

                    if ($value === 'not_applicable') {
                        return $query
                            ->whereIn('hardware.hardware_type', $computerIds)
                            ->where(function (Builder $q) {
                                $q->whereNull('hardware.bitlocker_status')
                                    ->orWhere('hardware.bitlocker_status', '!=', 'enabled');
                            })
                            ->where(function (Builder $q) use ($excludedStatusIds) {
                                $q->where('hardware.bitlocker_status', 'not_applicable')
                                    ->orWhere(function (Builder $r) {
                                        $r->whereNotNull('hardware.bitlocker_reason')
                                            ->where('hardware.bitlocker_reason', '!=', '');
                                    });
                                if (!empty($excludedStatusIds)) {
                                    $q->orWhereIn('assets.asset_status', $excludedStatusIds);
                                }
                            });
                    }

                    if ($value === 'not_set') {
                        return $query->whereNull('hardware.bitlocker_status');
                    }

                    if ($value === 'not_enabled') {
                        $requiredStatusIds = \App\Models\AssetStatus::getBitlockerRequiredStatusIds();
                        return $query
                            ->whereIn('hardware.hardware_type', $computerIds)
                            ->when(!empty($requiredStatusIds), fn (Builder $q) => $q->whereIn('assets.asset_status', $requiredStatusIds))
                            ->where(function (Builder $q) {
                                $q->whereNull('hardware.bitlocker_status')
                                    ->orWhere('hardware.bitlocker_status', '!=', 'enabled');
                            });
                    }

                    return $query->where('hardware.bitlocker_status', $value);
                }),
        ];
    }

    protected static function getBulkActions(): array
    {
        return [
            BulkActionGroup::make([
                BulkAction::make('print_qr_labels')
                    ->label(__('Print QR Labels'))
                    ->icon('heroicon-o-qr-code')
                    ->color('info')
                    ->action(function (\Illuminate\Support\Collection $records) {
                        $ids = $records->pluck('asset_id')->filter()->unique()->values()->all();
                        if (empty($ids)) {
                            Notification::make()
                                ->warning()
                                ->title(__('No assets selected'))
                                ->send();
                            return;
                        }

                        return redirect()->to(route('assets.print-qr-labels', ['ids' => implode(',', $ids)]));
                    }),
                BulkAction::make('export_selected')
                    ->label(__('Export Selected Assignments'))
                    ->icon('heroicon-o-document-arrow-down')
                    ->color('success')
                    ->action(function (\Illuminate\Support\Collection $records) {
                        return \Maatwebsite\Excel\Facades\Excel::download(
                            new \App\Exports\AssignmentReportExport($records),
                            'selected_assignments_' . date('Y-m-d_H-i-s') . '.xlsx'
                        );
                    }),
                BulkAction::make('create_maintenance_plan')
                    ->label(__('Schedule Maintenance Plan'))
                    ->icon('heroicon-o-wrench-screwdriver')
                    ->color('warning')
                    ->form([
                        DatePicker::make('scheduled_date')
                            ->label(__('Scheduled Maintenance Date'))
                            ->default(now()->addDays(7))
                            ->required(),

                        Select::make('priority')
                            ->label(__('Priority Level'))
                            ->options([
                                'Low' => __('Low'),
                                'Medium' => __('Medium'),
                                'High' => __('High'),
                                'Critical' => __('Critical'),
                            ])
                            ->default('Medium')
                            ->required(),

                        Textarea::make('issue_description')
                            ->label(__('Maintenance Description / Plan'))
                            ->default(__('Routine hardware maintenance, cleaning, and inspection.'))
                            ->rows(3)
                            ->required(),

                        \Filament\Forms\Components\Toggle::make('send_notification')
                            ->label(__('Send Email Notification to Current Assigned Users'))
                            ->default(true)
                            ->helperText(__('If enabled, an email notification will be queued and sent to each user currently assigned to the selected assets.')),
                    ])
                    ->action(function (\Illuminate\Support\Collection $records, array $data) {
                        $createdCount = 0;

                        foreach ($records as $assignment) {
                            $asset = $assignment->asset;
                            $user = $assignment->user;

                            if (!$asset) {
                                continue;
                            }

                            $ticket = \App\Models\SupportTicket::create([
                                'type' => 'maintenance',
                                'user_id' => $user?->id ?? auth()->id(),
                                'asset_id' => $asset->id,
                                'scheduled_date' => $data['scheduled_date'],
                                'issue_description' => $data['issue_description'],
                                'priority' => $data['priority'],
                                'status' => 'Open',
                                'mail_sent' => false,
                            ]);

                            if (!empty($data['send_notification']) && $user && $user->email) {
                                try {
                                    $user->notify(new \App\Notifications\FlexibleNotification([
                                        'via' => ['mail'],
                                        'title' => __('Maintenance Plan Scheduled'),
                                        'message' => __('Your assigned device (:code - :name) is scheduled for maintenance on :date.', [
                                            'code' => $asset->Asset_Code ?? 'N/A',
                                            'name' => $asset->asset ?? 'Device',
                                            'date' => \Carbon\Carbon::parse($data['scheduled_date'])->format('d/m/Y'),
                                        ]),
                                        'actionLabel' => __('View Tickets'),
                                        'actionUrl' => url('/user/support-tickets'),
                                        'type' => 'info',
                                    ]));
                                    $ticket->update(['mail_sent' => true]);
                                } catch (\Throwable $e) {
                                    Log::error("Failed sending maintenance email to user {$user->id}: " . $e->getMessage());
                                }
                            }

                            $createdCount++;
                        }

                        Notification::make()
                            ->title(__('Maintenance Plan Created'))
                            ->body(__('Successfully created maintenance tickets for :count selected assets.', ['count' => $createdCount]))
                            ->success()
                            ->send();
                    }),

                BulkAction::make('view_selected')
                    ->label(__('View Selected List'))
                    ->icon('heroicon-o-queue-list')
                    ->color('info')
                    ->modalWidth('4xl')
                    ->modalHeading(__('Selected Assets List'))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel(__('Close'))
                    ->form(function (\Illuminate\Database\Eloquent\Collection $records) {
                        $rows = '';
                        foreach ($records as $index => $record) {
                            $assetCode = e($record->asset?->Asset_Code ?? __('N/A'));
                            $isCode = e($record->asset?->hardware?->IS_Code ?? '');
                            $hardwareType = e($record->asset?->hardware?->hardwareType?->hardware_type ?? __('N/A'));
                            $specs = e(\Illuminate\Support\Str::limit($record->asset?->hardware?->specifications ?? __('N/A'), 50));

                            $employeeName = $record->user
                                ? e($record->user->name) . ($record->user->manv ? " (" . e($record->user->manv) . ")" : "")
                                : "<span class='text-gray-400'>" . e(__('Unassigned / In Stock')) . "</span>";

                            $status = e($record->asset?->assetStatus?->asset_status ?? __('N/A'));
                            $stt = $index + 1;

                            $rows .= "
                                <tr class='border-b border-gray-200 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800/50'>
                                    <td class='px-3 py-2 text-center text-sm font-medium text-gray-500 dark:text-gray-400'>{$stt}</td>
                                    <td class='px-3 py-2 text-sm font-semibold text-primary-600 dark:text-primary-400'>
                                        {$assetCode}
                                        " . ($isCode ? "<div class='text-xs text-gray-400 font-normal'>{$isCode}</div>" : "") . "
                                    </td>
                                    <td class='px-3 py-2 text-sm text-gray-700 dark:text-gray-300'>{$hardwareType}</td>
                                    <td class='px-3 py-2 text-sm text-gray-600 dark:text-gray-400' title='{$specs}'>{$specs}</td>
                                    <td class='px-3 py-2 text-sm text-gray-700 dark:text-gray-300'>{$employeeName}</td>
                                    <td class='px-3 py-2 text-sm text-gray-700 dark:text-gray-300'>{$status}</td>
                                </tr>
                            ";
                        }

                        $tableHtml = "
                            <div class='overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-700 max-h-[60vh]'>
                                <table class='w-full text-left border-collapse'>
                                    <thead class='bg-gray-100 dark:bg-gray-800 text-xs font-semibold text-gray-600 dark:text-gray-300 uppercase tracking-wider sticky top-0'>
                                        <tr>
                                            <th class='px-3 py-2.5 text-center'>#</th>
                                            <th class='px-3 py-2.5'>" . e(__('Asset Code')) . "</th>
                                            <th class='px-3 py-2.5'>" . e(__('Hardware Type')) . "</th>
                                            <th class='px-3 py-2.5'>" . e(__('Specifications')) . "</th>
                                            <th class='px-3 py-2.5'>" . e(__('Employee')) . "</th>
                                            <th class='px-3 py-2.5'>" . e(__('Status')) . "</th>
                                        </tr>
                                    </thead>
                                    <tbody class='divide-y divide-gray-200 dark:divide-gray-700 bg-white dark:bg-gray-900'>
                                        {$rows}
                                    </tbody>
                                </table>
                            </div>
                            <div class='mt-2 text-right text-xs text-gray-500 dark:text-gray-400 font-medium'>
                                " . e(__('Total selected')) . ": " . count($records) . "
                            </div>
                        ";

                        return [
                            \Filament\Forms\Components\Placeholder::make('selected_records_view')
                                ->label('')
                                ->content(new \Illuminate\Support\HtmlString($tableHtml)),
                        ];
                    })
                    ->action(fn() => null),
                BulkAction::make('export_disposal')
                    ->label(__('Export Disposal Report'))
                    ->icon('heroicon-o-document-text')
                    ->color('warning')
                    ->deselectRecordsAfterCompletion()
                    ->action(function (\Illuminate\Database\Eloquent\Collection $records) {
                        $disposingStatus = \App\Models\AssetStatus::query()
                            ->where('asset_status', 'Disposing')
                            ->first();

                        $assets = $records
                            ->map(fn(Assignment $record) => $record->asset)
                            ->filter()
                            ->unique('id')
                            ->filter(fn($asset) => $disposingStatus && (int) $asset->asset_status === (int) $disposingStatus->id)
                            ->values();

                        if ($assets->isEmpty()) {
                            Notification::make()
                                ->title(__('No disposing assets selected'))
                                ->body(__('Please select hardware assets with Disposing status.'))
                                ->warning()
                                ->send();

                            return;
                        }

                        $assets->loadMissing(['hardware', 'purchases.vendor', 'lifecycle', 'model.brand']);

                        $service = new \App\Services\AssetDisposalExportService();
                        $result = $service->export($assets);

                        if (!$result) {
                            Notification::make()
                                ->title(__('Unable to export disposal report'))
                                ->body(__('The template file is missing. Please contact the administrator.'))
                                ->danger()
                                ->send();

                            return;
                        }

                        return response()->download($result)->deleteFileAfterSend(true);
                    }),
                DeleteBulkAction::make()
                    ->action(function (\Illuminate\Database\Eloquent\Collection $records) {
                        // Lấy toàn bộ Asset liên quan trong 1 query duy nhất (thay vì
                        // Asset::find() lặp lại cho từng record), nhưng vẫn gọi delete()
                        // trên từng model để AssetObserver / event "deleting" chạy đúng như cũ.
                        $assets = \App\Models\Asset::whereIn('id', $records->pluck('asset_id')->filter())->get();

                        foreach ($assets as $asset) {
                            $asset->delete();
                        }

                        Notification::make()
                            ->title(__('Hardware Records Deleted'))
                            ->success()
                            ->send();
                    }),
                BulkAction::make('bulk_outbound')
                    ->label(__('Bulk Outbound (Dispatch)'))
                    ->icon('heroicon-o-arrow-up-tray')
                    ->color('success')
                    ->deselectRecordsAfterCompletion()
                    ->requiresConfirmation()
                    ->form([
                        Select::make('employee_id')
                            ->label(__('Assign To Employee'))
                            ->searchable()
                            ->getSearchResultsUsing(fn(string $search): array => static::searchEmployees($search))
                            ->getOptionLabelUsing(fn($value): ?string => static::getEmployeeOptionLabel($value))
                            ->required(),
                        DatePicker::make('start_date')
                            ->label(__('Assignment Start Date'))
                            ->default(now())
                            ->required()
                            ->native(false)
                            ->displayFormat(__('date_format')),
                        Textarea::make('reason')
                            ->label(__('Reason / Condition Notes'))
                            ->placeholder(__('e.g., New hire, Replacement, etc.'))
                            ->required()
                            ->columnSpanFull(),
                    ])
                    ->action(function (\Illuminate\Database\Eloquent\Collection $records, array $data) {
                        DB::beginTransaction();
                        try {
                            $targetUser = User::where('manv', $data['employee_id'])->first();
                            if (!$targetUser) {
                                throw new \Exception('Target employee not found.');
                            }

                            $toUserName = $targetUser->name;
                            $reason = $data['reason'] ?? __('No reason provided');
                            $activeStatus = AssignmentStatus::findByEnglishName('Active');

                            $newAssignmentIds = [];

                            foreach ($records as $record) {
                                // 1. If there's an existing assignment that is a "dummy" warehouse assignment, end it
                                if ($record->id !== null && empty($record->employee_id)) {
                                    $record->update([
                                        'end_date' => now(),
                                    ]);
                                }

                                // 2. Create the NEW active assignment for the employee
                                $newAssignment = Assignment::create([
                                    'asset_id' => $record->asset_id,
                                    'employee_id' => $data['employee_id'],
                                    'assignment_status' => $activeStatus->id,
                                    'start_date' => Carbon::parse($data['start_date'])->format('Y-m-d'),
                                    'remarks' => $reason,
                                ]);

                                // Sync Asset Status
                                \App\Helpers\StatusSynchronizationHelper::syncAssetStatusFromAssignment($newAssignment);

                                $newAssignmentIds[] = $newAssignment->id;
                            }

                            if (!empty($newAssignmentIds)) {
                                // 3. Create ONE Handover (Outbound) for all these new assignments
                                $handoverService = app(\App\Services\HandoverService::class);
                                $handoverService->createHandover(
                                    $targetUser->id, // Recipient is Employee
                                    'Outbound',
                                    "Bàn giao từ kho IT cho {$toUserName}. Lý do: {$reason}",
                                    $newAssignmentIds,
                                    null,
                                    auth()->id() // Transferor = The Admin
                                );
                            }

                            DB::commit();

                            Notification::make()
                                ->title(__('Assets Dispatched Successfully'))
                                ->success()
                                ->send();

                        } catch (\Exception $e) {
                            DB::rollBack();
                            Log::error('Bulk Outbound Action Error: ' . $e->getMessage());
                            Notification::make()
                                ->title(__('Error processing Bulk Outbound'))
                                ->danger()
                                ->send();
                            throw $e;
                        }
                    }),
                BulkAction::make('bulk_inbound')
                    ->label(__('Bulk Inbound (Return)'))
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('danger')
                    ->deselectRecordsAfterCompletion()
                    ->requiresConfirmation()
                    ->form([
                        Textarea::make('reason')
                            ->label(__('Reason / Condition Notes'))
                            ->placeholder(__('e.g., Broken, Employee resigned, etc.'))
                            ->required()
                            ->columnSpanFull(),
                    ])
                    ->action(function (\Illuminate\Database\Eloquent\Collection $records, array $data) {
                        DB::beginTransaction();
                        try {
                            $reason = $data['reason'] ?? __('No reason provided');
                            $inactiveStatus = AssignmentStatus::findByEnglishName('Inactive');

                            // Group records by employee_id so we generate one handover per person
                            $recordsByEmployee = $records->groupBy('employee_id');

                            $handoverService = app(\App\Services\HandoverService::class);

                            foreach ($recordsByEmployee as $employeeId => $employeeRecords) {
                                $fromUser = User::where('manv', $employeeId)->first();
                                $fromUserName = $fromUser ? $fromUser->name : __('Unknown');

                                $oldAssignmentIds = [];

                                foreach ($employeeRecords as $record) {
                                    if ($record->id === null || empty($record->employee_id) || $record->assignment_status === $inactiveStatus->id) {
                                        continue; // skip unassigned or already inactive records
                                    }

                                    // 1. End the current assignment
                                    $record->update([
                                        'assignment_status' => $inactiveStatus->id,
                                        'end_date' => now(),
                                    ]);

                                    $oldAssignmentIds[] = $record->id;

                                    // 2. Create a NEW empty assignment for the Warehouse so it shows as "Không gán cho ai"
                                    $newAssignment = Assignment::create([
                                        'asset_id' => $record->asset_id,
                                        'employee_id' => null,
                                        'assignment_status' => $inactiveStatus->id,
                                        'start_date' => now()->format('Y-m-d'),
                                        'remarks' => __('Returned to IT Warehouse') . ". " . $reason,
                                    ]);

                                    // Sync Asset Status
                                    \App\Helpers\StatusSynchronizationHelper::syncAssetStatusFromAssignment($newAssignment);
                                }

                                if (!empty($oldAssignmentIds)) {
                                    // 3. Create Handover (Inbound) attached to all ended assignments of this user
                                    $handoverService->createHandover(
                                        null, // Recipient is IT (Admin)
                                        'Inbound',
                                        "Thu hồi về kho IT từ {$fromUserName}. Lý do: {$reason}",
                                        $oldAssignmentIds,
                                        null,
                                        $fromUser ? $fromUser->id : null // transferor_id = Employee
                                    );
                                }
                            }

                            DB::commit();

                            Notification::make()
                                ->title(__('Assets Recalled Successfully'))
                                ->success()
                                ->send();

                        } catch (\Exception $e) {
                            DB::rollBack();
                            Log::error('Bulk Inbound Action Error: ' . $e->getMessage());
                            Notification::make()
                                ->title(__('Error processing Bulk Inbound'))
                                ->danger()
                                ->send();
                            throw $e;
                        }
                    }),
                BulkAction::make('bulk_transfer')
                    ->label(__('Bulk Transfer'))
                    ->icon('heroicon-o-arrows-right-left')
                    ->color('primary')
                    ->deselectRecordsAfterCompletion()
                    ->requiresConfirmation()
                    ->form([
                        Select::make('employee_id')
                            ->label(__('To Employee'))
                            ->placeholder(__('Select from registered employees'))
                            ->searchable()
                            ->getSearchResultsUsing(function (string $search): array {
                                return User::searchByTerm($search)
                                    ->get()
                                    ->mapWithKeys(fn(User $user): array => [
                                        $user->manv => User::toSelectOption($user),
                                    ])
                                    ->toArray();
                            })
                            ->getOptionLabelUsing(function ($value): ?string {
                                if (!$value)
                                    return null;
                                $user = User::query()->where('manv', (string) $value)->first();
                                if (!$user)
                                    return (string) $value;
                                $label = "{$user->manv} - {$user->name}";
                                if ($user->department) {
                                    $label .= " ({$user->department})";
                                }
                                return $label;
                            })
                            ->required(),
                        Select::make('transfer_type')
                            ->label(__('Transfer Order Type'))
                            ->options([
                                'direct' => __('Direct Transfer (A -> B)'),
                                'indirect' => __('Via IT Warehouse (A -> Warehouse -> B)'),
                            ])
                            ->default('direct')
                            ->required(),
                        DatePicker::make('start_date')
                            ->label(__('Start Date'))
                            ->native(false)
                            ->required()
                            ->default(now()),
                        Textarea::make('reason')
                            ->label(__('Reason for Transfer'))
                            ->placeholder(__('e.g., Department change, Equipment upgrade, etc.'))
                            ->required()
                            ->columnSpanFull(),
                    ])
                    ->action(function (\Illuminate\Database\Eloquent\Collection $records, array $data) {
                        DB::beginTransaction();
                        try {
                            $targetUser = User::where('manv', $data['employee_id'])->first();
                            if (!$targetUser) {
                                throw new \Exception('Target employee not found.');
                            }

                            $toUserName = $targetUser->name;
                            $reason = $data['reason'] ?? __('No reason provided');
                            $inactiveStatus = AssignmentStatus::findByEnglishName('Inactive');
                            $activeStatus = AssignmentStatus::findByEnglishName('Active');

                            $handoverService = app(\App\Services\HandoverService::class);

                            // Group records by sender (employee_id) so we create a distinct transfer protocol for each sender to the recipient
                            $recordsBySender = $records->groupBy('employee_id');

                            foreach ($recordsBySender as $senderId => $senderRecords) {
                                $fromUser = User::where('manv', $senderId)->first();
                                $fromUserName = $fromUser ? $fromUser->name : __('Unknown');

                                $newAssignmentIds = [];
                                $oldAssignmentIds = [];

                                foreach ($senderRecords as $record) {
                                    if ($record->id === null || empty($record->employee_id) || $record->assignment_status === $inactiveStatus->id) {
                                        continue; // skip unassigned or already inactive records
                                    }

                                    // 1. End current assignment
                                    $record->update([
                                        'assignment_status' => $inactiveStatus->id,
                                        'end_date' => now(),
                                    ]);
                                    $oldAssignmentIds[] = $record->id;

                                    if ($data['transfer_type'] === 'direct') {
                                        // 2. Create the NEW active assignment for target employee
                                        $newAssignment = Assignment::create([
                                            'asset_id' => $record->asset_id,
                                            'employee_id' => $data['employee_id'],
                                            'assignment_status' => $activeStatus->id,
                                            'start_date' => Carbon::parse($data['start_date'])->format('Y-m-d'),
                                            'remarks' => $reason,
                                        ]);

                                        // Sync Asset Status
                                        \App\Helpers\StatusSynchronizationHelper::syncAssetStatusFromAssignment($newAssignment);
                                        $newAssignmentIds[] = $newAssignment->id;
                                    } else {
                                        // Indirect via Warehouse
                                        // 2a. Create Warehouse assignment
                                        $warehouseAssignment = Assignment::create([
                                            'asset_id' => $record->asset_id,
                                            'employee_id' => null,
                                            'assignment_status' => $inactiveStatus->id,
                                            'start_date' => now()->format('Y-m-d'),
                                            'remarks' => __('Returned to IT Warehouse') . ". " . $reason,
                                        ]);
                                        \App\Helpers\StatusSynchronizationHelper::syncAssetStatusFromAssignment($warehouseAssignment);

                                        // 2b. Create target employee assignment
                                        $newAssignment = Assignment::create([
                                            'asset_id' => $record->asset_id,
                                            'employee_id' => $data['employee_id'],
                                            'assignment_status' => $activeStatus->id,
                                            'start_date' => Carbon::parse($data['start_date'])->format('Y-m-d'),
                                            'remarks' => $reason,
                                        ]);
                                        \App\Helpers\StatusSynchronizationHelper::syncAssetStatusFromAssignment($newAssignment);
                                        $newAssignmentIds[] = $newAssignment->id;
                                    }
                                }

                                // 3. Create handover protocol(s)
                                if ($data['transfer_type'] === 'direct') {
                                    if (!empty($newAssignmentIds)) {
                                        $handoverService->createHandover(
                                            $targetUser->id,
                                            'Transfer',
                                            "Điều chuyển trực tiếp từ {$fromUserName} sang {$toUserName}. Lý do: {$reason}",
                                            $newAssignmentIds,
                                            null,
                                            $fromUser ? $fromUser->id : null
                                        );
                                    }
                                } else {
                                    // Indirect: 1 Inbound + 1 Outbound
                                    if (!empty($oldAssignmentIds)) {
                                        $handoverService->createHandover(
                                            null,
                                            'Inbound',
                                            "Thu hồi về kho IT từ {$fromUserName}. Lý do: {$reason}",
                                            $oldAssignmentIds,
                                            null,
                                            $fromUser ? $fromUser->id : null
                                        );
                                    }
                                    if (!empty($newAssignmentIds)) {
                                        $handoverService->createHandover(
                                            $targetUser->id,
                                            'Outbound',
                                            "Bàn giao từ kho IT cho {$toUserName}. Lý do: {$reason}",
                                            $newAssignmentIds,
                                            null,
                                            auth()->id()
                                        );
                                    }
                                }
                            }

                            DB::commit();

                            Notification::make()
                                ->title(__('Assets Transferred Successfully'))
                                ->success()
                                ->send();

                        } catch (\Exception $e) {
                            DB::rollBack();
                            Log::error('Bulk Transfer Action Error: ' . $e->getMessage());
                            Notification::make()
                                ->title(__('Error processing Bulk Transfer'))
                                ->danger()
                                ->send();
                            throw $e;
                        }
                    }),
            ]),
        ];
    }

    protected static function getActions(): array
    {
        return [
            ActionGroup::make([
                ViewAction::make()
                    ->label(__('View Detailed Hardware'))
                    ->url(fn(Assignment $record) => \App\Filament\Resources\AssignmentResource::getUrl('view', [
                        'record' => $record->id ?: "asset_" . $record->asset_id
                    ])),
                EditAction::make()
                    ->label(__('Edit Assignment'))
                    ->url(fn(Assignment $record) => \App\Filament\Resources\AssignmentResource::getUrl('edit', [
                        'record' => $record->id ?: "asset_" . $record->asset_id
                    ])),
                TableAction::make('print_qr_label')
                    ->label(__('Print QR Label'))
                    ->icon('heroicon-o-qr-code')
                    ->color('info')
                    ->url(fn(Assignment $record) => route('assets.print-qr-labels', ['ids' => $record->asset_id]))
                    ->openUrlInNewTab(),
                DeleteAction::make('delete')
                    ->label(__('Delete'))
                    ->modalHeading(__('Delete Hardware / Assignment'))
                    ->modalDescription(__('Are you sure you want to delete this hardware? This will remove the asset entirely from the system, including any active assignments.'))
                    ->action(function (Assignment $record) {
                        $assetId = $record->asset_id;
                        $asset = \App\Models\Asset::find($assetId);
                        if ($asset) {
                            $asset->delete();
                            Notification::make()
                                ->title(__('Hardware Deleted'))
                                ->success()
                                ->send();
                        }
                    }),
                TableAction::make('update_status')
                    ->label(__('Update Status'))
                    ->icon('heroicon-o-arrow-path')
                    ->color('info')
                    ->hidden(fn($record) => $record->id === null)
                    ->form([
                        Select::make('asset_status')
                            ->label(__('Status'))
                            ->options(fn() => \App\Models\AssetStatus::pluck('asset_status', 'id'))
                            ->required(),
                    ])
                    ->action(function (Assignment $record, array $data) {
                        $asset = \App\Models\Asset::find($record->asset_id);
                        if ($asset) {
                            $asset->update(['asset_status' => $data['asset_status']]);
                            Notification::make()
                                ->title(__('Status Updated'))
                                ->success()
                                ->send();
                        }
                    }),
                TableAction::make('create_handover')
                    ->label(__('Create Handover'))
                    ->icon('heroicon-o-document-plus')
                    ->color('success')
                    ->hidden(fn(Assignment $record) => !AssignmentActionVisibility::canCreateHandover($record))
                    ->form([
                        Select::make('type')
                            ->label(__('Protocol Type'))
                            ->options([
                                'Outbound' => __('Outbound'),
                                'Inbound' => __('Inbound'),
                                'Transfer' => __('Transfer'),
                            ])
                            ->default('Outbound')
                            ->required(),
                        Textarea::make('condition_notes')
                            ->label(__('Condition Notes'))
                            ->required(),
                    ])
                    ->action(function (Assignment $record, array $data) {
                        $service = app(\App\Services\HandoverService::class);
                        $service->createHandover(
                            $record->user ? $record->user->id : null,
                            $data['type'],
                            $data['condition_notes'],
                            [$record->id]
                        );

                        Notification::make()
                            ->title(__('Handover Created'))
                            ->success()
                            ->send();
                    }),
                \App\Filament\Resources\AssignmentResource\Actions\InboundAction::make(),
                \App\Filament\Resources\AssignmentResource\Actions\OutboundAction::make(),
                TransferAction::make(),
                // OptionToBuyAction::make(),
                ApproveSaleAction::makeForAssignment(),
            ])
        ];
    }
    protected static function searchEmployees(string $search): array
    {
        return User::searchByTerm($search)
            ->get()
            ->mapWithKeys(fn(User $user): array => [
                $user->manv => static::formatEmployeeOption($user),
            ])
            ->toArray();
    }

    protected static function getEmployeeOptionLabel($value): ?string
    {
        if (!$value) {
            return null;
        }

        $user = User::query()->where('manv', (string) $value)->first();

        return $user ? static::formatEmployeeOption($user) : (string) $value;
    }

    protected static function formatEmployeeOption(User $user): string
    {
        $label = "{$user->name} - {$user->manv}";

        if ($user->department) {
            $label .= " ({$user->department})";
        }

        return $label;
    }
}