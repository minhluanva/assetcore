<?php

namespace App\Filament\Pages;

use App\Mail\InventorySuggestionReport;
use App\Models\Material;
use App\Models\RestockOrder;
use App\Models\WarehouseInbound;
use App\Services\InventorySuggestionService;
use App\Services\WarehouseService;
use Filament\Forms;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Tables;
use Filament\Tables\Actions\Action as TableAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;

class InventorySuggestionPage extends Page implements HasTable
{
    use InteractsWithTable;
    use HasPageShield;

    protected static ?string $navigationIcon = 'heroicon-o-light-bulb';

    protected static string $view = 'filament.pages.inventory-suggestion-page';

    public static function getNavigationGroup(): ?string
    {
        return __('Warehouse Management');
    }

    protected static ?int $navigationSort = 4;

    public static function getNavigationLabel(): string
    {
        return __('Inventory Suggestions');
    }

    public function getHeading(): string
    {
        return __('Smart Inventory Suggestions');
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(RestockOrder::query()->where('status', '!=', RestockOrder::STATUS_RECEIVED))
            ->columns([
                TextColumn::make('material.material_name')
                    ->label(__('Material Name'))
                    ->description(fn($record) => $record->material->material_code)
                    ->searchable(),
                TextColumn::make('status')
                    ->label(__('Status'))
                    ->badge()
                    ->color(fn(string $state): string => match ($state) {
                        RestockOrder::STATUS_DRAFT => 'gray',
                        RestockOrder::STATUS_ORDERED => 'warning',
                        RestockOrder::STATUS_RECEIVED => 'success',
                        RestockOrder::STATUS_CANCELLED => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn(string $state): string => __($state)),
                TextColumn::make('material.current_stock')
                    ->label(__('In Stock'))
                    ->suffix(fn($record) => ' ' . $record->material->unit),
                Tables\Columns\TextInputColumn::make('quantity_ordered')
                    ->label(__('Qty to Order'))
                    ->disabled(fn($record) => $record->status !== RestockOrder::STATUS_DRAFT),
                TextColumn::make('created_at')
                    ->label(__('Proposed At'))
                    ->dateTime()
                    ->sortable(),
            ])
            ->actions([
                // 1. Confirm Receipt Action
                TableAction::make('confirmReceipt')
                    ->label(__('Confirm Receipt'))
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn($record) => $record->status === RestockOrder::STATUS_ORDERED)
                    ->form([
                        TextInput::make('quantity_received')
                            ->label(__('Actual Quantity Received'))
                            ->numeric()
                            ->required()
                            ->default(fn($record) => $record->quantity_ordered)
                            ->helperText(__('If the supplier delivered more or less than ordered, enter the actual amount here.')),
                        Select::make('vendor_id')
                            ->label(__('Vendor'))
                            ->options(\App\Models\Vendor::pluck('name', 'id'))
                            ->searchable(),
                        TextInput::make('invoice_code')
                            ->label(__('Invoice Code')),
                        Forms\Components\DatePicker::make('warehouse_date')
                            ->label(__('Inbound Date'))
                            ->default(now())
                            ->live()
                            ->afterStateUpdated(fn($state, Forms\Set $set) => $set('receipt_number', \App\Filament\Resources\WarehouseInboundResource::generateReceiptNumber($state))),
                        TextInput::make('receipt_number')
                            ->label(__('Receipt Number'))
                            ->default(fn() => \App\Filament\Resources\WarehouseInboundResource::generateReceiptNumber())
                            ->required(),
                        TextInput::make('unit_price')
                            ->label(__('Unit Price'))
                            ->numeric()
                            ->prefix('VND'),
                        TextInput::make('warehouse_month')
                            ->label(__('Warehouse Month'))
                            ->default(now()->format('m/Y'))
                            ->required(),
                    ])
                    ->action(function (RestockOrder $record, array $data) {
                        DB::transaction(function () use ($record, $data) {
                            // Create Warehouse Inbound
                            WarehouseInbound::create([
                                'peripheral_type_id' => $record->material->peripheral_type_id,
                                'material_id' => $record->material_id,
                                'invoice_code' => $data['invoice_code'] ?? null,
                                'receipt_number' => $data['receipt_number'] ?? null,
                                'vendor_id' => $data['vendor_id'] ?? null,
                                'unit' => $record->material->unit,
                                'quantity' => $data['quantity_received'],
                                'total_price' => $data['quantity_received'] * ($data['unit_price'] ?? 0),
                                'warehouse_month' => $data['warehouse_month'],
                                'warehouse_date' => $data['warehouse_date'] ?? now()->toDateString(),
                                'notes' => __('Imported from restock order #:id', ['id' => $record->id]),
                            ]);

                            // Update stock using existing service logic
                            (new WarehouseService())->updateStockQuantity($record->material->peripheral_type_id);

                            // Update Restock Order
                            $record->update([
                                'quantity_received' => $data['quantity_received'],
                                'status' => RestockOrder::STATUS_RECEIVED,
                            ]);
                        });

                        Notification::make()
                            ->title(__('Inventory updated successfully'))
                            ->success()
                            ->send();
                    }),

                // 2. Cancel Action
                TableAction::make('cancel')
                    ->label(__('Cancel'))
                    ->icon('heroicon-o-x-mark')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn($record) => $record->status !== RestockOrder::STATUS_RECEIVED)
                    ->action(fn($record) => $record->delete()),
            ])
            ->headerActions([
                // 3. Generate Suggestions Action
                TableAction::make('generateSuggestions')
                    ->label(__('Generate Suggestions'))
                    ->icon('heroicon-o-sparkles')
                    ->action(function () {
                        $service = new InventorySuggestionService();
                        $suggestions = $service->getSuggestions();

                        if ($suggestions->isEmpty()) {
                            Notification::make()
                                ->title(__('No new suggestions found'))
                                ->info()
                                ->send();
                            return;
                        }

                        foreach ($suggestions as $s) {
                            RestockOrder::create([
                                'material_id' => $s['material_id'],
                                'quantity_ordered' => $s['recommended_qty'],
                                'status' => RestockOrder::STATUS_DRAFT,
                                'user_id' => auth()->id(),
                            ]);
                        }

                        Notification::make()
                            ->title(__('Suggestions generated'))
                            ->success()
                            ->send();
                    }),

                // 4. Add Manual Item Action
                TableAction::make('addManual')
                    ->label(__('Add Item Manually'))
                    ->icon('heroicon-o-plus')
                    ->form([
                        Select::make('material_id')
                            ->label(__('Select Material'))
                            ->options(Material::pluck('material_name', 'id'))
                            ->searchable()
                            ->required(),
                        TextInput::make('quantity_ordered')
                            ->label(__('Quantity'))
                            ->numeric()
                            ->required(),
                    ])
                    ->action(function (array $data) {
                        RestockOrder::create([
                            'material_id' => $data['material_id'],
                            'quantity_ordered' => $data['quantity_ordered'],
                            'status' => RestockOrder::STATUS_DRAFT,
                            'user_id' => auth()->id(),
                        ]);

                        Notification::make()
                            ->title(__('Item added to list'))
                            ->success()
                            ->send();
                    }),

                // 5. Send Report Action
                TableAction::make('sendReport')
                    ->label(__('Send Report & Order'))
                    ->icon('heroicon-o-paper-airplane')
                    ->color('primary')
                    ->form([
                        TextInput::make('email')
                            ->label(__('Superior Email'))
                            ->email()
                            ->required(),
                        TagsInput::make('cc_emails')
                            ->label(__('CC Emails'))
                            ->placeholder(__('Add email...'))
                            ->helperText(__('Press Enter, Comma or Space after each email.'))
                            ->separator(',')
                            ->splitKeys(['Tab', ' ', ','])
                            ->nestedRecursiveRules([
                                'email',
                            ]),
                        Textarea::make('notes')
                            ->label(__('Notes/Comments'))
                            ->rows(3),
                    ])
                    ->action(function (array $data) {
                        $drafts = RestockOrder::where('status', RestockOrder::STATUS_DRAFT)->get();

                        if ($drafts->isEmpty()) {
                            Notification::make()
                                ->title(__('No draft items to report'))
                                ->warning()
                                ->send();
                            return;
                        }

                        $service = new InventorySuggestionService();
                        $suggestionsForEmail = $drafts->map(fn($order) => [
                            'material_name' => $order->material->material_name,
                            'material_code' => $order->material->material_code,
                            'unit' => $order->material->unit,
                            'current_stock' => $order->material->current_stock,
                            'min_stock' => $order->material->min_stock,
                            'avg_monthly_usage' => round($service->calculateAverageMonthlyUsage($order->material_id, $order->material->suggestion_threshold_months ?: 3), 2),
                            'recommended_qty' => $order->quantity_ordered,
                        ])->toArray();

                        try {
                            $toEmail = trim($data['email']);
                            $mail = Mail::to($toEmail);

                            if (!empty($data['cc_emails'])) {
                                // Filter and trim all CC emails to prevent "Invalid address" errors
                                $ccEmails = collect($data['cc_emails'])
                                    ->map(fn($email) => trim($email))
                                    ->filter(fn($email) => filter_var($email, FILTER_VALIDATE_EMAIL))
                                    ->values()
                                    ->all();

                                if (!empty($ccEmails)) {
                                    $mail->cc($ccEmails);
                                }
                            }

                            $mail->send(new InventorySuggestionReport(
                                $suggestionsForEmail,
                                $data['notes']
                            ));

                            // Update status to ordered
                            RestockOrder::where('status', RestockOrder::STATUS_DRAFT)->update([
                                'status' => RestockOrder::STATUS_ORDERED,
                                'notes' => $data['notes'],
                            ]);

                            Notification::make()
                                ->title(__('Report sent and items marked as Ordered'))
                                ->success()
                                ->send();
                        } catch (\Exception $e) {
                            Notification::make()
                                ->title(__('Failed to send report'))
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\BulkAction::make('bulkConfirmReceipt')
                        ->label(__('Bulk Confirm Receipt'))
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->requiresConfirmation()
                        ->form([
                            Select::make('vendor_id')
                                ->label(__('Vendor'))
                                ->options(\App\Models\Vendor::pluck('name', 'id'))
                                ->searchable(),
                            TextInput::make('invoice_code')
                                ->label(__('Invoice Code')),
                            Forms\Components\DatePicker::make('warehouse_date')
                                ->label(__('Inbound Date'))
                                ->default(now())
                                ->live()
                                ->afterStateUpdated(fn($state, Forms\Set $set) => $set('receipt_number', \App\Filament\Resources\WarehouseInboundResource::generateReceiptNumber($state))),
                            TextInput::make('receipt_number')
                                ->label(__('Receipt Number'))
                                ->default(fn() => \App\Filament\Resources\WarehouseInboundResource::generateReceiptNumber())
                                ->required(),
                            TextInput::make('unit_price')
                                ->label(__('Default Unit Price'))
                                ->numeric()
                                ->helperText(__('Optional: This price will be applied to all selected items.')),
                            TextInput::make('warehouse_month')
                                ->label(__('Warehouse Month'))
                                ->default(now()->format('m/Y'))
                                ->required(),
                        ])
                        ->action(function (\Illuminate\Support\Collection $records, array $data) {
                            DB::transaction(function () use ($records, $data) {
                                foreach ($records as $record) {
                                    if ($record->status !== RestockOrder::STATUS_ORDERED)
                                        continue;

                                    $price = $data['unit_price'] ?: 0;

                                    WarehouseInbound::create([
                                        'peripheral_type_id' => $record->material->peripheral_type_id,
                                        'material_id' => $record->material_id,
                                        'invoice_code' => $data['invoice_code'] ?? null,
                                        'receipt_number' => $data['receipt_number'] ?? null,
                                        'vendor_id' => $data['vendor_id'] ?? null,
                                        'unit' => $record->material->unit,
                                        'quantity' => $record->quantity_ordered,
                                        'total_price' => $record->quantity_ordered * $price,
                                        'warehouse_month' => $data['warehouse_month'],
                                        'warehouse_date' => $data['warehouse_date'] ?? now()->toDateString(),
                                        'notes' => __('Bulk imported from restock order #:id', ['id' => $record->id]),
                                    ]);

                                    (new \App\Services\WarehouseService())->updateStockQuantity($record->material->peripheral_type_id);

                                    $record->update([
                                        'quantity_received' => $record->quantity_ordered,
                                        'status' => RestockOrder::STATUS_RECEIVED,
                                    ]);
                                }
                            });

                            Notification::make()
                                ->title(__('Selected items confirmed and stock updated'))
                                ->success()
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion(),
                ]),
            ]);
    }
}
