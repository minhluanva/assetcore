<?php

namespace App\Filament\App\Widgets;

use App\Models\SupplyRequest;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Support\Facades\DB;

class TopRequestedItemsWidget extends BaseWidget
{
    protected static bool $isLazy = true;

    public function getHeading(): ?string
    {
        return __('Top Requested Items');
    }

    protected static ?int $sort = 3;

    protected int | string | array $columnSpan = 1;

    public function table(Table $table): Table
    {
        return $table
->query(
    SupplyRequest::query()
        ->select('material_id', DB::raw('SUM(quantity) as total_qty'), DB::raw('COUNT(*) as request_count'))
        ->with('material')
        ->groupBy('material_id')
        ->orderByDesc('total_qty')
)
->defaultPaginationPageOption(5)  // nếu là Table widget
            ->columns([
                Tables\Columns\TextColumn::make('material.material_name')
                    ->label(__('Material Name'))
                    ->weight('bold')
                    ->searchable()
                    ->formatStateUsing(fn ($state) => is_array($state) ? ($state[app()->getLocale()] ?? $state['en'] ?? '') : $state),
                Tables\Columns\TextColumn::make('total_qty')
                    ->label(__('Total Qty'))
                    ->numeric()
                    ->badge()
                    ->color('primary')
                    ->suffix(fn ($record) => ' ' . __($record->material->unit)),
                Tables\Columns\TextColumn::make('request_count')
                    ->label(__('Request Count'))
                    ->icon('heroicon-m-user-group')
                    ->color('gray')
                    ->alignCenter(),
            ]);
    }

    public function getTableRecordKey($record): string
    {
        return (string) $record->material_id;
    }
}
