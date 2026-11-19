<?php

namespace App\Filament\Resources\WarehouseInboundResource\Pages;

use App\Filament\Concerns\InteractsWithStockModuleTabs;
use App\Filament\Resources\WarehouseInboundResource;
use App\Filament\Support\StockInPeriodNavigation;
use App\Filament\Support\StockNavigation;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;

class ListWarehouseInboundByMonth extends ListRecords
{
    use InteractsWithStockModuleTabs;

    protected static string $resource = WarehouseInboundResource::class;

    protected static string $view = 'filament.resources.warehouse-inbound-resource.pages.list-records';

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

    public function getSubheading(): ?string
    {
        return null;
    }

    public function getStockModuleActiveTab(): string
    {
        return StockNavigation::TAB_STOCK_IN;
    }

    public function mount(): void
    {
        parent::mount();

        $this->activeTab = null;

        if (request()->has('activeTab') && ! request()->has('period')) {
            $legacy = request()->query('activeTab');

            $this->redirect(
                StockInPeriodNavigation::url(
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
        return StockInPeriodNavigation::tabs($this->period);
    }

    protected function getTableQuery(): ?Builder
    {
        $query = parent::getTableQuery();

        if (! $query) {
            return null;
        }

        return StockInPeriodNavigation::applyPeriodFilter($query, $this->period);
    }

    public function table(\Filament\Tables\Table $table): \Filament\Tables\Table
    {
        return WarehouseInboundResource::monthlyTable($table);
    }

    protected function getHeaderActions(): array
    {
        return [
            \Filament\Pages\Actions\CreateAction::make()
                ->label(__('Add New Stock')),
        ];
    }
}
