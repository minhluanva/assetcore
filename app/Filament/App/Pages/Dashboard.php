<?php

namespace App\Filament\App\Pages;

use App\Filament\App\Widgets\MyAssetsWidget;
use App\Filament\App\Widgets\AppDashboardStats;
use App\Filament\App\Widgets\QuickActionsWidget;
use App\Filament\App\Widgets\MyRecentRequestsWidget;
use App\Filament\App\Widgets\MyHandoversWidget;
use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    public function getWidgets(): array
    {
        return [
            AppDashboardStats::class,
            MyRecentRequestsWidget::class,
            MyHandoversWidget::class,
            MyAssetsWidget::class,
        ];
    }

    public function getColumns(): int | string | array
    {
        return 3;
    }
}
