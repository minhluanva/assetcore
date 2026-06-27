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
            // Form có thể bỏ qua vì Admin thường tạo từ phần Assignment
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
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
                            $spec = $asset->details; // details already combines hardware/software/peripherals specs in Asset model
            
                            $codes = $isCode ? "{$assetCode} / {$isCode}" : $assetCode;

                            $html = "<div><div class='font-medium text-sm'>{$codes}</div>";
                            if ($spec) {
                                $html .= "<div class='text-xs text-gray-500 leading-tight'>" . \Illuminate\Support\Str::limit($spec, 30) . "</div>";
                            }
                            $html .= "</div>";

                            return new \Illuminate\Support\HtmlString($html);
                        })->toArray();


                    })
                    ->html()
                    ->listWithLineBreaks(),
                Tables\Columns\TextColumn::make('transferor_name_snapshot')
                    ->label(__('Handed over by'))
                    ->searchable()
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
                    ->searchable()
                    ->sortable()
                    ->placeholder(__('N/A')),
                Tables\Columns\TextColumn::make('condition_notes')
                    ->label(__('Notes'))
                    ->limit(20),

                Tables\Columns\TextColumn::make('user_signed_at')
                    ->label(__('User Signed At'))
                    ->dateTime()
                    ->sortable()
                    ->badge()
                    ->color(fn($state) => $state ? 'success' : 'danger')
                    ->placeholder(__('Not signed yet')),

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

                            if ($data['save_as_default'] ?? false) {
                                $user->update(['default_signature' => $signature]);
                            }

                            $record->update([
                                'manager_signature' => $signature,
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

                            if ($data['save_as_default'] ?? false) {
                                $user->update(['default_signature' => $signature]);
                            }

                            $record->update([
                                'internal_control_signature' => $signature,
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
                        ->visible(fn($record) => 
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

                            if ($data['save_as_default'] ?? false) {
                                $user->update(['default_signature' => $signature]);
                            }

                            $isTransferor = app(\App\Services\ApprovalService::class)->isUserTurn($record, $user, 'transferor_sign');

                            if ($isTransferor) {
                                $expectedUser = $record->transferor ?: ($record->admin ?: $user);
                                $record->update([
                                    'admin_signature' => $signature,
                                    'admin_signed_at' => now(),
                                    'transferor_id' => $record->transferor_id ?: $expectedUser->id,
                                    'transferor_name_snapshot' => $record->transferor_name_snapshot ?: $expectedUser->name,
                                ]);
                                $title = __('Signed as Transferor successfully!');
                            } else {
                                $expectedUser = $record->user ?: $user;
                                $record->update([
                                    'user_signature' => $signature,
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

                    Tables\Actions\Action::make('export')
                        ->label(__('Export Excel'))
                        ->icon('heroicon-o-document-arrow-down')
                        ->color('success')
                        ->action(function (Handover $record) {
                            $service = new \App\Services\HandoverExportService();
                            $result = $service->exportToExcel($record);

                            if (!$result) {
                                \Filament\Notifications\Notification::make()
                                    ->title(__('Template file missing!'))
                                    ->body(__('Please ask the administrator to upload the template.'))
                                    ->danger()
                                    ->send();
                                return;
                            }

                            return response()->download($result)->deleteFileAfterSend(true);
                        }),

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
            ->modifyQueryUsing(fn(Builder $query) => $query->with(['assignments.asset.hardware', 'user', 'admin', 'approvalRequest.currentStep']))
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc')
            ->deferLoading();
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
