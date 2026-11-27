<?php

namespace App\Filament\Resources;

use App\Filament\Resources\HandoverResource\Pages;
use App\Models\Handover;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Actions\ActionGroup;
use Illuminate\Database\Eloquent\Builder;
class HandoverResource extends Resource
{
    protected static ?string $model = Handover::class;

    protected static ?string $navigationIcon = 'heroicon-o-document-check';



    public static function getNavigationGroup(): ?string
    {
        return __('Asset Management');
    }

    public static function getModelLabel(): string
    {
        return __('Handover Protocol');
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            // Form cÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬ÃƒÂ¢Ã¢â‚¬Å¾Ã‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â³ thÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¡ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â»ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€šÃ‚Â ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¾Ãƒâ€šÃ‚Â¢ bÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¡ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â»ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â qua vÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬ÃƒÂ¢Ã¢â‚¬Å¾Ã‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ Admin thÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â°ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¡ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â»ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Âng tÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¡ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚ÂºÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¡o tÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¡ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â»ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â« phÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¡ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚ÂºÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â§n Assignment
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with([
                'user',
                'transferor',
                'admin',
                'assignments.asset.hardware',
                'approvalRequest.currentStep',
                'latestAccountingLog',
            ]))
            ->columns([
                Tables\Columns\TextColumn::make('assets')
                    ->label(__('Handover Assets'))
                    ->getStateUsing(function (Handover $record) {
                        return $record->assignments->map(function ($assignment) {
                            $asset = $assignment->asset;
                            if (!$asset)
                                return __('N/A');

                            $assetCode = $asset->Asset_Code ?? __('N/A');
                            $isCode = $asset->hardware?->IS_Code;
                            $codes = $isCode ? "{$assetCode} / {$isCode}" : $assetCode;

                            $name = $asset->hardware?->specifications;
                            if (!$name && $asset->model) {
                                $brandName = $asset->model->brand?->name;
                                $modelName = $asset->model->name;
                                $name = ($brandName && !str_starts_with($modelName, $brandName)) ? "{$brandName} {$modelName}" : $modelName;
                            }
                            if (!$name) {
                                $name = $asset->details;
                            }

                            $html = "<div><div class='font-medium text-sm'>{$codes}</div>";
                            if ($name) {
                                $html .= "<div class='text-xs text-gray-500 leading-tight'>" . \Illuminate\Support\Str::limit($name, 50) . "</div>";
                            }
                            $html .= "</div>";

                            return new \Illuminate\Support\HtmlString($html);
                        })->toArray();


                    })
                    ->html()
                    ->listWithLineBreaks(),
                Tables\Columns\TextColumn::make('transferor_name_snapshot')
                    ->label(__('Handed over by'))
                    ->getStateUsing(fn (Handover $record): string => $record->getDisplayTransferorName())
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->where(function (Builder $q) use ($search) {
                            $q->where('transferor_name_snapshot', 'like', "%{$search}%")
                                ->orWhereHas('transferor', fn (Builder $u) => $u->where('name', 'like', "%{$search}%"))
                                ->orWhereHas('admin', fn (Builder $u) => $u->where('name', 'like', "%{$search}%"));
                        });
                    })
                    ->sortable()
                    ->placeholder(__('N/A')),

                Tables\Columns\TextColumn::make('type')
                    ->label(__('Type'))
                    ->badge()
                    ->color(fn(string $state): string => match ($state) {
                        'Outbound' => 'success',
                        'Inbound' => 'danger',
                        default => 'primary',
                    }),

