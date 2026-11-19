<?php

namespace App\Filament\Concerns;

use App\Filament\Support\StockNavigation;

trait InteractsWithStockModuleTabs
{
    public function getStockModuleActiveTab(): string
    {
        return StockNavigation::activeTab();
    }

    /**
     * @return list<array{key: string, label: string, url: string, active: bool, badge: int|null}>
     */
    public function getStockPeriodTabs(): array
    {
        return [];
    }

    public function getStockPeriodSubtitle(): ?string
    {
        return null;
    }
}
