<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SupplyRequestResource\Pages;
use App\Models\SupplyRequest;
use App\Models\WarehouseOutbound;
use App\Services\WarehouseService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Builder;
use Carbon\Carbon;

class SupplyRequestResource extends Resource
{
    protected static ?string $model = SupplyRequest::class;

    protected static ?string $navigationIcon = 'heroicon-o-shopping-cart';

    public static function getNavigationLabel(): string
    {
        return __('Supply Requests');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Supply Requests');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('Warehouse Management');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make()
                    ->schema([
                        Forms\Components\Select::make('user_id')
                            ->relationship('user', 'name')
                            ->disabled()
                            ->label(__('User')),
                        Forms\Components\Select::make('material_id')
                            ->relationship('material', 'material_name')
                            ->disabled()
                            ->label(__('Material')),
                        Forms\Components\TextInput::make('quantity')
                            ->disabled()
                            ->label(__('Requested Quantity')),
                        Forms\Components\Select::make('status')
                            ->options([
                                'pending' => __('Pending'),
                                'approved' => __('Approved'),
                                'rejected' => __('Rejected'),
                            ])
                            ->disabled()
                            ->label(__('Status')),
                        Forms\Components\Textarea::make('user_note')
                            ->label(__('User Notes'))
                            ->disabled()
                            ->placeholder(__('No notes.')),
                        Forms\Components\Textarea::make('is_note')
                            ->label(__('IS FeedBack'))
                            ->disabled()
                            ->placeholder(__('No feedback.')),
                    ])->columns(2),

            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('created_at')
                    ->label(__('Date'))
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
                Tables\Columns\TextColumn::make('user.name')
                    ->label(__('User'))
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('material.material_name')
                    ->label(__('Material'))
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('quantity')
                    ->label(__('Qty Req.'))
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('approved_quantity')
                    ->label(__('Qty Appr.'))
                    ->numeric()
                    ->placeholder('-')
                    ->sortable(),
                Tables\Columns\TextColumn::make('user_note')
                    ->label(__('User Notes'))
                    ->wrap()
                    ->placeholder('-'),
                Tables\Columns\TextColumn::make('status')
                    ->label(__('Status'))
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'pending' => 'warning',
                        'approved' => 'success',
                        'rejected' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => __($state))
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'pending' => __('Pending'),
                        'approved' => __('Approved'),
                        'rejected' => __('Rejected'),
                    ]),
            ])
            ->actions([
                Tables\Actions\Action::make('approve')
                    ->label(__('Approve'))
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn ($record) => $record->status === 'pending')
                    ->form([
                        Forms\Components\TextInput::make('approved_quantity')
                            ->label(__('Approved Quantity'))
                            ->numeric()
                            ->default(fn ($record) => $record->quantity)
                            ->required()
                            ->minValue(1)
                            ->helperText(function ($record) {
                                $stock = \App\Models\WarehouseInbound::getAvailableStockByMaterial(
                                    $record->material->peripheral_type_id,
                                    $record->material_id
                                );
                                return __("Current Stock: :stock", ['stock' => $stock]);
                            }),
                        Forms\Components\DatePicker::make('outbound_date')
                            ->label(__('Outbound Date'))
                            ->default(now())
                            ->required(),
                        Forms\Components\Textarea::make('user_note')
                            ->label(__('User Notes'))
                            ->disabled()
                            ->placeholder(__('No notes.')),
                        Forms\Components\Textarea::make('is_note')
                            ->label(__('IS Feedback')),
                    ])
                    ->action(function ($record, array $data) {
                        try {
                            $service = new WarehouseService();
                            $outboundDate = \Carbon\Carbon::parse($data['outbound_date']);

                            // Reuse existing receipt code for the same date, or generate a new one
                            $existingCode = \App\Models\WarehouseOutbound::where('status', \App\Models\WarehouseOutbound::STATUS_ACTIVE)
                                ->whereDate('outbound_date', $outboundDate->toDateString())
                                ->whereNotNull('warehouse_outbound')
                                ->value('warehouse_outbound');

                            if ($existingCode) {
                                $receiptCode = $existingCode;
                            } else {
                                // Generate new: PXK{MM}{NNN}_IS
                                $month = $outboundDate->format('m');
                                $year  = $outboundDate->format('Y');
                                $count = \App\Models\WarehouseOutbound::where('status', \App\Models\WarehouseOutbound::STATUS_ACTIVE)
                                    ->whereYear('outbound_date', $year)
                                    ->whereMonth('outbound_date', $month)
                                    ->whereNotNull('warehouse_outbound')
                                    ->distinct('warehouse_outbound')
                                    ->count('warehouse_outbound') + 1;
                                $receiptCode = 'PXK' . $month . str_pad($count, 3, '0', STR_PAD_LEFT) . '_IS';
                            }

                            // 1. Create Outbound via Service
                            $outbounds = $service->assignToUserWithAverage(
                                $record->material->peripheral_type_id,
                                $record->material_id,
                                $data['approved_quantity'],
                                $record->user_id,
                                $outboundDate->format('m/Y'),
                                $data['is_note'] ?? ($record->notes ?? 'Approved by IS'),
                                $receiptCode,
                                $outboundDate
                            );

                            $outbound = $outbounds[0];

                            // 2. Update Request
                            $record->update([
                                'approved_quantity' => $data['approved_quantity'],
                                'status' => 'approved',
                                'is_note' => $data['is_note'],
                                'outbound_id' => $outbound->id,
                            ]);

                            Notification::make()
                                ->success()
                                ->title(__('Request Approved'))
                                ->body(__('Items have been deducted from stock successfully.'))
                                ->send();

                            // 3. Notify User
                            Notification::make()
                                ->success()
                                ->title(__('Your demand has been approved'))
                                ->body(__("Item ':item' (Qty: :qty) has been approved.", [
                                    'item' => $record->material->material_name,
                                    'qty' => $data['approved_quantity']
                                ]))
                                ->sendToDatabase($record->user);

                        } catch (\Exception $e) {
                            Notification::make()
                                ->danger()
                                ->title(__('Error'))
                                ->body($e->getMessage())
                                ->send();
                        }
                    }),
                Tables\Actions\Action::make('reject')
                    ->label(__('Reject'))
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn ($record) => $record->status === 'pending')
                    ->form([
                        Forms\Components\Textarea::make('user_note')
                            ->label(__('User Notes'))
                            ->disabled()
                            ->placeholder(__('No notes.')),
                        Forms\Components\Textarea::make('is_note')
                            ->label(__('Reason for rejection'))
                            ->required(),
                    ])
                    ->action(function ($record, array $data) {
                        $record->update([
                            'status' => 'rejected',
                            'is_note' => $data['is_note'],
                        ]);

                        Notification::make()
                            ->warning()
                            ->title(__('Request Rejected'))
                            ->send();

                        // Notify User
                        Notification::make()
                            ->danger()
                            ->title(__('Your demand has been rejected'))
                            ->body(__("Item ':item' has been rejected. Reason: :reason", [
                                'item' => $record->material->material_name,
                                'reason' => $data['is_note']
                            ]))
                            ->sendToDatabase($record->user);
                    }),
            ])
            ->defaultPaginationPageOption(5)
            ->defaultSort('created_at', 'desc')
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->deferLoading();
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageSupplyRequests::route('/'),
        ];
    }
}
