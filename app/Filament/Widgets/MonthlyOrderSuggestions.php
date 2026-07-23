<?php

namespace App\Filament\Widgets;

use App\Services\SuppliesSuggestionService;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class MonthlyOrderSuggestions extends BaseWidget
{
    protected static ?int $sort = 3;
    protected static bool $isLazy = true;

    
    protected int | string | array $columnSpan = 'full';

    public function getHeading(): ?string
    {
        return __('Monthly Ordering Suggestions (Based on Repetition Index)');
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(function() {
                $service = new SuppliesSuggestionService();
                $suggestions = $service->getOrderingSuggestions();
                $ids = $suggestions->pluck('material_id')->toArray();
                
                return \App\Models\Material::query()->whereIn('id', $ids);
            })
            ->columns([
                Tables\Columns\TextColumn::make('material_code')
                    ->label(__('Code')),
                Tables\Columns\TextColumn::make('material_name')
                    ->label(__('Name')),
                Tables\Columns\TextColumn::make('current_stock')
                    ->label(__('Current Stock')),
                Tables\Columns\TextColumn::make('unit')
                    ->label(__('Unit')),
                Tables\Columns\TextColumn::make('id')
                    ->label(__('Suggested Qty'))
                    ->getStateUsing(function($record) {
                        $service = new SuppliesSuggestionService();
                        $suggestions = $service->getOrderingSuggestions();
                        $item = $suggestions->firstWhere('material_id', $record->id);
                        return $item?->suggest_order_qty ?? 0;
                    })
                    ->badge()
                    ->color('success'),
            ])
            ->description(__('Items tagged as "High Repetition" (>3 requests/last 6 months)'))
            ->emptyStateHeading(__('No suggestions at this time'));
    }
}
