<?php

namespace App\Filament\Widgets;

use App\Models\Asset;
use App\Models\AssetStatus;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class AssetStatusChart extends ChartWidget
{
    protected static bool $isLazy = true;
    protected static ?int $sort = -3;
    protected static ?string $pollingInterval = null;

    public function getHeading(): string
    {
        return __('Asset Status Distribution');
    }

    protected function getData(): array
    {
        $locale = app()->getLocale();

        // Cache 5 phút – key bao gồm locale để tránh nhầm label ngôn ngữ
        return Cache::remember("asset_status_chart_{$locale}", 300, function () {
            $data = Asset::query()
                ->select('asset_status', DB::raw('count(*) as count'))
                ->whereNotNull('asset_status')
                ->groupBy('asset_status')
                ->get();

            $statusIds = $data->pluck('asset_status')->toArray();
            $statuses = AssetStatus::whereIn('id', $statusIds)->get()->keyBy('id');

            $labels = [];
            $counts = [];
            $backgroundColors = [];

            $premiumPalette = [
                'rgb(59, 130, 246)',
                'rgb(16, 185, 129)',
                'rgb(249, 115, 22)',
                'rgb(139, 92, 246)',
                'rgb(236, 72, 153)',
                'rgb(20, 184, 166)',
                'rgb(245, 158, 11)',
                'rgb(99, 102, 241)',
            ];

            foreach ($data as $index => $item) {
                $status = $statuses->get($item->asset_status);
                $labels[] = $status ? $status->assignment_status : __('Unknown');
                $counts[] = $item->count;

                $statusColor = $status?->color?->getColor();
                $backgroundColors[] = (str_starts_with((string) $statusColor, '#') || str_starts_with((string) $statusColor, 'rgb'))
                    ? $statusColor
                    : ($premiumPalette[$index % count($premiumPalette)]);
            }

            return [
                'datasets' => [
                    [
                        'label' => __('Assets'),
                        'data' => $counts,
                        'backgroundColor' => $backgroundColors,
                        'hoverOffset' => 15,
                        'borderWidth' => 2,
                        'borderColor' => 'rgba(255, 255, 255, 0.1)',
                    ],
                ],
                'labels' => $labels,
            ];
        });
    }

    protected function getType(): string
    {
        return 'doughnut';
    }
}
