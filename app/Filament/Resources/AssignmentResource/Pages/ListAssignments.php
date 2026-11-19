<?php

namespace App\Filament\Resources\AssignmentResource\Pages;

use App\Filament\Resources\AssignmentResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Filament\Resources\Components\Tab;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

class ListAssignments extends ListRecords
{
    protected static string $resource = AssignmentResource::class;

    public function getTableRecordKey($record): string
    {
        return $record->id ? (string) $record->id : "asset_" . $record->asset_id;
    }

    public function resolveTableRecord($key): ?\Illuminate\Database\Eloquent\Model
    {
        if (str_starts_with($key, 'asset_')) {
            $assetId = str_replace('asset_', '', $key);

            // Tạo một bản ghi ảo để đại diện cho tài sản chưa gán
            $assignment = new \App\Models\Assignment();
            $assignment->asset_id = $assetId;
            // Eager load asset relationship for consistency
            $assignment->setRelation('asset', \App\Models\Asset::find($assetId));

            return $assignment;
        }

        return parent::resolveTableRecord($key);
    }

    /**
     * Override to handle both real assignment IDs and virtual "asset_" prefixed keys.
     * Filament's default uses whereKey() which can't resolve "asset_123" style keys.
     */
    public function getSelectedTableRecords(bool $shouldFetchSelectedRecords = true): EloquentCollection|Collection
    {
        $selectedKeys = $this->selectedTableRecords;

        if (empty($selectedKeys)) {
            return new EloquentCollection();
        }

        // Separate real assignment IDs from virtual "asset_" keys
        $realIds = [];
        $virtualAssetIds = [];

        foreach ($selectedKeys as $key) {
            if (str_starts_with((string) $key, 'asset_')) {
                $virtualAssetIds[] = str_replace('asset_', '', $key);
            } else {
                $realIds[] = $key;
            }
        }

        $records = new EloquentCollection();

        // Fetch real assignment records from DB
        if (!empty($realIds)) {
            $realRecords = \App\Models\Assignment::with(['user', 'status', 'asset.model.brand', 'asset.hardware.hardwareType', 'asset.assetStatus.color'])
                ->whereIn('id', $realIds)
                ->get();
            $records = $records->merge($realRecords);
        }

        // Create virtual records for unassigned assets
        if (!empty($virtualAssetIds)) {
            $assets = \App\Models\Asset::with(['model.brand', 'hardware.hardwareType', 'assetStatus.color'])
                ->whereIn('id', $virtualAssetIds)
                ->get();

            foreach ($assets as $asset) {
                $assignment = new \App\Models\Assignment();
                $assignment->asset_id = $asset->id;
                $assignment->setRelation('asset', $asset);
                $records->push($assignment);
            }
        }

        return $records;
    }

    public function exportReport(?array $selectedKeys = null)
    {
        $records = new EloquentCollection();

        if ($selectedKeys === null) {
            $selectedKeys = $this->selectedTableRecords;
        }

        if (!empty($selectedKeys)) {
            $realIds = [];
            $virtualAssetIds = [];

            foreach ($selectedKeys as $key) {
                if (str_starts_with((string) $key, 'asset_')) {
                    $virtualAssetIds[] = str_replace('asset_', '', $key);
                } else {
                    $realIds[] = $key;
                }
            }

            if (!empty($realIds)) {
                $realRecords = \App\Models\Assignment::with([
                    'user',
                    'status',
                    'asset.model.brand',
                    'asset.hardware.hardwareType',
                    'asset.assetStatus.color',
                    'asset.lifecycle'
                ])
                    ->whereIn('id', $realIds)
                    ->get();

                $records = $records->merge($realRecords);
            }

            if (!empty($virtualAssetIds)) {
                $assets = \App\Models\Asset::with([
                    'model.brand',
                    'hardware.hardwareType',
                    'assetStatus.color',
                    'lifecycle'
                ])
                    ->whereIn('id', $virtualAssetIds)
                    ->get();

                foreach ($assets as $asset) {
                    $assignment = new \App\Models\Assignment();
                    $assignment->asset_id = $asset->id;
                    $assignment->setRelation('asset', $asset);
                    $records->push($assignment);
                }
            }
        }

        if ($records->isEmpty()) {
            $records = $this->getFilteredTableQuery()->get();
        }

        return \Maatwebsite\Excel\Facades\Excel::download(
            new \App\Exports\AssignmentReportExport($records),
            'asset_assignment_report_' . date('Y-m-d_H-i-s') . '.xlsx'
        );
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('create')
                ->label(__('Create Assignment'))
                ->icon('heroicon-o-plus')
                ->color('primary')
                ->url(route('filament.admin.resources.assignments.create-hardware'))
                ->tooltip(__('Create a new asset and assign it directly')),
            Actions\Action::make('export_report')
                ->label(__('Export Assignments'))
                ->icon('heroicon-o-document-arrow-down')
                ->color('info')
                ->extraAttributes([
                    'x-on:click.prevent' => '
                        let keys = [];
                        const tableEl = document.querySelector("[x-data*=\"table\"]");
                        if (tableEl && window.Alpine) {
                            const tableData = window.Alpine.$data(tableEl);
                            if (tableData && Array.isArray(tableData.selectedRecords)) {
                                keys = tableData.selectedRecords;
                            }
                        }
                        $wire.mountAction("export_report", { selectedKeys: keys });
                    ',
                ])
                ->action(function (array $arguments) {
                    $selectedKeys = $arguments['selectedKeys'] ?? null;
                    return $this->exportReport($selectedKeys);
                }),
            Actions\Action::make('export_disposal')
                ->label(__('Export Disposal Report'))
                ->icon('heroicon-o-document-text')
                ->color('warning')
                ->visible(fn(): bool => ($this->activeTab ?? null) === 'Disposing')
                ->action(function () {
                    $service = new \App\Services\AssetDisposalExportService();
                    $result = $service->exportDisposingAssets();

                    if (!$result) {
                        \Filament\Notifications\Notification::make()
                            ->title(__('Unable to export disposal report'))
                            ->body(__('No disposing assets found or the template file is missing.'))
                            ->danger()
                            ->send();

                        return;
                    }

                    return response()->download($result)->deleteFileAfterSend(true);
                }),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [];
    }

