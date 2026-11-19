<?php

namespace App\Filament\App\Widgets;

use App\Models\Assignment;
use App\Models\Handover;
use App\Models\SupplyRequest;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class AppDashboardStats extends BaseWidget
{
    protected static bool $isLazy = true;

    protected static ?int $sort = -5;



    protected function getColumns(): int
    {
        return 3;
    }

    protected function getStats(): array
    {
        $userId  = Auth::id();
        $userManv = Auth::user()->manv;

        return Cache::remember("app_dashboard_stats_{$userId}", 120, function () use ($userId, $userManv) {
            // 1. Pending Supply Requests
            $pendingRequests = SupplyRequest::where('user_id', $userId)
                ->where('status', 'pending')
                ->count();

            // 2. Pending Handovers (unsigned)
            $pendingHandovers = Handover::where('user_id', $userId)
                ->whereNull('user_signed_at')
                ->count();

            // 3. Assets in Use — active open assignments only (one per asset)
            $assetsInUse = Assignment::currentlyInUse($userManv)->count();

            return [
                Stat::make(__('Pending Supply Requests'), $pendingRequests)
                    ->icon('heroicon-o-shopping-cart')
                    ->description(__('Awaiting approval'))
                    ->descriptionIcon('heroicon-m-clock')
                    ->color($pendingRequests > 0 ? 'warning' : 'gray')
                    ->chart([3, 5, 4, 6, 5, 8, $pendingRequests])
                    ->url(route('filament.app.resources.supply-requests.index')),
            
                Stat::make(__('Pending Signatures'), $pendingHandovers)
                    ->icon('heroicon-o-pencil-square')
                    ->description(__('Handovers to confirm'))
                    ->descriptionIcon('heroicon-m-pencil')
                    ->color($pendingHandovers > 0 ? 'danger' : 'gray')
                    ->chart([7, 3, 5, 2, 8, 4, $pendingHandovers])
                    ->url(route('filament.app.resources.handovers.index')),

                Stat::make(__('Assets in Use'), $assetsInUse)
                    ->icon('heroicon-o-computer-desktop')
                    ->description(__('Devices currently held'))
                    ->descriptionIcon('heroicon-m-check-badge')
                    ->color('success')
                    ->chart([10, 12, 15, 13, 16, 14, $assetsInUse])
                    ->url(route('filament.app.resources.assignments.index')),
            ];
        });
    }
}
