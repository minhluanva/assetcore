<?php

namespace App\Filament\App\Widgets;

use App\Models\PeripheralType;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\Cache;

class StockByCategoryChart extends ChartWidget
{
    protected static bool $isLazy = true;
    public function getHeading(): ?string
    {
        return __('Stock by Category');
    }
    
    protected static ?int $sort = 1;



    protected static ?string $maxHeight = '250px';

    protected function getData(): array
    {
        $cached = Cache::remember('widget.stock_by_category', 300, function () {
            $categories = PeripheralType::where('quantity_in_stock', '>', 0)->get();

            return [
                'labels' => $categories->map(fn ($cat) => $cat->peripherals_type)->toArray(),
                'data' => $categories->pluck('quantity_in_stock')->toArray(),
            ];
        });

        return [
            'datasets' => [
                [
                    'label' => __('Stock Level'),
                    'data' => $cached['data'],
                    'backgroundColor' => [
                        '#3b82f6', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6', '#ec4899',
                    ],
                ],
            ],
            'labels' => $cached['labels'],
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }
}
