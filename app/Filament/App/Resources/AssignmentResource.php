<?php

namespace App\Filament\App\Resources;

use App\Filament\App\Resources\AssignmentResource\Pages;
use App\Models\Assignment;
use App\Models\AssignmentStatus;
use App\Models\Handover;
use App\Models\User;
use App\Helpers\StatusSynchronizationHelper;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Actions\ViewAction;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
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
                Tables\Columns\TextColumn::make('asset.factory.name')
                    ->label(__('Factory'))
                    ->badge()
                    ->placeholder(__('N/A')),
                Tables\Columns\TextColumn::make('asset.hardware.hardwareType.hardware_type')
                    ->label(__('Type'))
                    ->badge()
                    ->color('primary')
                    ->placeholder(__('N/A')),
                Tables\Columns\TextColumn::make('asset.hardware.ram')
                    ->label(__('RAM'))
                    ->placeholder(__('N/A'))
                    ->toggleable(isToggledHiddenByDefault: false),
                Tables\Columns\TextColumn::make('storage')
                    ->label(__('Storage'))
                    ->getStateUsing(function ($record) {
                        $cap = $record->asset?->hardware?->storage_capacity;
                        $type = $record->asset?->hardware?->storage_type;
                        $str = trim("{$cap} {$type}");
                        return $str ?: null;
                    })
                    ->placeholder(__('N/A'))
                    ->toggleable(isToggledHiddenByDefault: false),
                Tables\Columns\TextColumn::make('asset.hardware.os')
                    ->label(__('OS'))
                    ->placeholder(__('N/A'))
                    ->toggleable(isToggledHiddenByDefault: false),
                Tables\Columns\TextColumn::make('asset.hardware.specifications')
                    ->label(__('Specifications'))
                    ->limit(30)
                    ->tooltip(fn ($record) => $record->asset?->hardware?->specifications)
                    ->placeholder(__('N/A'))
                    ->toggleable(isToggledHiddenByDefault: false),
                Tables\Columns\TextColumn::make('asset.asset')
                    ->label(__('Asset'))
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->placeholder(__('N/A')),
                Tables\Columns\TextColumn::make('asset.asset_type')
                    ->label(__('Asset Type'))
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->sortable()
                    ->placeholder(__('N/A')),
                Tables\Columns\TextColumn::make('status.assignment_status')
                    ->label(__('Assignment Status'))
                    ->sortable()
                    ->placeholder(__('N/A'))
                    ->badge()
                    ->formatStateUsing(fn(string $state): string => __($state))
                    ->color(fn(string $state): string => match ($state) {
                        'Active' => 'success',
                        'Pending Approval' => 'pending',
                        'Pending Return' => 'warning',
                        'In Transfer' => 'primary',
                        'Transferred' => 'gray',
                        'Declined' => 'danger',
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
                        $record->update([
                            'assignment_status' => 1,
                        ]);

                        $handover = $record->handovers()->latest()->first();

                        if ($handover) {
                            $signature = app(\App\Services\SignatureService::class)->storeForUser(auth()->user(), $data['user_signature'], false);

                            $handover->update([
                                'user_signature' => $signature,
                                'user_signature_path' => $signature,
                                'user_signed_at' => now(),
                                'condition_notes' => $handover->condition_notes . "\n" . __('Employee confirmed receipt with digital signature.'),
                            ]);

                            app(\App\Services\ApprovalService::class)->approve($handover, auth()->user(), ['signature' => $signature]);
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

                        $exportService = new \App\Services\HandoverExportService();

                        \Filament\Notifications\Notification::make()
                            ->title(__('Receipt Confirmed'))
                            ->success()
                            ->body(__('Your digital signature has been saved.'))
                            ->send();

                        return response()->streamDownload(
                            fn() => print ($exportService->exportToPdf($handover)),
                            $exportService->filename($handover),
                            ['Content-Type' => 'application/pdf']
                        );
                    }),
                Tables\Actions\Action::make('download_pdf')
                    ->label(__('Download Protocol'))
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('info')
                    ->visible(fn(Assignment $record) => $record->handovers()->exists())
                    ->action(function (Assignment $record) {
                        $handover = $record->handovers()->latest()->first();
                        $exportService = new \App\Services\HandoverExportService();

                        return response()->streamDownload(
                            fn() => print ($exportService->exportToPdf($handover)),
                            $exportService->filename($handover),
                            ['Content-Type' => 'application/pdf']
                        );
                    }),

                // ─── Transfer Asset (Employee-initiated) ─────────────────────────
                Tables\Actions\Action::make('user_transfer')
                    ->label(__('Transfer Asset'))
                    ->icon('heroicon-o-arrows-right-left')
                    ->color('primary')
                    ->modalWidth('2xl')
                    ->closeModalByClickingAway(false)
                    ->closeModalByEscaping(false)
                    ->modalHeading(__('Transfer Asset to Another Employee'))
                    ->modalDescription(__('You will sign immediately as the party handing over. The recipient and other parties will be notified to countersign.'))
                    ->modalSubmitActionLabel(__('Transfer & Sign'))
                    ->visible(
                        fn(Assignment $record) =>
                        $record->status?->assignment_status === 'Active'
                        && filled($record->asset?->Asset_Code)
                    )
                    ->form(function (Assignment $record) {
                        $user = auth()->user();
                        $asset = $record->asset;

                        $assetLabel = $asset
                            ? ($asset->Asset_Code . ' – ' . ($asset->hardware?->specifications ?? $asset->asset ?? 'N/A'))
                            : 'N/A';

                        $fromLabel = $user->manv
                            ? "{$user->manv} – {$user->name}"
                            : $user->name;

                        return [
                            TextInput::make('asset_display')
                                ->label(__('Asset'))
                                ->default($assetLabel)
                                ->disabled()
                                ->dehydrated(false),

                            TextInput::make('from_employee_display')
                                ->label(__('From'))
                                ->default($fromLabel)
                                ->disabled()
                                ->dehydrated(false),

                            Select::make('employee_id')
                                ->label(__('To Employee'))
                                ->placeholder(__('Search by name or employee ID'))
                                ->searchable()
                                ->required()
                                ->helperText(__('The employee who will receive this asset'))
                                ->getSearchResultsUsing(function (string $search) use ($user): array {
                                    return User::searchByTerm($search)
                                        ->where('id', '!=', $user->id)
                                        ->get()
                                        ->mapWithKeys(fn(User $u) => [
                                            $u->manv => User::toSelectOption($u),
                                        ])
                                        ->toArray();
                                })
                                ->getOptionLabelUsing(function ($value): ?string {
                                    $u = User::where('manv', (string) $value)->first();
                                    if (!$u)
                                        return (string) $value;
                                    return "{$u->manv} – {$u->name}" . ($u->department ? " ({$u->department})" : '');
                                }),

                            Select::make('transfer_type')
                                ->label(__('Transfer Type'))
                                ->options([
                                    'direct' => __('Direct (A → B)'),
                                    'indirect' => __('Via IT Warehouse (A → Warehouse → B)'),
                                ])
                                ->default('direct')
                                ->required(),

                            Textarea::make('reason')
                                ->label(__('Reason for Transfer'))
                                ->placeholder(__('e.g., Department change, Equipment upgrade…'))
                                ->required()
                                ->columnSpanFull(),

                            Radio::make('signature_source')
                                ->label(__('Signature method'))
                                ->options(array_filter([
                                    'saved' => $user->default_signature ? __('Use saved signature') : null,
                                    'draw' => __('Draw directly'),
                                    'upload' => __('Upload from computer'),
                                ]))
                                ->default($user->default_signature ? 'saved' : 'draw')
                                ->reactive(),

                            \App\Forms\Components\SignaturePad::make('drawn_signature')
                                ->label(__('Your Signature'))
                                ->required()
                                ->hidden(fn($get) => $get('signature_source') !== 'draw'),

                            FileUpload::make('uploaded_signature')
                                ->label(__('Upload Signature Image'))
                                ->image()
                                ->required()
                                ->hidden(fn($get) => $get('signature_source') !== 'upload'),

                            Toggle::make('save_as_default')
                                ->label(__('Save as default signature'))
                                ->hidden(fn($get) => $get('signature_source') === 'saved'),
                        ];
                    })
                    ->action(function (Assignment $record, array $data) {
                        DB::beginTransaction();
                        try {
                            $user = auth()->user();
                            $targetUser = User::where('manv', $data['employee_id'])->first();
                            $fromUserName = $user->name;
                            $toUserName = $targetUser?->name ?? __('Unknown');
                            $reason = $data['reason'];

                            // ── Resolve signature ──────────────────────────────
                            if ($data['signature_source'] === 'saved') {
                                $rawSignature = $user->default_signature;
                            } elseif ($data['signature_source'] === 'upload' && !empty($data['uploaded_signature'])) {
                                $item = is_array($data['uploaded_signature']) ? reset($data['uploaded_signature']) : $data['uploaded_signature'];
                                $path = storage_path('app/public/' . $item);
                                $ext = pathinfo($path, PATHINFO_EXTENSION);
                                $rawSignature = 'data:image/' . $ext . ';base64,' . base64_encode(file_get_contents($path));
                            } else {
                                $rawSignature = $data['drawn_signature'];
                            }

                            $saveAsDefault = ($data['signature_source'] === 'saved') || ($data['save_as_default'] ?? false);
                            $signature = app(\App\Services\SignatureService::class)->storeForUser($user, $rawSignature, $saveAsDefault);

                            // ── Update old assignment ───────────────────────────
                            $inactiveStatus = AssignmentStatus::findByEnglishName('Inactive');
                            $activeStatus = AssignmentStatus::findByEnglishName('Active');

                            $record->update([
                                'assignment_status' => $inactiveStatus->id,
                                'end_date' => now(),
                            ]);

                            // ── Create new assignment for recipient ────────────
                            $newAssignment = Assignment::create([
                                'asset_id' => $record->asset_id,
                                'employee_id' => $data['employee_id'],
                                'assignment_status' => $activeStatus->id,
                                'start_date' => now()->format('Y-m-d'),
                            ]);
                            StatusSynchronizationHelper::syncAssetStatusFromAssignment($newAssignment);

                            // ── Create Handover(s) – directly, not via HandoverService,
                            //    so we control transferor_id and admin_id properly ─────
                            $conditionNotes = "Điều chuyển từ {$fromUserName} → {$toUserName}. Lý do: {$reason}";

                            if ($data['transfer_type'] === 'direct') {
                                $handover = Handover::create([
                                    'user_id' => $targetUser?->id,
                                    'transferor_id' => $user->id,
                                    'admin_id' => null,
                                    'type' => 'Transfer',
                                    'condition_notes' => $conditionNotes,
                                    // Employee (Transferor) signs immediately
                                    'admin_signature' => $signature,
                                    'admin_signature_path' => $signature,
                                    'admin_signed_at' => now(),
                                    'transferor_name_snapshot' => $user->name,
                                ]);
                                $handover->assignments()->attach([$newAssignment->id]);
                                app(\App\Services\ApprovalService::class)->initiate($handover);
                                app(\App\Services\ApprovalService::class)->approve($handover, $user, ['signature' => $signature]);

                            } else {
                                // Indirect – two handovers: Inbound + Outbound
                                $inbound = Handover::create([
                                    'user_id' => null,
                                    'transferor_id' => $user->id,
                                    'admin_id' => null,
                                    'type' => 'Inbound',
                                    'condition_notes' => "Thu hồi từ {$fromUserName}. Lý do: {$reason}",
                                    'admin_signature' => $signature,
                                    'admin_signature_path' => $signature,
                                    'admin_signed_at' => now(),
                                    'transferor_name_snapshot' => $user->name,
                                ]);
                                $inbound->assignments()->attach([$record->id]);
                                app(\App\Services\ApprovalService::class)->initiate($inbound);
                                app(\App\Services\ApprovalService::class)->approve($inbound, $user, ['signature' => $signature]);

                                Handover::create([
                                    'user_id' => $targetUser?->id,
                                    'transferor_id' => $user->id,
                                    'admin_id' => null,
                                    'type' => 'Outbound',
                                    'condition_notes' => "Bàn giao cho {$toUserName}. Lý do: {$reason}",
                                ])->assignments()->attach([$newAssignment->id]);
                                // Outbound handover will be initiated separately by IT
                            }

                            DB::commit();

                            \Filament\Notifications\Notification::make()
                                ->title(__('Transfer Initiated'))
                                ->success()
                                ->body(__('The asset transfer has been initiated and your signature recorded. The recipient will be notified to countersign.'))
                                ->send();

                        } catch (\Throwable $e) {
                            DB::rollBack();
                            Log::error('User-initiated Transfer error: ' . $e->getMessage(), ['exception' => $e]);
                            \Filament\Notifications\Notification::make()
                                ->title(__('Transfer Failed'))
                                ->danger()
                                ->body(__('An error occurred. Please try again or contact IT support.'))
                                ->send();
                        }
                    }),

                // ─── Return Asset / Inbound (Employee-initiated) ──────────────
                Tables\Actions\Action::make('user_return')
                    ->label(__('Return Asset'))
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('danger')
                    ->modalWidth('xl')
                    ->closeModalByClickingAway(false)
                    ->closeModalByEscaping(false)
                    ->modalHeading(__('Return Asset to IT'))
                    ->modalDescription(__('You will sign immediately as the party handing back. IT will confirm receipt on their end.'))
                    ->modalSubmitActionLabel(__('Return & Sign'))
                    ->visible(
                        fn(Assignment $record) =>
                        $record->status?->assignment_status === 'Active'
                    )
                    ->form(function (Assignment $record) {
                        $user = auth()->user();
                        $asset = $record->asset;

                        $assetLabel = $asset
                            ? ($asset->Asset_Code . ' – ' . ($asset->hardware?->specifications ?? $asset->asset ?? 'N/A'))
                            : 'N/A';

                        return [
                            TextInput::make('asset_display')
                                ->label(__('Asset Being Returned'))
                                ->default($assetLabel)
                                ->disabled()
                                ->dehydrated(false),

                            Textarea::make('reason')
                                ->label(__('Reason / Condition Notes'))
                                ->placeholder(__('e.g., Resigned, Broken, No longer needed…'))
                                ->required()
                                ->columnSpanFull(),

                            Radio::make('signature_source')
                                ->label(__('Signature method'))
                                ->options(array_filter([
                                    'saved' => $user->default_signature ? __('Use saved signature') : null,
                                    'draw' => __('Draw directly'),
                                    'upload' => __('Upload from computer'),
                                ]))
                                ->default($user->default_signature ? 'saved' : 'draw')
                                ->reactive(),

                            \App\Forms\Components\SignaturePad::make('drawn_signature')
                                ->label(__('Your Signature'))
                                ->required()
                                ->hidden(fn($get) => $get('signature_source') !== 'draw'),

                            FileUpload::make('uploaded_signature')
                                ->label(__('Upload Signature Image'))
                                ->image()
                                ->required()
                                ->hidden(fn($get) => $get('signature_source') !== 'upload'),

                            Toggle::make('save_as_default')
                                ->label(__('Save as default signature'))
                                ->hidden(fn($get) => $get('signature_source') === 'saved'),
                        ];
                    })
                    ->action(function (Assignment $record, array $data) {
                        DB::beginTransaction();
                        try {
                            $user = auth()->user();
                            $fromUserName = $user->name;
                            $reason = $data['reason'];

                            // ── Resolve signature ──────────────────────────────
                            if ($data['signature_source'] === 'saved') {
                                $rawSignature = $user->default_signature;
                            } elseif ($data['signature_source'] === 'upload' && !empty($data['uploaded_signature'])) {
                                $item = is_array($data['uploaded_signature']) ? reset($data['uploaded_signature']) : $data['uploaded_signature'];
                                $path = storage_path('app/public/' . $item);
                                $ext = pathinfo($path, PATHINFO_EXTENSION);
                                $rawSignature = 'data:image/' . $ext . ';base64,' . base64_encode(file_get_contents($path));
                            } else {
                                $rawSignature = $data['drawn_signature'];
                            }

                            $saveAsDefault = ($data['signature_source'] === 'saved') || ($data['save_as_default'] ?? false);
                            $signature = app(\App\Services\SignatureService::class)->storeForUser($user, $rawSignature, $saveAsDefault);

                            // ── Mark assignment Inactive (same as admin InboundAction) ──
                            $inactiveStatus = AssignmentStatus::findByEnglishName('Inactive');

                            $record->update([
                                'assignment_status' => $inactiveStatus->id,
                                'end_date' => now(),
                            ]);

                            // ── Create empty warehouse assignment placeholder ───
                            $newAssignment = Assignment::create([
                                'asset_id' => $record->asset_id,
                                'employee_id' => null,
                                'assignment_status' => $inactiveStatus->id,
                                'start_date' => now()->format('Y-m-d'),
                                'remarks' => __('Returned to IT Warehouse'),
                            ]);
                            StatusSynchronizationHelper::syncAssetStatusFromAssignment($newAssignment);

                            // ── Create Inbound Handover with employee's signature ─
                            $handover = Handover::create([
                                'user_id' => null,
                                'transferor_id' => $user->id,
                                'admin_id' => null,
                                'type' => 'Inbound',
                                'condition_notes' => "Trả về kho IT từ {$fromUserName}. Lý do: {$reason}",
                                // Employee signs as Transferor (stored in admin_signature slot, consistent with existing sign logic)
                                'admin_signature' => $signature,
                                'admin_signature_path' => $signature,
                                'admin_signed_at' => now(),
                                'transferor_name_snapshot' => $user->name,
                            ]);
                            $handover->assignments()->attach([$record->id]);
                            app(\App\Services\ApprovalService::class)->initiate($handover);
                            app(\App\Services\ApprovalService::class)->approve($handover, $user, ['signature' => $signature]);

                            DB::commit();

                            \Filament\Notifications\Notification::make()
                                ->title(__('Return Initiated'))
                                ->success()
                                ->body(__('Your return request has been submitted and your signature recorded. IT will be notified to confirm receipt.'))
                                ->send();

                        } catch (\Throwable $e) {
                            DB::rollBack();
                            Log::error('User-initiated Return error: ' . $e->getMessage(), ['exception' => $e]);
                            \Filament\Notifications\Notification::make()
                                ->title(__('Return Failed'))
                                ->danger()
                                ->body(__('An error occurred. Please try again or contact IT support.'))
                                ->send();
                        }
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
