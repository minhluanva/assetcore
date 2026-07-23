<?php

namespace App\Filament\App\Widgets;

use App\Models\SupplyRequest;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class RequestStatusChart extends ChartWidget
{
    protected static bool $isLazy = true;
    public function getHeading(): ?string
    {
        return __('Supply Request Approval Rate');
    }

    protected static ?int $sort = 2;



    protected static ?string $maxHeight = '250px';

    protected function getData(): array
    {
        $stats = Cache::remember('widget.supply_request_status_counts', 300, fn () => SupplyRequest::query()
            ->select('status', DB::raw('count(*) as count'))
            ->groupBy('status')
            ->pluck('count', 'status'));

        $labels = [
            'pending' => __('Pending'),
            'approved' => __('Approved'),
            'rejected' => __('Rejected'),
            'partially_approved' => __('Partial'),
        ];

        return [
            'datasets' => [
                [
                    'label' => __('Requests'),
                    'data' => [
                        $stats->get('pending', 0),
                        $stats->get('approved', 0),
                        $stats->get('rejected', 0),
                        $stats->get('partially_approved', 0),
                    ],
                    'backgroundColor' => ['#94a3b8', '#10b981', '#ef4444', '#f59e0b'],
                ],
            ],
            'labels' => [
                $labels['pending'],
                $labels['approved'],
                $labels['rejected'],
                $labels['partially_approved'],
            ],
        ];
    }

    protected function getType(): string
    {
        return 'pie';
    }
}
