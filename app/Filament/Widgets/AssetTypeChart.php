<?php

namespace App\Filament\Widgets;

use App\Models\Asset;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class AssetTypeChart extends ChartWidget
{
    protected static bool $isLazy = true;
    protected static ?int $sort = -2;
    protected static ?string $pollingInterval = null;

    public function getHeading(): string
    {
        return __('Asset Type Distribution');
    }

    protected function getData(): array
    {
        $locale = app()->getLocale();

        // Cache 5 phút – key bao gồm locale để label được dịch đúng
        return Cache::remember("asset_type_chart_{$locale}", 300, function () {
            $data = Asset::query()
                ->select('asset_type', DB::raw('count(*) as count'))
                ->groupBy('asset_type')
                ->get();

            $labels = [];
            $counts = [];

            // Premium Color Palette
            $premiumPalette = [
                'rgb(79, 70, 229)',   // Indigo 600
                'rgb(234, 179, 8)',   // Yellow 500
                'rgb(6, 182, 212)',   // Cyan 500
                'rgb(168, 85, 247)',  // Purple 500
                'rgb(244, 63, 94)',   // Rose 500
            ];

            foreach ($data as $item) {
                $labels[] = __(ucfirst($item->asset_type));
                $counts[] = $item->count;
            }

            return [
                'datasets' => [
                    [
                        'label' => __('Count'),
                        'data' => $counts,
                        'backgroundColor' => array_slice($premiumPalette, 0, count($counts)),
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

    protected function getOptions(): array
    {
        return [
            'plugins' => [
                'legend' => [
                    'display' => true,
                    'position' => 'bottom',
                    'labels' => [
                        'usePointStyle' => true,
                        'padding' => 20,
                    ],
                ],
            ],
            'cutout' => '70%',
        ];
    }
}
