<?php

namespace App\Livewire\Reports\MonthlyOutbound;

use App\Models\WarehouseOutbound;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Support\Contracts\TranslatableContentDriver;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;

class ConsumablesTable extends Component implements HasForms, HasTable
{
    use InteractsWithForms;
    use InteractsWithTable;

    public ?string $month = null;
    public ?string $userId = null;
    public ?string $department = null;

    public function table(Table $table): Table
    {
        return $table
            ->query($this->getQuery())
            ->columns([
                TextColumn::make('peripheralType.peripherals_type')
                    ->label(__('Peripheral Type'))
                    ->searchable()
                    ->sortable(),

                TextColumn::make('inbound.model.name')
                    ->label(__('Model Code'))
                    ->searchable()
                    ->sortable(),

                TextColumn::make('quantity')
                    ->label(__('Quantity'))
                    ->sortable()
                    ->numeric(),

                TextColumn::make('unit_price')
                    ->label(__('Unit Price'))
                    ->money('VND')
                    ->sortable(),

                TextColumn::make('total_price')
                    ->label(__('Total Price'))
                    ->getStateUsing(fn ($record) => $record->quantity * $record->unit_price)
                    ->money('VND')
                    ->sortable(query: fn ($query, $direction) => $query->orderByRaw("(quantity * unit_price) {$direction}")),

                TextColumn::make('user.manv')
                    ->label(__('Emp ID'))
                    ->searchable()
                    ->sortable(),

                TextColumn::make('user.name')
                    ->label(__('User Name'))
                    ->searchable()
                    ->sortable(),

                TextColumn::make('user.department')
                    ->label(__('Department'))
                    ->searchable()
                    ->sortable()
                    ->badge()
                    ->color('info'),

                TextColumn::make('outbound_date')
                    ->label(__('Outbound Date'))
                    ->date('d/m/Y')
                    ->sortable(),
            ])
            ->defaultSort('outbound_date', 'desc')
            ->poll('30s');
    }

    public function makeFilamentTranslatableContentDriver(): ?TranslatableContentDriver
    {
        return null;
    }

    protected function getQuery(): Builder
    {
        if (! $this->month) {
            return WarehouseOutbound::query()->whereRaw('1 = 0');
        }

        $query = WarehouseOutbound::query()
            ->with(['peripheralType', 'inbound.model', 'user'])
            ->where('outbound_month', $this->month);

        if ($this->userId) {
            $query->where('user_id', $this->userId);
        }

        if ($this->department) {
            $query->where('department', $this->department);
        }

        return $query;
    }

    public function render()
    {
        return view('livewire.reports.monthly-outbound.consumables-table');
    }
}

