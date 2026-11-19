<?php

namespace App\Filament\App\Widgets;

use App\Models\WarehouseOutbound;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class TopDepartmentUsageChart extends ChartWidget
{
    protected static bool $isLazy = true;
    public function getHeading(): ?string
    {
        return __('Consumable Supply Usage by Department');
    }

    public function getDescription(): ?string
    {
        return __('Total quantity of consumable materials issued from warehouse per department (all time).');
    }

    protected static ?int $sort = 4;

    protected int | string | array $columnSpan = 1;

    protected function getData(): array
    {
        $stats = Cache::remember('widget.top_department_usage', 300, fn () => WarehouseOutbound::active()
            ->select('department', DB::raw('SUM(quantity) as total_qty'))
            ->groupBy('department')
            ->orderByDesc('total_qty')
            ->limit(10)
            ->get());

        $palette = [
            '#6366f1', '#3b82f6', '#10b981', '#f59e0b',
            '#ef4444', '#8b5cf6', '#ec4899', '#14b8a6',
            '#f97316', '#84cc16',
        ];

        $backgroundColors = collect($stats)->keys()
            ->map(fn ($i) => $palette[$i % count($palette)])
            ->toArray();

        return [
            'datasets' => [
                [
                    'label'           => __('Units Issued'),
                    'data'            => $stats->pluck('total_qty')->toArray(),
                    'backgroundColor' => $backgroundColors,
                    'borderRadius'    => 6,
                ],
            ],
            'labels' => $stats->pluck('department')
                ->map(fn ($d) => $d ?: __('Unknown'))
                ->toArray(),
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => [
                'legend' => ['display' => false],
            ],
            'scales' => [
                'y' => [
                    'beginAtZero' => true,
                    'title' => [
                        'display' => true,
                        'text'    => __('Units'),
                    ],
                ],
                'x' => [
                    'title' => [
                        'display' => true,
                        'text'    => __('Department'),
                    ],
                ],
            ],
        ];
    }
}
