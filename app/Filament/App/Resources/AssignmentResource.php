<?php

namespace App\Filament\App\Resources;

use App\Filament\App\Resources\AssignmentResource\Pages;
use App\Models\Assignment;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Actions\ViewAction;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class AssignmentResource extends Resource
{
    protected static ?string $model = Assignment::class;

    protected static ?string $navigationIcon = 'heroicon-o-document-duplicate';

    public static function getNavigationLabel(): string
    {
        return __('Assets in Use');
    }

    public static function canViewAny(): bool
    {
        return true;
    }

    public static function canView(\Illuminate\Database\Eloquent\Model $record): bool
    {
        return $record->employee_id === Auth::user()->manv;
    }

    public static function getModelLabel(): string
    {
        return __('Assets in Use');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Assets in Use');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label(__('ID'))
                    ->sortable()
                    ->placeholder(__('N/A'))
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('asset_id')
                    ->label(__('Asset ID'))
                    ->sortable()
                    ->placeholder(__('N/A'))
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('asset.Asset_Code')
                    ->label(__('Asset Code'))
                    ->sortable()
                    ->placeholder(__('N/A')),
                Tables\Columns\TextColumn::make('asset.hardware.specifications')
                    ->label(__('Specifications'))
                    ->sortable()
                    ->placeholder(__('N/A')),
                Tables\Columns\TextColumn::make('asset.asset')
                    ->label(__('Asset'))
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->placeholder(__('N/A')),
                Tables\Columns\TextColumn::make('asset.asset_type')
                    ->label(__('Asset Type'))
                    ->sortable()
                    ->placeholder(__('N/A')),
                Tables\Columns\TextColumn::make('status.assignment_status')
                    ->label(__('Assignment Status'))
                    ->sortable()
                    ->placeholder(__('N/A'))
                    ->badge()
                    ->formatStateUsing(fn(string $state): string => __($state))
                    ->color(fn(string $state): string => match ($state) {
                        "Active" => "success",
                        "Pending Approval" => "pending",
                        "Pending Return" => "warning",
                        "In Transfer" => "primary",
                        "Transferred" => "gray",
                        "Declined" => "danger",
                        'Unknown' => 'gray',
                        'Asset Sold' => 'success',
                        'Option to Buy' => 'primary',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('start_date')
                    ->label(__('Start Date'))
                    ->date()
                    ->placeholder(__('N/A')),
                Tables\Columns\TextColumn::make('end_date')
                    ->label(__('End Date'))
                    ->date()
                    ->placeholder(__('N/A')),
                Tables\Columns\TextColumn::make('remarks')
                    ->label(__('Remarks'))
                    ->placeholder(__('N/A'))
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('created_at')
                    ->label(__('Created At'))
                    ->dateTime()
                    ->sortable()
                    ->placeholder(__('N/A'))
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('updated_at')
                    ->label(__('Updated At'))
                    ->dateTime()
                    ->sortable()
                    ->placeholder(__('N/A'))
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->actions([
                ViewAction::make(),
                Tables\Actions\Action::make('confirm')
                    ->label(__('Confirm & Sign'))
                    ->icon('heroicon-o-pencil-square')
                    ->color('success')
                    ->visible(true)
                    ->hidden(fn(Assignment $record) => in_array($record->assignment_status, [1, 2, 7, 8, 9, 10, 13]))
                    ->modalWidth('xl')
                    ->form([
                        \App\Forms\Components\SignaturePad::make('user_signature')
                            ->label(__('Your Signature'))
                            ->required(),
                    ])
                    ->action(function (Assignment $record, array $data) {
                        // 1. Update status
                        $record->update([
                            'assignment_status' => 1 // Active
                        ]);

                        // 2. Update existing Handover Protocol or Create new if none exists
                        $handover = $record->handovers()->latest()->first();

                        if ($handover) {
                            $handover->update([
                                'user_signature' => $data['user_signature'],
                                'user_signed_at' => now(),
                                // Append note instead of replacing
                                'condition_notes' => $handover->condition_notes . "\n" . __('Employee confirmed receipt with digital signature.'),
                            ]);
                            // Advance the Approval Flow
                            app(\App\Services\ApprovalService::class)->approve($handover, auth()->user(), ['signature' => $data['user_signature']]);
                        } else {
                            $service = app(\App\Services\HandoverService::class);
                            $handover = $service->createHandover(
                                $record->user ? $record->user->id : null,
                                'Outbound',
                                __('Employee confirmed receipt with digital signature.'),
                                [$record->id],
                                $data['user_signature']
                            );
                        }

                        // 3. Generate PDF
                        $exportService = new \App\Services\HandoverExportService();
                        $pdfPath = $exportService->exportToPdf($handover);

                        \Filament\Notifications\Notification::make()
                            ->title(__('Receipt Confirmed'))
                            ->success()
                            ->body(__('Your digital signature has been saved and the PDF protocol generated.'))
                            ->send();

                        return response()->download($pdfPath)->deleteFileAfterSend(true);
                    }),
                Tables\Actions\Action::make('download_pdf')
                    ->label(__('Download Protocol'))
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('info')
                    ->visible(fn(Assignment $record) => $record->handovers()->exists())
                    ->action(function (Assignment $record) {
                        $handover = $record->handovers()->latest()->first();
                        $exportService = new \App\Services\HandoverExportService();
                        $pdfPath = $exportService->exportToPdf($handover);

                        return response()->download($pdfPath)->deleteFileAfterSend(true);
                    }),
            ])
            ->modifyQueryUsing(fn(Builder $query) => $query->with(['asset.hardware', 'status']))
            ->bulkActions([
                //
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAssignments::route('/'),
            'view' => Pages\ViewAssignment::route('/{record}'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->currentlyInUse(Auth::user()->manv);
    }
}
