<?php

namespace App\Filament\Resources\WarehouseOutboundResource\Pages;

use App\Filament\Concerns\InteractsWithStockModuleTabs;
use App\Filament\Resources\WarehouseOutboundResource;
use App\Filament\Support\StockNavigation;
use App\Filament\Support\StockOutPeriodNavigation;
use Filament\Pages\Actions;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;

class ListWarehouseOutbounds extends ListRecords
{
    use InteractsWithStockModuleTabs;

    protected static string $resource = WarehouseOutboundResource::class;

    protected static string $view = 'filament.resources.warehouse-outbound-resource.pages.list-records';

    #[Url(as: 'period', except: '')]
    public ?string $period = 'years';

    public function getTitle(): string
    {
        return '';
    }

    public function getHeading(): string
    {
        return '';
    }

    public function getStockModuleActiveTab(): string
    {
        return StockNavigation::TAB_STOCK_OUT;
    }

    public function mount(): void
    {
        parent::mount();

        $this->activeTab = null;

        if (request()->has('activeTab') && ! request()->has('period')) {
            $legacy = request()->query('activeTab');

            $this->redirect(
                StockOutPeriodNavigation::url(
                    filled($legacy) && $legacy !== 'years' ? (string) $legacy : 'years'
                ),
                navigate: false,
            );

            return;
        }

        if (blank($this->period)) {
            $this->period = 'years';
        }
    }

    public function getStockPeriodTabs(): array
    {
        return StockOutPeriodNavigation::tabs($this->period);
    }

    protected function getTableQuery(): ?Builder
    {
        $query = parent::getTableQuery();

        if (! $query) {
            return null;
        }

        return StockOutPeriodNavigation::applyPeriodFilter($query, $this->period);
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label(__('New Warehouse Outbound')),
        ];
    }

    public function getTabs(): array
    {
        return [];
    }
}
