<?php

namespace App\Filament\Support;

use App\Filament\Resources\WarehouseInboundResource;
use App\Filament\Resources\WarehouseOutboundResource;
use App\Filament\Support\InventoryPeriodNavigation;
use App\Filament\Support\StockInPeriodNavigation;
use Filament\Facades\Filament;

class StockNavigation
{
    public const TAB_INVENTORY = 'inventory';

    public const TAB_STOCK_IN = 'stock_in';

    public const TAB_STOCK_OUT = 'stock_out';

    public const MODULE_LABEL = 'Stock Management';

    public static function inventoryUrl(): string
    {
        return InventoryPeriodNavigation::url('years');
    }

    public static function stockInUrl(): string
    {
        return StockInPeriodNavigation::url('years');
    }

    public static function stockOutUrl(): string
    {
        return StockOutPeriodNavigation::url('years');
    }

    public static function activeTab(): string
    {
        $path = request()->path();

        if (str_contains($path, 'warehouse-outbounds')) {
            return self::TAB_STOCK_OUT;
        }

        if (str_contains($path, 'warehouse-inbounds/monthly')) {
            return self::TAB_STOCK_IN;
        }

        if (str_contains($path, 'warehouse-inbounds')) {
            return self::TAB_INVENTORY;
        }

        $panel = Filament::getCurrentPanel()?->getId() ?? 'admin';

        if (request()->routeIs("filament.{$panel}.resources.warehouse-outbounds.*")) {
            return self::TAB_STOCK_OUT;
        }

        if (request()->routeIs("filament.{$panel}.resources.warehouse-inbounds.monthly")) {
            return self::TAB_STOCK_IN;
        }

        if (request()->routeIs("filament.{$panel}.resources.warehouse-inbounds.*")) {
            return self::TAB_INVENTORY;
        }

        return self::TAB_INVENTORY;
    }

    public static function isStockRoute(): bool
    {
        $path = request()->path();

        if (str_contains($path, 'warehouse-inbounds') || str_contains($path, 'warehouse-outbounds')) {
            return true;
        }

        $panel = Filament::getCurrentPanel()?->getId() ?? 'admin';

        return request()->routeIs([
            "filament.{$panel}.resources.warehouse-inbounds.*",
            "filament.{$panel}.resources.warehouse-outbounds.*",
        ]);
    }
}
