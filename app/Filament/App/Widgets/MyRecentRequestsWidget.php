<?php

namespace App\Filament\App\Widgets;

use App\Models\SupplyRequest;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Support\Facades\Auth;

class MyRecentRequestsWidget extends BaseWidget
{
    protected static ?int $sort = 2;
    protected static bool $isLazy = true;
    protected int | string | array $columnSpan = 'full';

    public function getHeading(): ?string
    {
        return __('Your Recent Supply Requests');
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                SupplyRequest::query()
                    ->where('user_id', Auth::id())
                    ->with('material')
                    ->orderBy('created_at', 'desc')
                    ->limit(5)
            )
            ->columns([
                TextColumn::make('created_at')
                    ->label(__('Date'))
                    ->dateTime('d/m/Y')
                    ->sortable(),
                TextColumn::make('material.material_name')
                    ->label(__('Material'))
                    ->formatStateUsing(fn ($state) => is_array($state) ? ($state[app()->getLocale()] ?? $state['en'] ?? '') : $state),
                TextColumn::make('quantity')
                    ->label(__('Qty')),
                TextColumn::make('status')
                    ->label(__('Status'))
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'pending' => 'warning',
                        'approved' => 'success',
                        'rejected' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => __($state)),
                TextColumn::make('is_note')
                    ->label(__('Feedback'))
                    ->limit(30)
                    ->placeholder('-'),
            ])
            ->actions([
                Tables\Actions\Action::make('view_all')
                    ->label(__('View All'))
                    ->url(fn () => route('filament.app.resources.supply-requests.index')),
            ]);
    }
}
