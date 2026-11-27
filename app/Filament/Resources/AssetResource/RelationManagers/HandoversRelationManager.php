<?php

namespace App\Filament\Resources\AssetResource\RelationManagers;

use App\Models\Handover;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class HandoversRelationManager extends RelationManager
{
    protected static string $relationship = 'handovers';

    protected static ?string $title = 'Handover Protocols';

    public static function getTitle(\Illuminate\Database\Eloquent\Model $ownerRecord, string $pageClass): string
    {
        return __('Handover Protocols');
    }

    public static function canViewForRecord(\Illuminate\Database\Eloquent\Model $ownerRecord, string $pageClass): bool
    {
        return true;
    }

    protected function getTableQuery(): Builder
    {
        return Handover::query()
            ->whereHas(
                'assignments',
                fn (Builder $query) => $query->where('asset_id', $this->getOwnerRecord()->getKey())
            )
            ->with(['user', 'admin', 'approvalRequest.currentStep']);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label(__('Protocol ID'))
                    ->sortable(),
                Tables\Columns\TextColumn::make('type')
                    ->label(__('Type'))
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Outbound' => 'success',
                        'Inbound' => 'danger',
                        default => 'primary',
                    }),
                Tables\Columns\TextColumn::make('transferor_name_snapshot')
                    ->label(__('Handed over by'))
                    ->getStateUsing(fn (Handover $record): string => $record->getDisplayTransferorName())
                    ->placeholder(__('N/A')),
                Tables\Columns\TextColumn::make('user.name')
                    ->label(__('Received by'))
                    ->getStateUsing(fn (Handover $record): string => $record->getDisplayRecipientName())
                    ->placeholder(__('N/A')),
                Tables\Columns\TextColumn::make('condition_notes')
                    ->label(__('Notes'))
                    ->limit(40)
                    ->tooltip(fn (Handover $record): ?string => $record->condition_notes),
                Tables\Columns\TextColumn::make('approval_status')
                    ->label(__('Approval Status'))
                    ->getStateUsing(function (Handover $record): string {
                        $request = $record->approvalRequest;

                        if (! $request) {
                            return __('No Workflow');
                        }

                        return match ($request->status) {
                            'approved' => __('Completed'),
                            'rejected' => __('Rejected'),
                            default => __($request->currentStep?->name ?? __('Pending')),
                        };
                    })
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        __('Completed') => 'success',
                        __('Rejected') => 'danger',
                        __('No Workflow') => 'gray',
                        default => 'warning',
                    }),
                Tables\Columns\TextColumn::make('created_at')
                    ->label(__('Created At'))
                    ->dateTime()
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->actions([
                Tables\Actions\Action::make('preview')
                    ->label(__('View'))
                    ->icon('heroicon-o-eye')
                    ->url(fn (Handover $record): string => route('handovers.preview', $record))
                    ->openUrlInNewTab(),
            ])
            ->headerActions([])
            ->bulkActions([]);
    }
}
