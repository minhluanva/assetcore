<?php

namespace App\Filament\App\Widgets;

use App\Models\Handover;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Support\Facades\Auth;

class MyHandoversWidget extends BaseWidget
{
    protected static ?int $sort = 2;
    protected static bool $isLazy = true;
    protected int | string | array $columnSpan = 'full';

    public function getHeading(): ?string
    {
        return __('My Handovers (Ký nhận)');
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Handover::query()
                    ->where('user_id', Auth::id())
                    ->with(['assignments.asset'])
                    ->orderBy('created_at', 'desc')
                    ->limit(5)
            )
            ->columns([
                TextColumn::make('created_at')
                    ->label(__('Date'))
                    ->dateTime('d/m/Y')
                    ->sortable(),
                TextColumn::make('type')
                    ->label(__('Type'))
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Outbound' => 'success',
                        'Inbound' => 'danger',
                        default => 'primary',
                    })
                    ->formatStateUsing(fn (string $state): string => __($state)),
                TextColumn::make('assignments')
                    ->label(__('Assets'))
                    ->getStateUsing(function (Handover $record) {
                        return $record->assignments->map(function ($assignment) {
                            return $assignment->asset->Asset_Code ?? __('N/A');
                        })->implode(', ');
                    })
                    ->limit(50),
                TextColumn::make('user_signed_at')
                    ->label(__('Status'))
                    ->badge()
                    ->color(fn ($state) => $state ? 'success' : 'warning')
                    ->getStateUsing(fn ($record) => $record->user_signed_at ? __('Signed') : __('Pending Signature'))
                    ->formatStateUsing(fn ($state) => __($state)),
            ])
            ->actions([
                Tables\Actions\Action::make('view')
                    ->label(__('View All'))
                    ->url(fn () => route('filament.app.resources.handovers.index')),
            ]);
    }
}
