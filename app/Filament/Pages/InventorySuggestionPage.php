<?php

namespace App\Filament\Pages;

use App\Models\Material;
use App\Models\RestockBatch;
use App\Models\RestockOrder;
use App\Models\WarehouseInbound;
use App\Services\InventorySuggestionService;
use App\Services\RestockSuggestionMailService;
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
use Filament\Tables\Actions\ActionGroup;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Illuminate\Support\Facades\DB;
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
            ->query(RestockOrder::query()->with(['batch', 'material.latestInbound.vendor'])->where('status', '!=', RestockOrder::STATUS_RECEIVED))
            ->columns([
                TextColumn::make('material.material_name')
                    ->label(__('Material Name'))
                    ->description(fn($record) => $record->material->material_code)
                    ->searchable(),
                TextColumn::make('material.latestInbound.vendor.name')
                    ->label(__('Vendor'))
                    ->placeholder('—')
                    ->description(fn (RestockOrder $record) => $record->vendor_email_sent_to
                        ? __('Sent to :email', ['email' => $record->vendor_email_sent_to])
                        : ($record->material?->latestInbound?->vendor?->email ?? null)
                    )
                    ->searchable()
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('status')
                    ->label(__('Status'))
                    ->badge()
                    ->color(fn(string $state): string => match ($state) {
                        RestockOrder::STATUS_DRAFT => 'gray',
                        RestockOrder::STATUS_PENDING_REVIEW => 'info',
                        RestockOrder::STATUS_ORDERED => 'warning',
                        RestockOrder::STATUS_RECEIVED => 'success',
                        RestockOrder::STATUS_CANCELLED => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn(string $state): string => __($state))
                    ->description(fn (RestockOrder $record): ?string => match ($record->status) {

                        default => null,
                    }),
                TextColumn::make('material.current_stock')
                    ->label(__('In Stock'))
                    ->suffix(fn($record) => ' ' . $record->material->unit),
                Tables\Columns\TextInputColumn::make('quantity_ordered')
                    ->label(__('Qty to Order'))
                    ->disabled(fn($record) => ! $record->isEditable()),
                TextColumn::make('batch.recipient_email')
                    ->label(__('Sent To'))
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('batch.token_expires_at')
                    ->label(__('Review Expires'))
                    ->dateTime()
                    ->placeholder('—')
                    ->color(fn ($record) => $record->batch?->isExpired() ? 'danger' : null)
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('vendor_email_sent_at')
                    ->label(__('Vendor Email Status'))
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->placeholder('—')
                    ->formatStateUsing(fn ($state, RestockOrder $record) => $state ? __('Sent to :email on :date', [
                        'email' => $record->vendor_email_sent_to,
                        'date' => $state->format('d/m/Y H:i'),
                    ]) : __('Not sent'))
                    ->color(fn ($state) => $state ? 'success' : 'gray')
                    ->badge(fn ($state) => (bool) $state),
                TextColumn::make('created_at')
                    ->label(__('Proposed At'))
                    ->dateTime()
                    ->sortable(),
            ])
            ->actions([
                TableAction::make('confirmOrder')
                    ->label(__('Confirm & Order'))
                    ->icon('heroicon-o-shopping-cart')
                    ->color('success')
                    ->modalHeading(__('Confirm Order & Send to Vendor'))
                    ->modalDescription(__('Review order details, select vendor (optional), and send order request email.'))
                    ->visible(fn (RestockOrder $record) => in_array($record->status, [RestockOrder::STATUS_DRAFT, RestockOrder::STATUS_PENDING_REVIEW]))
                    ->form([
                        Forms\Components\Placeholder::make('item_preview')
                            ->label(__('Item Summary'))
                            ->content(fn (RestockOrder $record) => new \Illuminate\Support\HtmlString(
                                "<div style='font-size: 14px;' class='p-3 bg-gray-50 rounded border border-gray-200'>"
                                . "<strong>{$record->material->material_name}</strong> (<code>{$record->material->material_code}</code>)<br>"
                                . "<span class='text-sm text-gray-600'>" . __('Quantity') . ": <strong>{$record->quantity_ordered} {$record->material->unit}</strong></span>"
                                . "</div>"
                            )),
                        Select::make('vendor_id')
                            ->label(__('Vendor (Optional)'))
                            ->options(\App\Models\Vendor::pluck('name', 'id'))
                            ->searchable()
                            ->live()
                            ->afterStateUpdated(function ($state, Forms\Set $set) {
                                if ($state) {
                                    $vendor = \App\Models\Vendor::find($state);
                                    if ($vendor && $vendor->email) {
                                        $set('vendor_email', $vendor->email);
                                    }
                                }
                            }),
                        TextInput::make('vendor_email')
                            ->label(__('Vendor Email'))
                            ->email()
                            ->helperText(__('Leave empty to auto-detect vendor from purchase history.')),
                        TagsInput::make('cc_emails')
                            ->label(__('CC Emails'))
                            ->placeholder(__('Add email...'))
                            ->separator(',')
                            ->splitKeys(['Tab', ' ', ','])
                            ->nestedRecursiveRules(['email']),
                        Textarea::make('notes')
                            ->label(__('Notes for Vendor'))
                            ->rows(2),
                    ])
                    ->action(function (RestockOrder $record, array $data) {
                        $this->confirmPendingOrders(
                            orders: collect([$record]),
                            vendorEmail: !empty($data['vendor_email']) ? trim($data['vendor_email']) : null,
                            ccEmails: $data['cc_emails'] ?? null,
                            notes: $data['notes'] ?? null
                        );

                        Notification::make()
                            ->title(__('Order Confirmed & Sent'))
                            ->body(__('Restock order marked as ordered and email queued for vendor.'))
                            ->success()
                            ->send();
                    }),

                TableAction::make('confirmReceipt')
                    ->label(__('Receive Stock'))
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (RestockOrder $record) => $record->status === RestockOrder::STATUS_ORDERED)
                    ->form([
                        Forms\Components\Placeholder::make('item_preview')
                            ->label(__('Item Summary'))
                            ->content(fn (RestockOrder $record) => new \Illuminate\Support\HtmlString(
                                "<div style='font-size: 14px;' class='p-3 bg-blue-50 rounded border border-blue-200 dark:bg-blue-950/40 dark:border-blue-800 dark:text-blue-200'>"
                                . "<strong>{$record->material->material_name}</strong> (<code>{$record->material->material_code}</code>)<br>"
                                . "<span class='text-sm text-gray-600 dark:text-gray-400'>" . __('Ordered Quantity') . ": <strong>{$record->quantity_ordered} {$record->material->unit}</strong></span>"
                                . "</div>"
                            )),
                        TextInput::make('quantity_received')
                            ->label(__('Actual Quantity Received'))
                            ->numeric()
                            ->required()
                            ->minValue(0)
                            ->default(fn ($record) => $record->quantity_ordered)
                            ->helperText(__('Enter the actual quantity delivered if it differs from the order.')),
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
                            ->afterStateUpdated(fn ($state, Forms\Set $set) => $set('receipt_number', \App\Filament\Resources\WarehouseInboundResource::generateReceiptNumber($state))),
                        TextInput::make('receipt_number')
                            ->label(__('Receipt Number'))
                            ->default(fn () => \App\Filament\Resources\WarehouseInboundResource::generateReceiptNumber())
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
                        $qtyReceived = (int) $data['quantity_received'];

                        DB::transaction(function () use ($record, $data, $qtyReceived) {
                            if ($qtyReceived !== (int) $record->quantity_ordered) {
                                \App\Services\RestockAdjustmentContext::using(
                                    \App\Models\RestockOrderAdjustment::SOURCE_WAREHOUSE,
                                    function () use ($record, $qtyReceived) {
                                        $record->update([
                                            'quantity_ordered' => $qtyReceived,
                                        ]);
                                    },
                                    auth()->user()?->name,
                                    __('Adjusted upon stock receipt: received :received vs ordered :ordered', [
                                        'received' => $qtyReceived,
                                        'ordered' => $record->quantity_ordered,
                                    ])
                                );
                            }

                            WarehouseInbound::create([
                                'peripheral_type_id' => $record->material->peripheral_type_id,
                                'material_id' => $record->material_id,
                                'invoice_code' => $data['invoice_code'] ?? null,
                                'receipt_number' => $data['receipt_number'] ?? null,
                                'vendor_id' => $data['vendor_id'] ?? null,
                                'unit' => $record->material->unit,
                                'quantity' => $qtyReceived,
                                'total_price' => $qtyReceived * ($data['unit_price'] ?? 0),
                                'warehouse_month' => $data['warehouse_month'],
                                'warehouse_date' => $data['warehouse_date'] ?? now()->toDateString(),
                                'notes' => __('Imported from restock order #:id', ['id' => $record->id]),
                            ]);

                            (new WarehouseService())->updateStockQuantity($record->material->peripheral_type_id);

                            $record->update([
                                'quantity_received' => $qtyReceived,
                                'status' => RestockOrder::STATUS_RECEIVED,
                            ]);
                        });

                        Notification::make()
                            ->title(__('Stock received'))
                            ->success()
                            ->send();
                    }),

                TableAction::make('reviewLink')
                    ->label(__('Review Link'))
                    ->icon('heroicon-o-link')
                    ->color('info')
                    ->visible(fn (RestockOrder $record) => $record->status === RestockOrder::STATUS_PENDING_REVIEW
                        && $record->batch
                        && $this->isBatchRepresentativeOrder($record))
                    ->modalHeading(__('Buyer Review Link'))
                    ->modalContent(fn (RestockOrder $record) => view('filament.modals.restock-review-link', [
                        'batch' => $record->batch,
                    ]))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel(__('Close'))
                    ->extraModalFooterActions(fn (TableAction $action): array => [
                        $action->makeModalAction('copyReviewLink')
                            ->label(__('Copy Link'))
                            ->color('gray')
                            ->action(function (RestockOrder $record) {
                                $this->js('navigator.clipboard.writeText('.json_encode($record->batch->reviewUrl()).')');

                                Notification::make()
                                    ->title(__('Link copied'))
                                    ->success()
                                    ->send();
                            }),
                        $action->makeModalAction('resendReviewEmail')
                            ->label(__('Resend Email'))
                            ->color('warning')
                            ->requiresConfirmation()
                            ->modalHeading(__('Resend review email?'))
                            ->modalDescription(fn (RestockOrder $record) => __('Send a new email with PDF to :email.', [
                                'email' => $record->batch->recipient_email,
                            ]))
                            ->form([
                                Forms\Components\Toggle::make('renew_token')
                                    ->label(__('Generate new review link'))
                                    ->default(fn (RestockOrder $record) => $record->batch->isExpired())
                                    ->helperText(__('Enable if the old link expired or was lost.')),
                            ])
                            ->action(function (RestockOrder $record, array $data) {
                                $batch = $record->batch;

                                if (! $batch?->canResendReviewEmail()) {
                                    return;
                                }

                                try {
                                    app(RestockSuggestionMailService::class)->resendBatchReviewEmail(
                                        $batch,
                                        (bool) ($data['renew_token'] ?? true),
                                    );

                                    Notification::make()
                                        ->title(__('Email resent'))
                                        ->body(__('Sent to :email with an updated review link.', ['email' => $batch->recipient_email]))
                                        ->success()
                                        ->send();
                                } catch (\Exception $e) {
                                    Notification::make()
                                        ->title(__('Failed to resend email'))
                                        ->body($e->getMessage())
                                        ->danger()
                                        ->send();
                                }
                            }),
                    ]),

                ActionGroup::make([
                    TableAction::make('adjustQuantity')
                        ->label(__('Adjust Quantity'))
                        ->icon('heroicon-o-pencil-square')
                        ->color('warning')
                        ->visible(fn (RestockOrder $record) => $record->status !== RestockOrder::STATUS_RECEIVED)
                        ->form([
                            Forms\Components\Placeholder::make('material_info')
                                ->label(__('Material'))
                                ->content(fn (RestockOrder $record) => new \Illuminate\Support\HtmlString(
                                    "<strong>{$record->material->material_name}</strong> (<code>{$record->material->material_code}</code>)"
                                )),
                            TextInput::make('quantity_ordered')
                                ->label(__('New Order Quantity'))
                                ->numeric()
                                ->required()
                                ->minValue(1)
                                ->default(fn (RestockOrder $record) => $record->quantity_ordered),
                            Textarea::make('adjustment_notes')
                                ->label(__('Reason / Notes'))
                                ->placeholder(__('e.g. Supplier delivered partial quantity, vendor out of stock, etc.'))
                                ->rows(2),
                        ])
                        ->action(function (RestockOrder $record, array $data) {
                            $newQty = (int) $data['quantity_ordered'];
                            $notes = !empty($data['adjustment_notes']) ? trim($data['adjustment_notes']) : __('Manual adjustment by user');

                            \App\Services\RestockAdjustmentContext::using(
                                \App\Models\RestockOrderAdjustment::SOURCE_WAREHOUSE,
                                function () use ($record, $newQty) {
                                    $record->update([
                                        'quantity_ordered' => $newQty,
                                    ]);
                                },
                                auth()->user()?->name,
                                $notes
                            );

                            Notification::make()
                                ->title(__('Quantity adjusted successfully'))
                                ->success()
                                ->send();
                        }),

                    TableAction::make('adjustmentHistory')
                        ->label(__('Qty History'))
                        ->icon('heroicon-o-clock')
                        ->modalHeading(__('Quantity Adjustment History'))
                        ->modalContent(fn (RestockOrder $record) => view('filament.modals.restock-adjustment-history', [
                            'adjustments' => $record->adjustments()->latest()->get(),
                        ]))
                        ->modalSubmitAction(false)
                        ->modalCancelActionLabel(__('Close'))
                        ->visible(fn (RestockOrder $record) => $record->adjustments()->exists()),

                    TableAction::make('remove')
                        ->label(__('Remove'))
                        ->icon('heroicon-o-trash')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->modalHeading(__('Remove this item?'))
                        ->visible(fn (RestockOrder $record) => $record->status !== RestockOrder::STATUS_RECEIVED)
                        ->action(fn (RestockOrder $record) => $record->delete()),
                ])
                    ->icon('heroicon-m-ellipsis-vertical')
                    ->tooltip(__('More')),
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

                // 4. Single Combined Add Item Action
                TableAction::make('addItem')
                    ->label(__('Add Item'))
                    ->icon('heroicon-o-plus')
                    ->color('primary')
                    ->modalHeading(__('Add Item to Restock List'))
                    ->modalDescription(__('Select an existing material or enter details for a new material. The material code is auto-generated but fully editable.'))
                    ->form([
                        Select::make('material_id')
                            ->label(__('Select Existing Material (Optional)'))
                            ->options(fn () => Material::all()->mapWithKeys(fn ($m) => [
                                $m->id => "{$m->material_code} — {$m->material_name} (" . ($m->unit ?? 'cái') . ")"
                            ]))
                            ->searchable()
                            ->live()
                            ->afterStateUpdated(function (Forms\Set $set, $state) {
                                if ($state) {
                                    $mat = Material::find($state);
                                    if ($mat) {
                                        $set('material_code', $mat->material_code);
                                        $set('material_name', $mat->material_name);
                                        $set('unit', $mat->unit);
                                        $set('peripheral_type_id', $mat->peripheral_type_id);
                                    }
                                }
                            })
                            ->helperText(__('Select to auto-fill details, or leave empty to enter a new material below.')),

                        TextInput::make('material_code')
                            ->label(__('Material Code / Mã vật tư'))
                            ->default(fn () => Material::generateNextAdHocCode())
                            ->required()
                            ->maxLength(50)
                            ->helperText(__('Auto-generated (IS-XXXX) or edit to enter your custom code.')),

                        TextInput::make('material_name')
                            ->label(__('Item Name / Description'))
                            ->placeholder(__('e.g. Printer Toner HP 85A'))
                            ->required()
                            ->maxLength(255),

                        TextInput::make('unit')
                            ->label(__('Unit / Đơn vị'))
                            ->placeholder(__('Pcs, Box, Roll...'))
                            ->maxLength(50),

                        TextInput::make('quantity_ordered')
                            ->label(__('Quantity to Order'))
                            ->numeric()
                            ->required()
                            ->minValue(1)
                            ->default(1),

                        Select::make('peripheral_type_id')
                            ->label(__('Peripheral Type / Category'))
                            ->options(fn () => \App\Models\PeripheralType::pluck('peripherals_type', 'id'))
                            ->searchable()
                            ->createOptionForm([
                                TextInput::make('peripherals_type')
                                    ->label(__('New Category Name'))
                                    ->required()
                                    ->placeholder(__('e.g. Cables & Adapters')),
                            ])
                            ->createOptionUsing(function (array $data) {
                                $ptName = trim($data['peripherals_type']);
                                $type = \App\Models\PeripheralType::create([
                                    'peripherals_type' => [
                                        'vi' => $ptName,
                                        'en' => $ptName,
                                    ],
                                ]);
                                return $type->id;
                            })
                            ->helperText(__('Select existing category or click "+" to add a new category directly.')),
                    ])
                    ->action(function (array $data) {
                        $material = null;

                        if (!empty($data['material_id'])) {
                            $material = Material::find($data['material_id']);
                        }

                        if (!$material) {
                            $code = trim($data['material_code']);
                            $material = Material::where('material_code', $code)->first();

                            if (!$material) {
                                $peripheralTypeId = $data['peripheral_type_id'] ?? null;
                                if (!$peripheralTypeId) {
                                    $peripheralTypeId = \App\Models\PeripheralType::where('peripherals_type', 'Khác')->value('id')
                                        ?? \App\Models\PeripheralType::first()?->id
                                        ?? 1;
                                }

                                $unit = !empty($data['unit']) ? trim($data['unit']) : 'Cái';

                                $material = Material::create([
                                    'material_code' => $code,
                                    'material_name' => trim($data['material_name']),
                                    'unit' => $unit,
                                    'peripheral_type_id' => $peripheralTypeId,
                                    'current_stock' => 0,
                                    'min_stock' => 0,
                                ]);
                            }
                        }

                        RestockOrder::create([
                            'material_id' => $material->id,
                            'quantity_ordered' => (int) $data['quantity_ordered'],
                            'status' => RestockOrder::STATUS_DRAFT,
                            'user_id' => auth()->id(),
                        ]);

                        Notification::make()
                            ->title(__('Item added to restock list'))
                            ->body(__(':code (:name) — Qty: :qty', [
                                'code' => $material->material_code,
                                'name' => $material->material_name,
                                'qty' => $data['quantity_ordered'],
                            ]))
                            ->success()
                            ->send();
                    }),

                // 5. Send Report Action
                TableAction::make('sendReport')
                    ->label(__('Send for Review'))
                    ->icon('heroicon-o-paper-airplane')
                    ->color('primary')
                    ->form([
                        Forms\Components\Placeholder::make('target_summary')
                            ->label(__('Items to Send'))
                            ->content(function () {
                                $selected = $this->getSelectedTableRecords();
                                $selectedDrafts = $selected ? $selected->filter(fn ($r) => in_array($r->status, [RestockOrder::STATUS_DRAFT, RestockOrder::STATUS_PENDING_REVIEW])) : collect();
                                if ($selectedDrafts->isNotEmpty()) {
                                    return new \Illuminate\Support\HtmlString(
                                        "<div class='p-3 bg-blue-50 text-blue-800 rounded border border-blue-200 dark:bg-blue-950/40 dark:text-blue-200 text-sm'>"
                                        . "<strong>" . __('Sending only :count selected item(s) for review.', ['count' => $selectedDrafts->count()]) . "</strong>"
                                        . "</div>"
                                    );
                                }

                                $allDraftCount = RestockOrder::where('status', RestockOrder::STATUS_DRAFT)->count();
                                return new \Illuminate\Support\HtmlString(
                                    "<div class='p-3 bg-gray-50 text-gray-700 rounded border border-gray-200 dark:bg-gray-800 dark:text-gray-300 text-sm'>"
                                    . __('No items selected. Sending all :count draft item(s).', ['count' => $allDraftCount])
                                    . "</div>"
                                );
                            }),
                        TextInput::make('email')
                            ->label(__('Recipient Email'))
                            ->email()
                            ->required()
                            ->helperText(__('The buyer or manager who will review and adjust quantities.')),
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
                        $selected = $this->getSelectedTableRecords();
                        $selectedDrafts = ($selected && $selected->isNotEmpty())
                            ? $selected->filter(fn ($r) => in_array($r->status, [RestockOrder::STATUS_DRAFT, RestockOrder::STATUS_PENDING_REVIEW]))
                            : collect();

                        $drafts = $selectedDrafts->isNotEmpty()
                            ? $selectedDrafts
                            : RestockOrder::where('status', RestockOrder::STATUS_DRAFT)->get();

                        if ($drafts->isEmpty()) {
                            Notification::make()
                                ->title(__('No draft items to report'))
                                ->warning()
                                ->send();
                            return;
                        }

                        $mailService = app(RestockSuggestionMailService::class);

                        try {
                            $toEmail = trim($data['email']);
                            $ccEmails = [];

                            if (!empty($data['cc_emails'])) {
                                $ccEmails = collect($data['cc_emails'])
                                    ->map(fn($email) => trim($email))
                                    ->filter(fn($email) => filter_var($email, FILTER_VALIDATE_EMAIL))
                                    ->values()
                                    ->all();
                            }

                            DB::transaction(function () use ($drafts, $data, $toEmail, $ccEmails, $mailService) {
                                $batch = RestockBatch::create([
                                    'token' => RestockBatch::generateToken(),
                                    'token_expires_at' => now()->addDays(7),
                                    'user_id' => auth()->id(),
                                    'recipient_email' => $toEmail,
                                    'cc_emails' => $ccEmails ?: null,
                                    'notes' => $data['notes'] ?? null,
                                    'status' => RestockBatch::STATUS_PENDING_REVIEW,
                                    'sent_at' => now(),
                                ]);

                                foreach ($drafts as $order) {
                                    $order->update([
                                        'restock_batch_id' => $batch->id,
                                        'original_quantity_ordered' => $order->original_quantity_ordered ?? $order->quantity_ordered,
                                        'status' => RestockOrder::STATUS_PENDING_REVIEW,
                                        'notes' => $data['notes'] ?? $order->notes,
                                    ]);
                                }

                                $mailService->sendBatchReviewEmail($batch, auth()->user()->name);
                            });

                            if ($selected && $selected->isNotEmpty()) {
                                $this->resetTableSelection();
                            }

                            Notification::make()
                                ->title(__('Report sent for review'))
                                ->body(__('The recipient can adjust quantities via the link in the email. Sent :count item(s).', [
                                    'count' => $drafts->count(),
                                ]))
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
                TableAction::make('confirmAllPending')
                    ->label(__('Mark All Ordered'))
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading(__('Mark all pending items as ordered?'))
                    ->modalDescription(__('Use when the buyer has confirmed the whole list.'))
                    ->visible(fn() => RestockOrder::where('status', RestockOrder::STATUS_PENDING_REVIEW)->exists())
                    ->action(function () {
                        $pending = RestockOrder::where('status', RestockOrder::STATUS_PENDING_REVIEW)->get();

                        if ($pending->isEmpty()) {
                            Notification::make()
                                ->title(__('No pending items to confirm'))
                                ->warning()
                                ->send();

                            return;
                        }

                        $this->confirmPendingOrders($pending);

                        Notification::make()
                            ->title(__('Pending items marked as Ordered'))
                            ->success()
                            ->send();
                    }),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('vendor')
                    ->label(__('Vendor'))
                    ->options(fn () => \App\Models\Vendor::pluck('name', 'id'))
                    ->query(function ($query, array $data) {
                        if (!empty($data['value'])) {
                            $query->whereHas('material.inbounds', function ($q) use ($data) {
                                $q->where('vendor_id', $data['value']);
                            });
                        }
                    }),
                Tables\Filters\SelectFilter::make('status')
                    ->label(__('Status'))
                    ->options([
                        RestockOrder::STATUS_DRAFT => __('Draft'),
                        RestockOrder::STATUS_PENDING_REVIEW => __('Pending Review'),
                        RestockOrder::STATUS_ORDERED => __('Ordered'),
                        RestockOrder::STATUS_CANCELLED => __('Cancelled'),
                    ]),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\BulkAction::make('sendVendorEmail')
                        ->label(__('Send Order to Vendor'))
                        ->icon('heroicon-o-envelope')
                        ->color('warning')
                        ->modalHeading(__('Send Order to Vendor'))
                        ->modalDescription(__('Send purchase order email and mark selected items as Ordered.'))
                        ->form([
                            Forms\Components\Placeholder::make('summary')
                                ->label(__('Selected Items'))
                                ->content(function () {
                                    $records = $this->getSelectedTableRecords();
                                    if (!$records || $records->isEmpty()) {
                                        return new \Illuminate\Support\HtmlString(
                                            "<div class='p-3 bg-amber-50 text-amber-800 rounded border border-amber-200 text-sm'>"
                                            . __('No items selected.')
                                            . "</div>"
                                        );
                                    }

                                    $count = $records->count();
                                    $names = $records->map(fn ($r) => htmlspecialchars($r->material->material_name ?? '—') . " ({$r->quantity_ordered} " . htmlspecialchars($r->material->unit ?? '') . ")")->take(5)->implode(', ');
                                    if ($count > 5) {
                                        $names .= ' ' . __('and :count more...', ['count' => $count - 5]);
                                    }

                                    return new \Illuminate\Support\HtmlString(
                                        "<div class='p-3 bg-gray-50 text-gray-800 rounded border border-gray-200 dark:bg-gray-800 dark:border-gray-700 dark:text-gray-200 text-sm'>"
                                        . "<div><strong>" . __('You have selected :count item(s) to order:', ['count' => $count]) . "</strong></div>"
                                        . "<div class='mt-1 text-xs text-gray-600 dark:text-gray-400'>{$names}</div>"
                                        . "</div>"
                                    );
                                }),
                            Select::make('vendor_id')
                                ->label(__('Vendor (Optional)'))
                                ->options(\App\Models\Vendor::pluck('name', 'id'))
                                ->searchable()
                                ->live()
                                ->afterStateUpdated(function ($state, Forms\Set $set) {
                                    if ($state) {
                                        $vendor = \App\Models\Vendor::find($state);
                                        if ($vendor && $vendor->email) {
                                            $set('vendor_email', $vendor->email);
                                        }
                                    }
                                }),
                            TextInput::make('vendor_email')
                                ->label(__('Vendor Email'))
                                ->email()
                                ->helperText(__('Select vendor above or enter email. Leave empty to auto-detect vendor from history.')),
                            TagsInput::make('cc_emails')
                                ->label(__('CC Emails'))
                                ->placeholder(__('Add email...'))
                                ->separator(',')
                                ->splitKeys(['Tab', ' ', ','])
                                ->nestedRecursiveRules(['email']),
                            Textarea::make('notes')
                                ->label(__('Notes for Vendor'))
                                ->rows(3),
                        ])
                        ->action(function ($records, array $data) {
                            $recordsCollection = ($records instanceof \Illuminate\Support\Collection)
                                ? $records
                                : $this->getSelectedTableRecords();

                            $validRecords = $recordsCollection->filter(fn ($r) => in_array($r->status, [
                                RestockOrder::STATUS_DRAFT,
                                RestockOrder::STATUS_PENDING_REVIEW,
                                RestockOrder::STATUS_ORDERED,
                            ]));

                            if ($validRecords->isEmpty()) {
                                Notification::make()
                                    ->title(__('No valid items selected'))
                                    ->body(__('Please select items that are in Draft, Pending Review, or Ordered status.'))
                                    ->warning()
                                    ->send();
                                return;
                            }

                            try {
                                $this->confirmPendingOrders(
                                    orders: $validRecords,
                                    vendorEmail: !empty($data['vendor_email']) ? trim($data['vendor_email']) : null,
                                    ccEmails: $data['cc_emails'] ?? null,
                                    notes: $data['notes'] ?? null
                                );

                                Notification::make()
                                    ->title(__('Order Confirmed & Sent'))
                                    ->body(__('Order email queued for :count item(s).', [
                                        'count' => $validRecords->count(),
                                    ]))
                                    ->success()
                                    ->send();
                            } catch (\Exception $e) {
                                Notification::make()
                                    ->title(__('Failed to send email'))
                                    ->body($e->getMessage())
                                    ->danger()
                                    ->send();
                            }
                        })
                        ->deselectRecordsAfterCompletion(),

                    Tables\Actions\BulkAction::make('sendSelectedForReview')
                        ->label(__('Send Selected for Review'))
                        ->icon('heroicon-o-paper-airplane')
                        ->color('primary')
                        ->modalHeading(__('Send Selected Items for Review'))
                        ->modalDescription(__('Send review email with adjustment link for selected items only.'))
                        ->form([
                            Forms\Components\Placeholder::make('summary')
                                ->label(__('Selected Items'))
                                ->content(function () {
                                    $records = $this->getSelectedTableRecords();
                                    if (!$records || $records->isEmpty()) {
                                        return new \Illuminate\Support\HtmlString(
                                            "<div class='p-3 bg-amber-50 text-amber-800 rounded border border-amber-200 text-sm'>"
                                            . __('No items selected.')
                                            . "</div>"
                                        );
                                    }

                                    $count = $records->count();
                                    $names = $records->map(fn ($r) => htmlspecialchars($r->material->material_name ?? '—') . " ({$r->quantity_ordered} " . htmlspecialchars($r->material->unit ?? '') . ")")->take(5)->implode(', ');
                                    if ($count > 5) {
                                        $names .= ' ' . __('and :count more...', ['count' => $count - 5]);
                                    }

                                    return new \Illuminate\Support\HtmlString(
                                        "<div class='p-3 bg-blue-50 text-blue-800 rounded border border-blue-200 dark:bg-blue-950/40 dark:text-blue-200 text-sm'>"
                                        . "<div><strong>" . __('Sending review email for :count selected item(s):', ['count' => $count]) . "</strong></div>"
                                        . "<div class='mt-1 text-xs text-blue-700 dark:text-blue-300'>{$names}</div>"
                                        . "</div>"
                                    );
                                }),
                            TextInput::make('email')
                                ->label(__('Recipient Email'))
                                ->email()
                                ->required()
                                ->helperText(__('The buyer or manager who will review and adjust quantities.')),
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
                        ->action(function ($records, array $data) {
                            $recordsCollection = ($records instanceof \Illuminate\Support\Collection)
                                ? $records
                                : $this->getSelectedTableRecords();

                            $drafts = $recordsCollection->filter(fn ($r) => in_array($r->status, [RestockOrder::STATUS_DRAFT, RestockOrder::STATUS_PENDING_REVIEW]));

                            if ($drafts->isEmpty()) {
                                $drafts = $recordsCollection;
                            }

                            if ($drafts->isEmpty()) {
                                Notification::make()
                                    ->title(__('No eligible items selected'))
                                    ->body(__('Please select at least one item.'))
                                    ->warning()
                                    ->send();
                                return;
                            }

                            $mailService = app(RestockSuggestionMailService::class);

                            try {
                                $toEmail = trim($data['email']);
                                $ccEmails = [];

                                if (!empty($data['cc_emails'])) {
                                    $ccEmails = collect($data['cc_emails'])
                                        ->map(fn($email) => trim($email))
                                        ->filter(fn($email) => filter_var($email, FILTER_VALIDATE_EMAIL))
                                        ->values()
                                        ->all();
                                }

                                DB::transaction(function () use ($drafts, $data, $toEmail, $ccEmails, $mailService) {
                                    $batch = RestockBatch::create([
                                        'token' => RestockBatch::generateToken(),
                                        'token_expires_at' => now()->addDays(7),
                                        'user_id' => auth()->id(),
                                        'recipient_email' => $toEmail,
                                        'cc_emails' => $ccEmails ?: null,
                                        'notes' => $data['notes'] ?? null,
                                        'status' => RestockBatch::STATUS_PENDING_REVIEW,
                                        'sent_at' => now(),
                                    ]);

                                    foreach ($drafts as $order) {
                                        $order->update([
                                            'restock_batch_id' => $batch->id,
                                            'original_quantity_ordered' => $order->original_quantity_ordered ?? $order->quantity_ordered,
                                            'status' => RestockOrder::STATUS_PENDING_REVIEW,
                                            'notes' => $data['notes'] ?? $order->notes,
                                        ]);
                                    }

                                    $mailService->sendBatchReviewEmail($batch, auth()->user()->name);
                                });

                                Notification::make()
                                    ->title(__('Report sent for review'))
                                    ->body(__('Sent :count item(s) to :email.', [
                                        'count' => $drafts->count(),
                                        'email' => $toEmail,
                                    ]))
                                    ->success()
                                    ->send();
                            } catch (\Exception $e) {
                                Notification::make()
                                    ->title(__('Failed to send report'))
                                    ->body($e->getMessage())
                                    ->danger()
                                    ->send();
                            }
                        })
                        ->deselectRecordsAfterCompletion(),
                    Tables\Actions\BulkAction::make('bulkConfirmReceipt')
                        ->label(__('Bulk Confirm Receipt'))
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->requiresConfirmation()
                        ->form([
                            Forms\Components\Section::make(__('Quantities Received per Item'))
                                ->description(__('Review or adjust actual delivered quantity for each selected item prior to importing into stock.'))
                                ->schema(function () {
                                    $selectedRecords = $this->getSelectedTableRecords();
                                    if (!$selectedRecords || $selectedRecords->isEmpty()) {
                                        return [];
                                    }

                                    $fields = [];
                                    foreach ($selectedRecords as $record) {
                                        if ($record->status !== RestockOrder::STATUS_ORDERED) {
                                            continue;
                                        }

                                        $fields[] = TextInput::make("received_quantities.{$record->id}")
                                            ->label("{$record->material->material_name} ({$record->material->material_code}) — " . __('Ordered') . ": {$record->quantity_ordered} {$record->material->unit}")
                                            ->numeric()
                                            ->required()
                                            ->minValue(0)
                                            ->default($record->quantity_ordered);
                                    }

                                    return $fields;
                                }),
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
                            $receivedQuantities = $data['received_quantities'] ?? [];

                            DB::transaction(function () use ($records, $data, $receivedQuantities) {
                                foreach ($records as $record) {
                                    if ($record->status !== RestockOrder::STATUS_ORDERED)
                                        continue;

                                    $price = !empty($data['unit_price']) ? (float)$data['unit_price'] : 0;
                                    $qtyReceived = isset($receivedQuantities[$record->id]) && is_numeric($receivedQuantities[$record->id])
                                        ? (int) $receivedQuantities[$record->id]
                                        : (int) $record->quantity_ordered;

                                    if ($qtyReceived !== (int) $record->quantity_ordered) {
                                        \App\Services\RestockAdjustmentContext::using(
                                            \App\Models\RestockOrderAdjustment::SOURCE_WAREHOUSE,
                                            function () use ($record, $qtyReceived) {
                                                $record->update([
                                                    'quantity_ordered' => $qtyReceived,
                                                ]);
                                            },
                                            auth()->user()?->name,
                                            __('Adjusted upon bulk stock receipt: received :received vs ordered :ordered', [
                                                'received' => $qtyReceived,
                                                'ordered' => $record->quantity_ordered,
                                            ])
                                        );
                                    }

                                    WarehouseInbound::create([
                                        'peripheral_type_id' => $record->material->peripheral_type_id,
                                        'material_id' => $record->material_id,
                                        'invoice_code' => $data['invoice_code'] ?? null,
                                        'receipt_number' => $data['receipt_number'] ?? null,
                                        'vendor_id' => $data['vendor_id'] ?? null,
                                        'unit' => $record->material->unit,
                                        'quantity' => $qtyReceived,
                                        'total_price' => $qtyReceived * $price,
                                        'warehouse_month' => $data['warehouse_month'],
                                        'warehouse_date' => $data['warehouse_date'] ?? now()->toDateString(),
                                        'notes' => __('Bulk imported from restock order #:id', ['id' => $record->id]),
                                    ]);

                                    (new \App\Services\WarehouseService())->updateStockQuantity($record->material->peripheral_type_id);

                                    $record->update([
                                        'quantity_received' => $qtyReceived,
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

    protected function isBatchRepresentativeOrder(RestockOrder $record): bool
    {
        if (! $record->restock_batch_id) {
            return false;
        }

        return RestockOrder::query()
            ->where('restock_batch_id', $record->restock_batch_id)
            ->orderBy('id')
            ->value('id') === $record->id;
    }

    protected function confirmPendingOrders(\Illuminate\Support\Collection $orders, ?string $vendorEmail = null, ?array $ccEmails = null, ?string $notes = null): void
    {
        $service = app(\App\Services\RestockOrderService::class);
        $service->confirmOrderAndSendVendorMail(
            orders: $orders,
            overrideVendorEmail: $vendorEmail,
            ccEmails: $ccEmails,
            notes: $notes,
            senderName: auth()->user()?->name ?? __('Warehouse Team')
        );
    }
}