                Tables\Columns\TextColumn::make('user.name')
                    ->label(__('Received by'))
                    ->getStateUsing(fn (Handover $record): string => $record->getDisplayRecipientName())
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->where(function (Builder $q) use ($search) {
                            $q->where('recipient_name_snapshot', 'like', "%{$search}%")
                                ->orWhereHas('user', fn (Builder $u) => $u->where('name', 'like', "%{$search}%"))
                                ->orWhere(function (Builder $inbound) use ($search) {
                                    $inbound->where('type', 'Inbound')
                                        ->whereHas('admin', fn (Builder $u) => $u->where('name', 'like', "%{$search}%"));
                                });
                        });
                    })
                    ->sortable()
                    ->placeholder(__('N/A')),
                Tables\Columns\TextColumn::make('condition_notes')
                    ->label(__('Notes'))
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->limit(20),

                Tables\Columns\TextColumn::make('user_signed_at')
                    ->label(__('User Signed At'))
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->dateTime()
                    ->sortable()
                    ->badge()
                    ->color(fn($state) => $state ? 'success' : 'danger')
                    ->placeholder(__('Not signed yet')),


                Tables\Columns\TextColumn::make('accounting_status')
                    ->label(__('KT Status'))
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->getStateUsing(fn(Handover $record): string => static::accountingStatusLabel($record))
                    ->badge()
                    ->color(fn(Handover $record): string => static::accountingStatusColor($record))
                    ->description(fn(Handover $record): ?string => static::accountingStatusDescription($record)),

                Tables\Columns\TextColumn::make('approvalRequest.currentStep.name')
                    ->label(__('Approval Status'))
                    ->getStateUsing(function (Handover $record): string {
                        $request = $record->approvalRequest;
                        if (!$request)
                            return __('No Workflow');

                        if ($request->status === 'approved') {
                            return __('Completed');
                        }

                        if ($request->status === 'rejected') {
                            return __('Rejected');
                        }

                        return __($request->currentStep?->name ?? __('Unknown'));
                    })
                    ->badge()
                    ->color(fn($state) => match ($state) {
                        __('Completed') => 'success',
                        __('Rejected') => 'danger',
                        __('No Workflow') => 'gray',
                        default => 'warning',
                    })
                    ->description(function (Handover $record): ?string {
                        $request = $record->approvalRequest;
                        if (!$request || $request->status !== 'pending')
                            return null;

                        // We can calculate step X of Y if we count the flow steps
                        // But for simplicity, we just show the step name
                        return __('Waiting for signature');
                    }),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('type')
                    ->label(__('Type'))
                    ->options([
                        'Outbound' => __('Outbound'),
                        'Inbound' => __('Inbound'),
                    ]),
            ])
            ->actions([
                ActionGroup::make([
                    Tables\Actions\Action::make('sign_manager')
                        ->label(__('Sign as Manager'))
                        ->icon('heroicon-o-pencil-square')
                        ->color('success')
                        ->modalWidth('xl')
                        ->closeModalByClickingAway(false)
                        ->closeModalByEscaping(false)
                        ->visible(fn($record) => app(\App\Services\ApprovalService::class)->isUserTurn($record, auth()->user(), 'manager_sign') && is_null($record->manager_signature))
                        ->form(function () {
                            $user = auth()->user();
                            $schema = [];

                            $schema[] = \Filament\Forms\Components\Radio::make('signature_source')
                                ->label(__('Choose signature method'))
                                ->options(array_filter([
                                    'saved' => $user->default_signature ? __('Use saved signature') : null,
                                    'draw' => __('Draw directly'),
                                    'upload' => __('Upload from computer'),
                                ]))
                                ->default($user->default_signature ? 'saved' : 'draw')
                                ->reactive();

                            $schema[] = \App\Forms\Components\SignaturePad::make('drawn_signature')
                                ->label(__('Draw Signature'))
                                ->required()
                                ->hidden(fn($get) => $get('signature_source') !== 'draw');

                            $schema[] = \Filament\Forms\Components\FileUpload::make('uploaded_signature')
                                ->label(__('Upload Signature Image'))
                                ->image()
                                ->required()
                                ->hidden(fn($get) => $get('signature_source') !== 'upload');

                            $schema[] = \Filament\Forms\Components\Toggle::make('save_as_default')
                                ->label(__('Save as default signature'))
                                ->hidden(fn($get) => $get('signature_source') === 'saved');

                            return $schema;
                        })
                        ->action(function (Handover $record, array $data) {
                            $user = auth()->user();
                            $signature = null;

                            if ($data['signature_source'] === 'saved') {
                                $signature = $user->default_signature;
                            } elseif ($data['signature_source'] === 'upload' && $data['uploaded_signature']) {
                                $uploaded = $data['uploaded_signature'];
                                $item = is_array($uploaded) ? reset($uploaded) : $uploaded;
                                $path = storage_path('app/public/' . $item);
                                $type = pathinfo($path, PATHINFO_EXTENSION);
                                $data_img = file_get_contents($path);
                                $signature = 'data:image/' . $type . ';base64,' . base64_encode($data_img);
                            } else {
                                $signature = $data['drawn_signature'];
                            }

                            $signature = app(\App\Services\SignatureService::class)->storeForUser($user, $signature, ($data['signature_source'] === 'saved') || ($data['save_as_default'] ?? false));

                            $record->update([
                                'manager_signature' => $signature,
                                'manager_signature_path' => $signature,
                                'manager_signed_at' => now(),
                                'manager_id' => $user->id,
                                'manager_name' => $user->name,
                            ]);

                            app(\App\Services\ApprovalService::class)->approve($record, $user, ['signature' => $signature]);

                            \Filament\Notifications\Notification::make()
                                ->title(__('Signed as Manager successfully!'))
                                ->success()
                                ->send();
                        }),

                    Tables\Actions\Action::make('sign_internal_acc')
                        ->label(__('Sign as Internal Control'))
                        ->icon('heroicon-o-pencil-square')
                        ->color('warning')
                        ->modalWidth('xl')
                        ->closeModalByClickingAway(false)
                        ->closeModalByEscaping(false)
                        ->visible(fn($record) => app(\App\Services\ApprovalService::class)->isUserTurn($record, auth()->user(), 'internal_control_sign') && is_null($record->internal_control_signature))
                        ->form(function () {
                            $user = auth()->user();
                            $schema = [];

                            $schema[] = \Filament\Forms\Components\Radio::make('signature_source')
                                ->label(__('Choose signature method'))
                                ->options(array_filter([
                                    'saved' => $user->default_signature ? __('Use saved signature') : null,
                                    'draw' => __('Draw directly'),
                                    'upload' => __('Upload from computer'),
                                ]))
                                ->default($user->default_signature ? 'saved' : 'draw')
                                ->reactive();

                            $schema[] = \App\Forms\Components\SignaturePad::make('drawn_signature')
                                ->label(__('Draw Signature'))
                                ->required()
                                ->hidden(fn($get) => $get('signature_source') !== 'draw');

                            $schema[] = \Filament\Forms\Components\FileUpload::make('uploaded_signature')
                                ->label(__('Upload Signature Image'))
                                ->image()
                                ->required()
                                ->hidden(fn($get) => $get('signature_source') !== 'upload');

                            $schema[] = \Filament\Forms\Components\Toggle::make('save_as_default')
                                ->label(__('Save as default signature'))
                                ->hidden(fn($get) => $get('signature_source') === 'saved');

                            return $schema;
                        })
                        ->action(function (Handover $record, array $data) {
                            $user = auth()->user();
                            $signature = null;

                            if ($data['signature_source'] === 'saved') {
                                $signature = $user->default_signature;
                            } elseif ($data['signature_source'] === 'upload' && $data['uploaded_signature']) {
                                $uploaded = $data['uploaded_signature'];
                                $item = is_array($uploaded) ? reset($uploaded) : $uploaded;
                                $path = storage_path('app/public/' . $item);
                                $type = pathinfo($path, PATHINFO_EXTENSION);
                                $data_img = file_get_contents($path);
                                $signature = 'data:image/' . $type . ';base64,' . base64_encode($data_img);
                            } else {
                                $signature = $data['drawn_signature'];
                            }

                            $signature = app(\App\Services\SignatureService::class)->storeForUser($user, $signature, ($data['signature_source'] === 'saved') || ($data['save_as_default'] ?? false));

                            $record->update([
                                'internal_control_signature' => $signature,
                                'internal_control_signature_path' => $signature,
                                'internal_control_signed_at' => now(),
                                'internal_control_id' => $user->id,
                                'internal_control_name' => $user->name,
                            ]);

                            app(\App\Services\ApprovalService::class)->approve($record, $user, ['signature' => $signature]);

                            \Filament\Notifications\Notification::make()
                                ->title(__('Signed as Internal Control successfully!'))
                                ->success()
                                ->send();
                        }),

                    Tables\Actions\Action::make('sign_as_admin')
                        ->label(fn($record) => app(\App\Services\ApprovalService::class)->isUserTurn($record, auth()->user(), 'transferor_sign') ? __('Sign as Transferor') : __('Sign as Recipient'))
                        ->icon('heroicon-o-pencil-square')
                        ->color('primary')
                        ->modalWidth('xl')
                        ->closeModalByClickingAway(false)
                        ->closeModalByEscaping(false)
                        ->visible(
                            fn($record) =>
                            (app(\App\Services\ApprovalService::class)->isUserTurn($record, auth()->user(), 'transferor_sign') && is_null($record->admin_signature)) ||
                            (app(\App\Services\ApprovalService::class)->isUserTurn($record, auth()->user(), 'recipient_sign') && is_null($record->user_signature))
                        )
                        ->form(function () {
                            $user = auth()->user();
                            $schema = [];

                            $schema[] = \Filament\Forms\Components\Radio::make('signature_source')
                                ->label(__('Choose signature method'))
                                ->options(array_filter([
                                    'saved' => $user->default_signature ? __('Use saved signature') : null,
                                    'draw' => __('Draw directly'),
                                    'upload' => __('Upload from computer'),
                                ]))
                                ->default($user->default_signature ? 'saved' : 'draw')
                                ->reactive();

                            $schema[] = \App\Forms\Components\SignaturePad::make('drawn_signature')
                                ->label(__('Draw Signature'))
                                ->required()
                                ->hidden(fn($get) => $get('signature_source') !== 'draw');

                            $schema[] = \Filament\Forms\Components\FileUpload::make('uploaded_signature')
                                ->label(__('Upload Signature Image'))
                                ->image()
                                ->required()
                                ->hidden(fn($get) => $get('signature_source') !== 'upload');

                            $schema[] = \Filament\Forms\Components\Toggle::make('save_as_default')
                                ->label(__('Save as default signature'))
                                ->hidden(fn($get) => $get('signature_source') === 'saved');

                            return $schema;
                        })
                        ->action(function (Handover $record, array $data) {
                            $user = auth()->user();
                            $signature = null;

                            if ($data['signature_source'] === 'saved') {
                                $signature = $user->default_signature;
                            } elseif ($data['signature_source'] === 'upload' && $data['uploaded_signature']) {
                                $uploaded = $data['uploaded_signature'];
                                $item = is_array($uploaded) ? reset($uploaded) : $uploaded;
                                $path = storage_path('app/public/' . $item);
                                $type = pathinfo($path, PATHINFO_EXTENSION);
                                $data_img = file_get_contents($path);
                                $signature = 'data:image/' . $type . ';base64,' . base64_encode($data_img);
                            } else {
                                $signature = $data['drawn_signature'];
                            }

                            $signature = app(\App\Services\SignatureService::class)->storeForUser($user, $signature, ($data['signature_source'] === 'saved') || ($data['save_as_default'] ?? false));

                            $isTransferor = app(\App\Services\ApprovalService::class)->isUserTurn($record, $user, 'transferor_sign');

                            if ($isTransferor) {
                                $expectedUser = $record->transferor ?: ($record->admin ?: $user);
                                $record->update([
                                    'admin_signature' => $signature,
                                    'admin_signature_path' => $signature,
                                    'admin_signed_at' => now(),
                                    'transferor_id' => $record->transferor_id ?: $expectedUser->id,
                                    'transferor_name_snapshot' => $record->transferor_name_snapshot ?: $expectedUser->name,
                                ]);
                                $title = __('Signed as Transferor successfully!');
                            } else {
                                $expectedUser = $record->user ?: $user;
                                $record->update([
                                    'user_signature' => $signature,
                                    'user_signature_path' => $signature,
                                    'user_signed_at' => now(),
                                    'recipient_name_snapshot' => $record->recipient_name_snapshot ?: $expectedUser->name,
                                ]);
                                $title = __('Signed as Recipient successfully!');
                            }

                            app(\App\Services\ApprovalService::class)->approve($record, $user, ['signature' => $signature]);

                            \Filament\Notifications\Notification::make()
                                ->title($title)
                                ->success()
                                ->send();
                        }),

                    Tables\Actions\Action::make('decline')
                        ->label(__('Decline'))
                        ->icon('heroicon-o-x-circle')
                        ->color('danger')
                        ->modalWidth('md')
                        ->modalHeading(__('Decline this Handover'))
                        ->modalDescription(__('By declining, the related asset(s) will be rolled back to their previous Active state. This action cannot be undone.'))
                        ->modalSubmitActionLabel(__('Confirm Decline'))
                        ->requiresConfirmation(false)
                        ->form([
                            \Filament\Forms\Components\Textarea::make('reason')
                                ->label(__('Reason for declining'))
                                ->placeholder(__('e.g., Asset is damaged, wrong recipient, etc.'))
                                ->required()
                                ->rows(3),
                        ])
                        ->visible(fn(Handover $record) => app(\App\Services\ApprovalService::class)->isUserTurn($record, auth()->user()))
                        ->action(function (Handover $record, array $data) {
                            $success = app(\App\Services\ApprovalService::class)->reject(
                                $record,
                                auth()->user(),
                                ['reason' => $data['reason']]
                            );

                            if ($success) {
                                \Filament\Notifications\Notification::make()
                                    ->title(__('Handover Declined'))
                                    ->warning()
                                    ->body(__('The handover has been declined and the asset(s) rolled back to Active.'))
                                    ->send();
                            } else {
                                \Filament\Notifications\Notification::make()
                                    ->title(__('Could not decline'))
                                    ->danger()
                                    ->body(__('No pending approval step was found for this handover.'))
                                    ->send();
                            }
                        }),

                    Tables\Actions\Action::make('send_reminder')
                        ->label(__('Remind Signer'))
                        ->icon('heroicon-o-paper-airplane')
                        ->color('warning')
                        ->modalHeading(__('Send Signature Reminder'))
                        ->modalDescription(__('Send email and notification reminder to the pending signer(s) for this handover protocol.'))
                        ->modalSubmitActionLabel(__('Send Reminder'))
                        ->visible(fn(Handover $record) => $record->approvalRequest?->status === 'pending')
                        ->form([
                            \Filament\Forms\Components\Textarea::make('custom_note')
                                ->label(__('Custom Note (Optional)'))
                                ->placeholder(__('e.g., Please review and sign as soon as possible for asset assignment.'))
                                ->rows(3),
                        ])
                        ->action(function (Handover $record, array $data) {
                            $sent = app(\App\Services\ApprovalService::class)->sendReminder($record, $data['custom_note'] ?? null);

                            if ($sent > 0) {
                                \Filament\Notifications\Notification::make()
                                    ->title(__('Reminder Sent Successfully'))
                                    ->body(__('Signature reminder email and notification sent to :count signer(s).', ['count' => $sent]))
                                    ->success()
                                    ->send();
                            } else {
                                \Filament\Notifications\Notification::make()
                                    ->title(__('No Pending Signers'))
                                    ->body(__('Could not find any pending signers for this handover protocol.'))
                                    ->warning()
                                    ->send();
                            }
                        }),

                    Tables\Actions\Action::make('accounting_history')
                        ->label(__('Accounting History'))
                        ->icon('heroicon-o-clock')
                        ->color('gray')
                        ->modalHeading(__('Accounting delivery history'))
                        ->modalSubmitAction(false)
                        ->modalCancelActionLabel(__('Close'))
                        ->modalContent(fn(Handover $record) => new \Illuminate\Support\HtmlString(static::accountingHistoryHtml($record))),
                    Tables\Actions\Action::make('export_pdf')
                        ->label(__('Export PDF (Official)'))
                        ->icon('heroicon-o-document-check')
                        ->color('info')
                        ->url(fn(Handover $record) => route('handovers.preview', $record))
                        ->openUrlInNewTab(),

                    Tables\Actions\DeleteAction::make(),
                ])
                    ->icon('heroicon-m-ellipsis-vertical')
                    ->label('')
            ])
            ->modifyQueryUsing(fn(Builder $query) => static::applyNeedsSignatureFirstSort($query)->with([
                'assignments.asset.hardware',
                'assignments.asset.software',
                'assignments.asset.peripherals',
                'user',
                'admin',
                'transferor',
                'approvalRequest.currentStep',
                'latestAccountingLog',
                'accountingLogs.sender',
            ]))
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('send_reminders')
                        ->label(__('Remind Pending Signers'))
                        ->icon('heroicon-o-paper-airplane')
                        ->color('warning')
                        ->modalHeading(__('Send Reminders in Bulk'))
                        ->modalDescription(__('Send email and notification reminders to pending signers for all selected handovers.'))
                        ->modalSubmitActionLabel(__('Send Reminders'))
                        ->form([
                            \Filament\Forms\Components\Textarea::make('custom_note')
                                ->label(__('Custom Note (Optional)'))
                                ->placeholder(__('e.g., Please review and sign your pending handover protocols.'))
                                ->rows(3),
                        ])
                        ->action(function (\Illuminate\Support\Collection $records, array $data) {
                            $approvalService = app(\App\Services\ApprovalService::class);
                            $totalSent = 0;
                            $processedHandovers = 0;

                            foreach ($records as $handover) {
                                if ($handover->approvalRequest?->status === 'pending') {
                                    $sent = $approvalService->sendReminder($handover, $data['custom_note'] ?? null);
                                    if ($sent > 0) {
                                        $totalSent += $sent;
                                        $processedHandovers++;
                                    }
                                }
                            }

                            if ($totalSent > 0) {
                                \Filament\Notifications\Notification::make()
                                    ->title(__('Reminders Sent'))
                                    ->body(__('Sent signature reminders for :handovers handover(s) to :count signer(s).', [
                                        'handovers' => $processedHandovers,
                                        'count' => $totalSent,
                                    ]))
                                    ->success()
                                    ->send();
                            } else {
                                \Filament\Notifications\Notification::make()
                                    ->title(__('No Reminders Sent'))
                                    ->body(__('None of the selected handovers had pending signers.'))
                                    ->warning()
                                    ->send();
                            }
                        }),
                    Tables\Actions\BulkAction::make('send_to_accounting')
                        ->label(__('Send to Accounting'))
                        ->icon('heroicon-o-envelope')
                        ->color('warning')
                        ->disabled(
                            fn(?\Illuminate\Support\Collection $records = null) =>
                            $records ? $records->contains(fn($record) => !$record->isFullySigned()) : false
                        )
                        ->form(function () {
                            $settings = \App\Models\MailSetting::where('is_active', true)->first();

                            return [
                                \Filament\Forms\Components\TextInput::make('recipients')
                                    ->label(__('Recipients'))
                                    ->default($settings?->mail_group)
                                    ->placeholder('accounting@example.com')
                                    ->required(),
                                \Filament\Forms\Components\TextInput::make('cc')
                                    ->label(__('CC'))
                                    ->default($settings?->accounting_cc)
                                    ->placeholder('manager@example.com; audit@example.com'),
                                \Filament\Forms\Components\TextInput::make('subject')
                                    ->label(__('Subject'))
                                    ->default(__('Handover protocols for Accounting'))
                                    ->required(),
                                \Filament\Forms\Components\Textarea::make('message')
                                    ->label(__('Message'))
                                    ->default(__('Please find the signed handover protocols attached.'))
                                    ->rows(4)
                                    ->required(),
                            ];
                        })
                        ->action(function (\Illuminate\Support\Collection $records, array $data) {
                            $notReady = $records->filter(fn(Handover $handover) => !$handover->isFullySigned());

                            if ($notReady->isNotEmpty()) {
                                \Filament\Notifications\Notification::make()
                                    ->title(__('Some selected handovers are not fully signed.'))
                                    ->body(__('Please select only fully signed handovers before sending to Accounting.'))
                                    ->danger()
                                    ->send();
                                return;
                            }

                            $accountingService = app(\App\Services\HandoverAccountingService::class);
                            $sent = 0;
                            $failed = 0;

                            foreach ($records as $handover) {
                                $accountingService->send(
                                    handover: $handover,
                                    recipients: $data['recipients'],
                                    note: $data['message'],
                                    sentBy: auth()->id(),
                                    subject: $data['subject'],
                                    cc: $data['cc'] ?? null,
                                );
                            }

                            \Filament\Notifications\Notification::make()
                                ->title(__('Email delivery queued'))
                                ->body(__('Email requests for :count handovers queued for processing. The system will send them in the background.', ['count' => $records->count()]))
                                ->info()
                                ->send();
                        }),
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc')
            ->deferLoading();
    }

    public static function scopeNeedsCurrentUserSignature(Builder $query): Builder
    {
        $user = auth()->user();

        if (!$user) {
            return $query->whereRaw('1 = 0');
        }

        $roleNames = $user->getRoleNames()->all();
        $isAdmin = $user->hasAnyRole(['admin', 'super_admin']);

        return $query->whereHas('approvalRequest', function (Builder $approvalQuery) use ($user, $roleNames, $isAdmin) {
            $approvalQuery
                ->where('status', 'pending')
                ->whereHas('currentStep', function (Builder $stepQuery) use ($user, $roleNames, $isAdmin) {
                    $stepQuery->where(function (Builder $stepConditions) use ($user, $roleNames, $isAdmin) {
                        $stepConditions
                            ->where('user_id', $user->id)
                            ->when(!empty($roleNames), fn(Builder $q) => $q->orWhereIn('role', $roleNames))
                            ->orWhere(function (Builder $dynamicQuery) use ($user, $isAdmin) {
                                $dynamicQuery
                                    ->whereNotNull('dynamic_role')
                                    ->where(function (Builder $roleQuery) use ($user, $isAdmin) {
                                        if ($isAdmin) {
                                            $roleQuery->whereIn('dynamic_role', ['recipient', 'transferor']);
                                            return;
                                        }

                                        $roleQuery
                                            ->where(function (Builder $recipientQuery) use ($user) {
                                                $recipientQuery
                                                    ->where('dynamic_role', 'recipient')
                                                    ->where(function (Builder $handoverQuery) use ($user) {
                                                        $handoverQuery
                                                            ->where(function (Builder $q) use ($user) {
                                                                $q->where('handovers.type', 'Inbound')
                                                                    ->where('handovers.admin_id', $user->id);
                                                            })
                                                            ->orWhere(function (Builder $q) use ($user) {
                                                                $q->where('handovers.type', '!=', 'Inbound')
                                                                    ->where('handovers.user_id', $user->id);
                                                            });
                                                    });
                                            })
                                            ->orWhere(function (Builder $transferorQuery) use ($user) {
                                                $transferorQuery
                                                    ->where('dynamic_role', 'transferor')
                                                    ->where(function (Builder $handoverQuery) use ($user) {
                                                        $handoverQuery
                                                            ->where(function (Builder $q) use ($user) {
                                                                $q->where('handovers.type', 'Outbound')
                                                                    ->where('handovers.admin_id', $user->id);
                                                            })
                                                            ->orWhere(function (Builder $q) use ($user) {
                                                                $q->where('handovers.type', '!=', 'Outbound')
                                                                    ->where('handovers.transferor_id', $user->id);
                                                            });
                                                    });
                                            });
                                    });
                            });
                    });
                });
        });
    }

    public static function applyNeedsSignatureFirstSort(Builder $query): Builder
    {
        $user = auth()->user();

        if (!$user) {
            return $query;
        }

        $roleNames = $user->getRoleNames()->all();
        $rolePlaceholders = implode(',', array_fill(0, count($roleNames), '?'));
        $roleSql = $roleNames ? "or approval_steps.role in ({$rolePlaceholders})" : '';
        $bindings = array_merge([Handover::class, $user->id], $roleNames);

        return $query->orderByRaw("
            case when exists (
                select 1
                from approval_requests
                inner join approval_steps on approval_steps.id = approval_requests.current_step_id
                where approval_requests.approvable_id = handovers.id
                  and approval_requests.approvable_type = ?
                  and approval_requests.status = 'pending'
                  and (
                    approval_steps.user_id = ?
                    {$roleSql}
                  )
            ) then 0 else 1 end
        ", $bindings);
    }

    public static function scopeAccountingUnsent(Builder $query): Builder
    {
        return $query
            ->whereNotNull('user_signed_at')
            ->whereNotNull('admin_signed_at')
            ->whereNotNull('manager_signed_at')
            ->whereNotNull('internal_control_signed_at')
            ->whereDoesntHave('accountingLogs', fn(Builder $logQuery) => $logQuery->where('status', 'sent'))
            ->whereDoesntHave('latestAccountingLog', fn(Builder $logQuery) => $logQuery->where('status', 'failed'));
    }

    public static function scopeAccountingSent(Builder $query): Builder
    {
        return $query->whereHas('accountingLogs', fn(Builder $logQuery) => $logQuery->where('status', 'sent'));
    }

    public static function scopeAccountingFailed(Builder $query): Builder
    {
        return $query->whereHas('latestAccountingLog', fn(Builder $logQuery) => $logQuery->where('status', 'failed'));
    }

    protected static function accountingStatusLabel(Handover $record): string
    {
        $latestLog = $record->latestAccountingLog;

        if (!$latestLog) {
            return __('Not sent');
        }

        return match ($latestLog->status) {
            'sent' => __('Sent'),
            'pending' => __('Queued'),
            default => __('Failed'),
        };
    }

    protected static function accountingStatusColor(Handover $record): string
    {
        $latestLog = $record->latestAccountingLog;

        if (!$latestLog) {
            return 'gray';
        }

        return match ($latestLog->status) {
            'sent' => 'success',
            'pending' => 'warning',
            default => 'danger',
        };
    }

    protected static function accountingStatusDescription(Handover $record): ?string
    {
        $latestLog = $record->latestAccountingLog;

        if (!$latestLog) {
            return $record->isFullySigned() ? __('Ready to send') : __('Waiting for signatures');
        }

        if ($latestLog->status === 'pending') {
            return __('Processing in background...');
        }

        return $latestLog->created_at?->format('d/m/Y H:i');
    }

    protected static function accountingHistoryHtml(Handover $record): string
    {
        $logs = $record->accountingLogs()->with('sender')->latest()->get();

        if ($logs->isEmpty()) {
            return '<div class="text-sm text-gray-500">' . e(__('No accounting delivery history yet.')) . '</div>';
        }

        return $logs->map(function ($log) {
            $statusClass = $log->status === 'sent' ? 'text-green-600' : 'text-red-600';
            $sender = $log->sender?->name ?: __('System');
            $error = $log->error_message ? '<div class="mt-1 text-xs text-red-600">' . e($log->error_message) . '</div>' : '';
            $cc = $log->sent_cc ? '<div><strong>CC:</strong> ' . e($log->sent_cc) . '</div>' : '';
            $note = $log->note ? '<div class="mt-1 text-xs text-gray-600">' . nl2br(e($log->note)) . '</div>' : '';

            return '<div class="border-b border-gray-200 py-3">'
                . '<div class="flex items-center justify-between gap-3">'
                . '<strong class="' . $statusClass . '">' . e(__(ucfirst($log->status))) . '</strong>'
                . '<span class="text-xs text-gray-500">' . e($log->created_at?->format('d/m/Y H:i')) . '</span>'
                . '</div>'
                . '<div><strong>' . e(__('By')) . ':</strong> ' . e($sender) . '</div>'
                . '<div><strong>' . e(__('To')) . ':</strong> ' . e($log->sent_to) . '</div>'
                . $cc
                . $note
                . $error
                . '</div>';
        })->implode('');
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
            'index' => Pages\ListHandovers::route('/'),
        ];
    }
}


