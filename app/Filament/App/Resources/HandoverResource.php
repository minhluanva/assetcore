<?php

namespace App\Filament\App\Resources;

use App\Filament\App\Resources\HandoverResource\Pages;
use App\Models\Handover;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class HandoverResource extends Resource
{
    protected static ?string $model = Handover::class;

    protected static ?string $navigationIcon = 'heroicon-o-document-check';

    public static function canAccess(): bool
    {
        return true;
    }

    public static function canViewAny(): bool
    {
        return true;
    }

    public static function canView(\Illuminate\Database\Eloquent\Model $record): bool
    {
        return $record->user_id === Auth::id();
    }


    public static function getNavigationLabel(): string
    {
        return __('My Handovers (Ký nhận)');
    }

    public static function getModelLabel(): string
    {
        return __('Handover Protocol');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Handover Protocol');
    }

    public static function form(Form $form): Form
    {
        return $form->schema([]); // Nhan vien khong dung form nay de tao
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function (Builder $query) {
                return $query->where(function ($q) {
                    $q->where('user_id', Auth::id())
                      ->orWhere('transferor_id', Auth::id());
                })->with(['approvalRequest.currentStep', 'assignments.asset.hardware']);
            })
            ->columns([
                Tables\Columns\TextColumn::make('assets')
                    ->label(__('Handover Assets'))
                    ->getStateUsing(function (Handover $record) {
                        $assets = $record->assignments->map(function ($assignment) {
                            $asset = $assignment->asset;
                            return ($asset->Asset_Code ?? __('N/A')) . ' - ' . ($asset->hardware->specifications ?? __('N/A'));
                        });



                        if ($assets->count() > 2) {
                            $count = $assets->count() - 2;
                            $limited = $assets->take(2)->toArray();
                            $limited[] = "... " . __('and :count more', ['count' => $count]);
                            return $limited;
                        }

                        return $assets->toArray();
                    })
                    ->listWithLineBreaks()
                    ->bulleted()
                    ->wrap(),

                Tables\Columns\TextColumn::make('type')
                    ->label(__('Type'))
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Outbound' => 'success',
                        'Inbound' => 'danger',
                        default => 'primary',
                    }),

                Tables\Columns\TextColumn::make('admin.name')
                    ->label(__('Created by (Admin)'))                                   
                    ->searchable()
                    ->sortable()
                    ->placeholder(__('N/A'))
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('condition_notes')
                    ->label(__('Status'))
                    ->limit(30)
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('admin_signed_at')
                    ->label(__('IT check'))                                                             
                    ->dateTime()
                    ->sortable()
                    ->badge()
                    ->color('success')
                    ->placeholder(__('Not signed yet'))
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('user_signed_at')
                    ->label(__('I confirm'))                 
                    ->dateTime()
                    ->sortable()
                    ->badge()
                    ->color(fn ($state) => $state ? 'success' : 'warning')
                    ->placeholder(__('Not signed yet')),

                Tables\Columns\TextColumn::make('approvalRequest.currentStep.name')
                    ->label(__('Approval Status'))
                    ->getStateUsing(function (Handover $record): string {
                        $request = $record->approvalRequest;
                        if (!$request) return __('No Workflow');
                        
                        if ($request->status === 'approved') {
                            return __('Completed');
                        }
                        
                        if ($request->status === 'rejected') {
                            return __('Rejected');
                        }
                        
                        return __($request->currentStep?->name ?? __('Unknown'));
                    })
                    ->badge()
                    ->color(fn($state) => match($state) {
                        __('Completed') => 'success',
                        __('Rejected') => 'danger',
                        __('No Workflow') => 'gray',
                        default => 'warning',
                    })
                    ->description(function (Handover $record): ?string {
                        $request = $record->approvalRequest;
                        if (!$request || $request->status !== 'pending') return null;
                        return __('Waiting for signature');
                    }),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\Action::make('export_excel')
                    ->label(__('Export Excel'))              
                    ->icon('heroicon-o-document-arrow-down')
                    ->color('info')
                    ->action(function (Handover $record) {
                        $service = new \App\Services\HandoverExportService();
                        $result = $service->exportToExcel($record);

                        if (!$result) {
                            \Filament\Notifications\Notification::make()
                                ->title(__('Sample file does not exist!'))
                                ->body(__('Please ensure the template file `storage/app/templates/transferor.xlsx` has been uploaded.'))
                                ->danger()
                                ->send();
                            return;
                        }

                        return response()->download($result)->deleteFileAfterSend(true);
                    }),
                
                Tables\Actions\Action::make('export_pdf')
                    ->label(__('Export PDF (Official)'))
                    ->icon('heroicon-o-document-check')
                    ->color('success')
                    ->url(fn (Handover $record) => route('handovers.preview', $record))
                    ->openUrlInNewTab(),
                
                // Nút Ký nhận cho Nhân viên
                Tables\Actions\Action::make('sign')
                    ->label(__('I confirm & Sign'))
                    ->icon('heroicon-o-pencil-square')
                    ->color('primary')
                    ->modalWidth('xl')
                    ->closeModalByClickingAway(false)
                    ->closeModalByEscaping(false)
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
                            ->label(__('Your Signature'))
                            ->required()
                            ->hidden(fn ($get) => $get('signature_source') !== 'draw');

                        $schema[] = \Filament\Forms\Components\FileUpload::make('uploaded_signature')
                            ->label(__('Upload Signature Image'))
                            ->image()
                            ->required()
                            ->hidden(fn ($get) => $get('signature_source') !== 'upload');

                        $schema[] = \Filament\Forms\Components\Toggle::make('save_as_default')
                            ->label(__('Save as default signature'))
                            ->hidden(fn ($get) => $get('signature_source') === 'saved');

                        return $schema;
                    })
                    ->modalHeading(__('I confirm Handover Protocol'))
                    ->modalDescription(__('Please provide your handwritten signature to confirm receipt/return of these assets.'))
                    ->modalSubmitActionLabel(__('Sign & Confirm'))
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

                        // Determine if they are signing as Transferor or Recipient
                        $isTransferor = app(\App\Services\ApprovalService::class)->isUserTurn($record, $user, 'transferor_sign');
                        $isRecipient = app(\App\Services\ApprovalService::class)->isUserTurn($record, $user, 'recipient_sign');

                        if ($isTransferor) {
                            $record->update([
                                'admin_signature' => $signature,
                                'admin_signed_at' => now(), // Transferor signature is printed in the Admin/Transferor slot on PDF
                                'transferor_name_snapshot' => $user->name,
                            ]);
                        } else {
                            $record->update([
                                'user_signature' => $signature,
                                'user_signed_at' => now(),
                                'recipient_name_snapshot' => $user->name,
                            ]);
                        }

                        app(\App\Services\ApprovalService::class)->approve($record, $user, ['signature' => $signature]);

                        \Filament\Notifications\Notification::make()
                            ->title(__('Handover Signed'))
                            ->success()
                            ->body(__('Your digital signature has been recorded successfully.'))
                            ->send();
                    })
                    ->visible(fn (Handover $record) => app(\App\Services\ApprovalService::class)->isUserTurn($record, auth()->user())),
            ])
            ->bulkActions([
                // Không cho phép bulk delete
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
            'index' => Pages\ListHandovers::route('/'),
        ];
    }
}
