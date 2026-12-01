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

    public static function getCategory(): string
    {
        return \App\Models\HardwareType::CATEGORY_COMPUTER;
    }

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
            $realRecords = \App\Models\Assignment::with(['user.factory', 'status', 'asset.factory', 'asset.model.brand', 'asset.hardware.hardwareType', 'asset.assetStatus.color'])
                ->whereIn('id', $realIds)
                ->get();
            $records = $records->merge($realRecords);
        }

        // Create virtual records for unassigned assets
        if (!empty($virtualAssetIds)) {
            $assets = \App\Models\Asset::with(['factory', 'model.brand', 'hardware.hardwareType', 'assetStatus.color'])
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
                    'user.factory',
                    'status',
                    'asset.factory',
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
                    'factory',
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

        $category = static::getCategory();

        return \Maatwebsite\Excel\Facades\Excel::download(
            new \App\Exports\AssignmentReportExport($records, $category),
            "{$category}_assignment_report_" . date('Y-m-d_H-i-s') . '.xlsx'
        );
    }

    protected function getHeaderActions(): array
    {
        $category = static::getCategory();
        $isComputer = $category === \App\Models\HardwareType::CATEGORY_COMPUTER;
        $isTool = $category === \App\Models\HardwareType::CATEGORY_TOOL;

        $createLabel = match ($category) {
            \App\Models\HardwareType::CATEGORY_MONITOR => __('Add Monitor'),
            \App\Models\HardwareType::CATEGORY_TOOL => __('Add Tool / Equipment'),
            default => __('Add Computer'),
        };

        $actions = [
            Actions\Action::make('create')
                ->label($createLabel)
                ->icon('heroicon-o-plus')
                ->color('primary')
                ->url(static::getResource()::getUrl('create-hardware'))
                ->tooltip(__('Create a new asset and assign it directly')),
        ];

        if ($isTool && \App\Filament\Resources\ToolTypeResource::canViewAny()) {
            $actions[] = Actions\Action::make('manage_tool_types')
                ->label(__('Manage Tool Types (CCDC)'))
                ->icon('heroicon-o-tag')
                ->color('gray')
                ->url(\App\Filament\Resources\ToolTypeResource::getUrl('index'));
        }

        $actions[] = Actions\Action::make('export_report')
                ->label(__('Export Excel'))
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
                });

        $actions[] = Actions\Action::make('export_disposal')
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
                });

        if ($isComputer) {
            $actions[] = Actions\ActionGroup::make([
                Actions\Action::make('configure_bitlocker')
                    ->label(__('BitLocker Config'))
                    ->icon('heroicon-o-cog-6-tooth')
                    ->modalHeading(__('Configure BitLocker Required Statuses'))
                    ->modalDescription(__('Select which computer statuses (Laptop & Desktop) are required to have BitLocker enabled. Excluded statuses will not be counted in BitLocker statistics.'))
                    ->modalWidth('md')
                    ->fillForm(fn (): array => [
                        'required_status_ids' => \App\Models\AssetStatus::query()
                            ->where('requires_bitlocker', true)
                            ->pluck('id')
                            ->map(fn ($id) => (string) $id)
                            ->all(),
                    ])
                    ->form(function (): array {
                        $computerIds = \App\Models\Hardware::getComputerHardwareTypeGroups()['computers'];
                        $countsByStatus = \Illuminate\Support\Facades\DB::table('hardware')
                            ->join('assets', 'assets.id', '=', 'hardware.asset_id')
                            ->where('assets.asset_type', 'hardware')
                            ->whereIn('hardware.hardware_type', $computerIds)
                            ->selectRaw('assets.asset_status, COUNT(*) as total')
                            ->groupBy('assets.asset_status')
                            ->pluck('total', 'asset_status')
                            ->toArray();

                        $options = [];
                        foreach (\App\Models\AssetStatus::orderBy('id')->get() as $status) {
                            $cnt = (int) ($countsByStatus[$status->id] ?? 0);
                            $label = __($status->asset_status);
                            $options[(string) $status->id] = "{$label} ({$cnt} " . __('computers') . ")";
                        }

                        return [
                            \Filament\Forms\Components\CheckboxList::make('required_status_ids')
                                ->label(__('Statuses requiring BitLocker'))
                                ->options($options)
                                ->bulkToggleable()
                                ->required(),
                        ];
                    })
                    ->action(function (array $data): void {
                        $selectedIds = array_map('intval', $data['required_status_ids'] ?? []);

                        \App\Models\AssetStatus::query()->update(['requires_bitlocker' => false]);
                        if (!empty($selectedIds)) {
                            \App\Models\AssetStatus::query()
                                ->whereIn('id', $selectedIds)
                                ->update(['requires_bitlocker' => true]);
                        }

                        \App\Models\AssetStatus::clearNameCache();
                        \App\Models\AssetAuditLog::record(
                            'bitlocker_config_updated',
                            __('Updated BitLocker required asset statuses'),
                            null,
                            null,
                            ['required_status_ids' => $selectedIds]
                        );
                        $this->dispatch('bitlocker-config-updated');

                        \Filament\Notifications\Notification::make()
                            ->success()
                            ->title(__('BitLocker configuration updated'))
                            ->send();
                    }),
                Actions\Action::make('import_bitlocker')
                    ->label(__('Import BitLocker'))
                    ->icon('heroicon-o-arrow-up-tray')
                    ->visible(fn () => \App\Models\Hardware::canUserViewBitlockerKey())
                    ->modalHeading(__('Bulk Import BitLocker Keys'))
                    ->modalDescription(__('Upload a CSV or Excel file containing IS_Code/Asset_Code, Drive (C:, D:...), Key_ID, and Recovery_Key. Multiple rows with the same machine code will be merged automatically.'))
                    ->modalWidth('lg')
                    ->form([
                        \Filament\Forms\Components\Placeholder::make('download_helpers')
                            ->hiddenLabel()
                            ->content(new \Illuminate\Support\HtmlString(
                                '<div class="flex flex-wrap gap-2 text-xs">'
                                . '<a href="' . route('bitlocker.template-csv') . '" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-blue-50 text-blue-700 hover:bg-blue-100 border border-blue-200 font-medium dark:bg-blue-950/50 dark:text-blue-300 dark:border-blue-800">'
                                . '⬇ ' . e(__('Download CSV Template'))
                                . '</a>'
                                . '<a href="' . route('bitlocker.collector-ps1') . '" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-50 text-emerald-700 hover:bg-emerald-100 border border-emerald-200 font-medium dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-800">'
                                . '⬇ ' . e(__('Download PowerShell Collector (.ps1)'))
                                . '</a>'
                                . '</div>'
                            )),
                        \Filament\Forms\Components\FileUpload::make('file')
                            ->label(__('CSV / Excel File'))
                            ->disk('local')
                            ->directory('temp-bitlocker-imports')
                            ->acceptedFileTypes([
                                'text/csv',
                                'text/plain',
                                'application/csv',
                                'application/vnd.ms-excel',
                                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                            ])
                            ->required(),
                    ])
                    ->action(function (array $data): void {
                        $relPath = $data['file'] ?? null;
                        if (!$relPath) {
                            return;
                        }

                        $fullPath = \Illuminate\Support\Facades\Storage::disk('local')->path($relPath);

                        try {
                            $result = app(\App\Services\BitlockerImportService::class)->importFile($fullPath);
                        } finally {
                            \Illuminate\Support\Facades\Storage::disk('local')->delete($relPath);
                        }

                        if (!empty($result['errors'])) {
                            \Filament\Notifications\Notification::make()
                                ->danger()
                                ->title(__('BitLocker Import Failed'))
                                ->body(implode(' ', $result['errors']))
                                ->send();
                            return;
                        }

                        $this->dispatch('bitlocker-config-updated');

                        $body = __('Updated :updated machine(s).', ['updated' => $result['updated']]);
                        if (!empty($result['not_found'])) {
                            $preview = implode(', ', array_slice($result['not_found'], 0, 8));
                            $more = count($result['not_found']) > 8 ? ' ...' : '';
                            $body .= ' ' . __('Not found (:count): :codes', [
                                'count' => count($result['not_found']),
                                'codes' => $preview . $more,
                            ]);
                        }

                        \Filament\Notifications\Notification::make()
                            ->success()
                            ->title(__('BitLocker Import Completed'))
                            ->body($body)
                            ->persistent()
                            ->send();
                    }),
            ])
                ->label('BitLocker')
                ->icon('heroicon-o-shield-check')
                ->color('gray')
                ->button();
        }

        return $actions;
    }

    protected function getHeaderWidgets(): array
    {
        $category = static::getCategory();

        if ($category === \App\Models\HardwareType::CATEGORY_COMPUTER) {
            return [
                \App\Filament\Widgets\BitlockerStatsOverview::class,
            ];
        }

        return [
            \App\Filament\Widgets\CategoryFactoryOverview::make(['category' => $category]),
        ];
    }

    public function getTabs(): array
    {
        $category = static::getCategory();
        $categoryTypeIds = \App\Models\HardwareType::getTypeIdsByCategory($category) ?: [-1];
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

        $counts = \Illuminate\Support\Facades\Cache::remember("assignment_tabs.counts.{$category}", 60, function () use ($categoryTypeIds): array {
            return \App\Models\Asset::query()
                ->where('assets.asset_type', 'hardware')
                ->join('hardware', 'assets.id', '=', 'hardware.asset_id')
                ->whereIn('hardware.hardware_type', $categoryTypeIds)
                ->join('asset_statuses', 'assets.asset_status', '=', 'asset_statuses.id')
                ->selectRaw('asset_statuses.asset_status as status_name, COUNT(*) as total')
                ->groupByRaw('asset_statuses.asset_status')
                ->pluck('total', 'status_name')
                ->toArray();
        });

        $tabs = [
            'All' => Tab::make(__('All'))->badge(array_sum($counts)),
        ];

        if ($category === \App\Models\HardwareType::CATEGORY_COMPUTER) {
            $groups = \App\Models\Hardware::getComputerHardwareTypeGroups();
            $laptopIds = $groups['laptop'];
            $desktopIds = $groups['desktop'];

            $typeCounts = \Illuminate\Support\Facades\Cache::remember('assignment_tabs.computer_subtypes', 60, function () use ($laptopIds, $desktopIds): array {
                return [
                    'laptop' => \App\Models\Asset::query()
                        ->where('assets.asset_type', 'hardware')
                        ->join('hardware', 'assets.id', '=', 'hardware.asset_id')
                        ->whereIn('hardware.hardware_type', $laptopIds)
                        ->count(),
                    'desktop' => \App\Models\Asset::query()
                        ->where('assets.asset_type', 'hardware')
                        ->join('hardware', 'assets.id', '=', 'hardware.asset_id')
                        ->whereIn('hardware.hardware_type', $desktopIds)
                        ->count(),
                ];
            });

            $tabs['Laptop'] = Tab::make(__('Laptop'))
                ->icon('heroicon-o-device-tablet')
                ->badge($typeCounts['laptop'])
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('hardware.hardware_type', $laptopIds));

            $tabs['Desktop'] = Tab::make(__('Desktop'))
                ->icon('heroicon-o-computer-desktop')
                ->badge($typeCounts['desktop'])
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('hardware.hardware_type', $desktopIds));
        }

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
