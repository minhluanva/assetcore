<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\MonitorResource;
use App\Filament\Resources\ToolResource;
use App\Models\DeviceLocation;
use App\Models\HardwareType;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;

class CategoryFactoryOverview extends BaseWidget
{
    public string $category = HardwareType::CATEGORY_MONITOR;

    protected static ?string $pollingInterval = null;

    protected $listeners = [
        'factory-updated' => '$refresh',
    ];

    protected function getColumns(): int
    {
        $factoryCount = count(DeviceLocation::getSelectOptions());
        return min(4, max(2, $factoryCount + 1));
    }

    protected function getStats(): array
    {
        $typeIds = HardwareType::getTypeIdsByCategory($this->category) ?: [-1];
        $resourceClass = $this->category === HardwareType::CATEGORY_TOOL
            ? ToolResource::class
            : MonitorResource::class;

        $counts = DB::table('assets')
            ->join('hardware', 'assets.id', '=', 'hardware.asset_id')
            ->where('assets.asset_type', 'hardware')
            ->whereIn('hardware.hardware_type', $typeIds)
            ->selectRaw('assets.factory_id, COUNT(*) as total')
            ->groupBy('assets.factory_id')
            ->pluck('total', 'factory_id')
            ->toArray();

        $totalAll = array_sum(array_map('intval', $counts));
        $unassigned = (int) ($counts[''] ?? $counts[null] ?? 0);
        // Handle SQL NULL key returned by pluck()
        $assignedSum = 0;
        $factories = DeviceLocation::getSelectOptions();
        foreach ($factories as $fid => $fname) {
            $assignedSum += (int) ($counts[$fid] ?? 0);
        }
        $unassigned = max(0, $totalAll - $assignedSum);

        $stats = [];
        foreach ($factories as $fid => $fname) {
            $cnt = (int) ($counts[$fid] ?? 0);
            $pct = $totalAll > 0 ? round(($cnt / $totalAll) * 100) : 0;
            $lower = strtolower($fname);
            $color = match (true) {
                $cnt === 0 => 'gray',
                str_contains($lower, 'factory 1') || str_contains($lower, 'xưởng 1') => 'info',
                str_contains($lower, 'factory 2') || str_contains($lower, 'xưởng 2') => 'warning',
                default => 'success',
            };

            $stats[] = Stat::make($fname, (string) $cnt)
                ->description($totalAll > 0 ? "{$pct}% " . __('of total') : __('No records'))
                ->descriptionIcon('heroicon-m-building-office-2')
                ->color($color)
                ->url($resourceClass::getUrl('index', [
                    'tableFilters' => ['factory_id' => ['value' => (string) $fid]],
                ]));
        }

        if ($unassigned > 0 || empty($stats)) {
            $pct = $totalAll > 0 ? round(($unassigned / $totalAll) * 100) : 0;
            $stats[] = Stat::make(__('Unassigned Factory'), (string) $unassigned)
                ->description($totalAll > 0 ? "{$pct}% " . __('Need factory assignment') : __('No records'))
                ->descriptionIcon('heroicon-m-exclamation-triangle')
                ->color($unassigned > 0 ? 'warning' : 'gray')
                ->url($resourceClass::getUrl('index', [
                    'tableFilters' => ['factory_id' => ['value' => '__unassigned__']],
                ]));
        }

        return $stats;
    }
}
