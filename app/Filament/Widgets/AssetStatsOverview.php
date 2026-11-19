<?php

namespace App\Filament\Widgets;

use App\Models\Asset;
use App\Models\Purchase;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Cache;

class AssetStatsOverview extends BaseWidget
{
    protected static bool $isLazy = true;

    protected static ?int $sort = -4;

    protected static ?string $pollingInterval = null;

    protected int | string | array $columnSpan = 'one-third';

    protected function getColumns(): int
    {
        return 2;
    }

    public function getStats(): array
    {
        // Cache 5 phút – stats tổng hợp, không phụ thuộc user
        $data = Cache::remember('asset_stats_overview', 300, function () {
            $totalCost = Purchase::query()
                ->join('assets', 'purchases.asset_id', '=', 'assets.id')
                ->sum('purchases.purchase_order_amount');

            $totalAssets = Asset::query()->count();
            $activeAssets = Asset::query()->where('asset_status', '1')->count();

            return compact('totalCost', 'totalAssets', 'activeAssets');
        });

        $activeToTotal = "{$data['activeAssets']} / {$data['totalAssets']}";

        return [
            Stat::make(__('Total Assets Cost'), number_format((float) $data['totalCost'], 0, ',', '.') . ' VND')
                ->color('success'),
            Stat::make(__('Active Assets'), $activeToTotal)
                ->color('success'),
        ];
    }
}
