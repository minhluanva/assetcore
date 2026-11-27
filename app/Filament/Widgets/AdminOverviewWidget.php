<?php

namespace App\Filament\Widgets;

use App\Models\Asset;
use App\Models\SupplyRequest;
use App\Models\AssetStatus;
use App\Models\Hardware;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;

class AdminOverviewWidget extends BaseWidget
{
    protected static bool $isLazy = false;

    protected static ?int $sort = 1;
    
    protected static ?string $pollingInterval = null;



    protected function getStats(): array
    {
        $data = Cache::remember('admin_overview_stats_data', 600, function () {
            // Use raw query for inStockCount to avoid slow correlated subquery
            $inStockCount = (int) \Illuminate\Support\Facades\DB::selectOne("
                SELECT COUNT(*) as cnt
                FROM assets a
                LEFT JOIN assignments asg
                    ON asg.asset_id = a.id AND asg.end_date IS NULL
                WHERE a.asset_status = 1
                  AND asg.id IS NULL
            ")->cnt;

            return [
                'pendingRequestsCount' => SupplyRequest::where('status', 'pending')->count(),
                'eolCount' => \App\Models\Lifecycle::where('retirement_date', '<=', now())->count(),
                'inStockCount' => $inStockCount,
                'notSentToAccountingCount' => \App\Models\Handover::fullySigned()->whereDoesntHave('accountingLogs')->count(),
            ];
        });

        return [
            Stat::make(__('Pending Supply Requests'), $data['pendingRequestsCount'])
                ->description(__('Requests awaiting approval'))
                ->descriptionIcon('heroicon-m-shopping-cart')
                ->color($data['pendingRequestsCount'] > 0 ? 'warning' : 'success')
                ->chart([7, 3, 5, 2, 8, 4, $data['pendingRequestsCount']])
                ->url(route('filament.admin.resources.supply-requests.index', ['tableFilters[status][value]' => 'pending'])),

            Stat::make(__('End of Life Alerts'), $data['eolCount'])
                ->description(__('Assets exceeded lifecycle'))
                ->descriptionIcon('heroicon-m-exclamation-triangle')
                ->color($data['eolCount'] > 0 ? 'danger' : 'success')
                ->chart([3, 5, 4, 6, 5, 8, $data['eolCount']])
                ->url(route('filament.admin.resources.assignments.index', ['tableFilters[lifecycle_status][value]' => 'End of Life (EOL)'])),

            Stat::make(__('Assets in Stock'), $data['inStockCount'])
                ->description(__('Total available assets'))
                ->descriptionIcon('heroicon-m-archive-box')
                ->color('success')
                ->chart([10, 12, 15, 13, 16, 14, $data['inStockCount']])
                ->url(route('filament.admin.resources.assets.index', ['tableFilters[is_in_stock][value]' => '1'])),

            Stat::make(__('Handovers not sent to Accounting'), $data['notSentToAccountingCount'])
                ->description(__('Protocols pending delivery'))
                ->descriptionIcon('heroicon-m-envelope')
                ->color($data['notSentToAccountingCount'] > 0 ? 'danger' : 'success')
                ->chart([2, 5, 3, 4, 6, 3, $data['notSentToAccountingCount']])
                ->url(route('filament.admin.resources.handovers.index', ['activeTab' => 'accounting_pending'])),
        ];
    }

}
