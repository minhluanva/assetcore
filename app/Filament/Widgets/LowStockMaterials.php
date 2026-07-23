<?php

namespace App\Filament\Widgets;

use App\Models\Material;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class LowStockMaterials extends BaseWidget
{
    protected static ?int $sort = 2;
    protected static bool $isLazy = true;

    
    protected int | string | array $columnSpan = 'full';

    public function getHeading(): ?string
    {
        return __('Low Stock Warning');
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Material::query()
                    ->whereColumn('current_stock', '<=', 'min_stock')
                    ->where('min_stock', '>', 0) // Only show if threshold is set
            )
            ->columns([
                Tables\Columns\TextColumn::make('material_code')
                    ->label(__('Code')),
                Tables\Columns\TextColumn::make('material_name')
                    ->label(__('Name')),
                Tables\Columns\TextColumn::make('unit')
                    ->label(__('Unit')),
                Tables\Columns\TextColumn::make('current_stock')
                    ->label(__('Current Stock'))
                    ->badge()
                    ->color('danger'),
                Tables\Columns\TextColumn::make('min_stock')
                    ->label(__('Min Threshold')),
            ])
            ->emptyStateHeading(__('No low stock items found'));
    }
}