    public function getTabs(): array
    {
        $retainedTabs = ['All', 'Active', 'Inactive', 'Pending', 'Disposing'];

        $assetStatuses = \Illuminate\Support\Facades\Cache::remember(
            'assignment_tabs.asset_statuses',
            300,
            fn() => \App\Models\AssetStatus::query()
                ->whereIn('asset_status', array_diff($retainedTabs, ['All']))
                ->get(['id', 'asset_status'])
                ->keyBy('asset_status')
                ->toArray(),
        );

        $counts = \Illuminate\Support\Facades\Cache::remember('assignment_tabs.hardware_counts', 60, function (): array {
            return \App\Models\Asset::query()
                ->where('assets.asset_type', 'hardware')
                ->join('hardware', 'assets.id', '=', 'hardware.asset_id')
                ->join('asset_statuses', 'assets.asset_status', '=', 'asset_statuses.id')
                ->selectRaw('asset_statuses.asset_status as status_name, COUNT(*) as total')
                ->groupByRaw('asset_statuses.asset_status')
                ->pluck('total', 'status_name')
                ->toArray();
        });

        $computerTypeIds = \App\Models\HardwareType::whereIn('hardware_type', ['Laptop', 'Desktop', 'Server'])
            ->orWhereIn('id', [1, 2])
            ->pluck('id')
            ->toArray();

        $monitorTypeIds = \App\Models\HardwareType::where('hardware_type', 'Monitor')
            ->orWhere('id', 8)
            ->pluck('id')
            ->toArray();

        $computerCount = \App\Models\Asset::query()
            ->where('assets.asset_type', 'hardware')
            ->whereHas('hardware', fn($q) => $q->whereIn('hardware_type', $computerTypeIds))
            ->count();

        $monitorCount = \App\Models\Asset::query()
            ->where('assets.asset_type', 'hardware')
            ->whereHas('hardware', fn($q) => $q->whereIn('hardware_type', $monitorTypeIds))
            ->count();

        $tabs = [
            'All' => Tab::make(__('All'))->badge(array_sum($counts)),
            'Computers' => Tab::make(__('Computers'))
                ->icon('heroicon-o-computer-desktop')
                ->badge($computerCount)
                ->modifyQueryUsing(fn(Builder $query) => $query->whereHas('asset.hardware', fn($q) => $q->whereIn('hardware_type', $computerTypeIds))),
            'Monitors' => Tab::make(__('Monitors'))
                ->icon('heroicon-o-tv')
                ->badge($monitorCount)
                ->modifyQueryUsing(fn(Builder $query) => $query->whereHas('asset.hardware', fn($q) => $q->whereIn('hardware_type', $monitorTypeIds))),
        ];

        foreach ($retainedTabs as $tabName) {
            if ($tabName === 'All' || !isset($assetStatuses[$tabName])) {
                continue;
            }

            $statusId = $assetStatuses[$tabName]['id'];

            $tabs[$tabName] = Tab::make(__($tabName))
                ->badge($counts[$tabName] ?? 0)
                ->modifyQueryUsing(fn(Builder $query) => $query->where('assets.asset_status', $statusId));
        }

        return $tabs;
    }
}
