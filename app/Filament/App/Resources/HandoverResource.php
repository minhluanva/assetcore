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
        return __('My Handovers');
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
                return static::applyNeedsSignatureFirstSort($query)->where(function ($q) {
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
                            if (!$asset) return __('N/A');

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
                                $name = $asset->details ?: __('N/A');
                            }

                            return "{$codes} - {$name}";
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
                    ->color(fn(string $state): string => match ($state) {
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
                    ->color(fn($state) => $state ? 'success' : 'warning')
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
                        return __('Waiting for signature');
                    }),
            ])
            ->actions([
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

                Tables\Actions\Action::make('export_pdf')
                    ->label(__('Export PDF (Official)'))
                    ->icon('heroicon-o-document-check')
                    ->color('success')
                    ->url(fn(Handover $record) => route('handovers.preview', $record))
                    ->openUrlInNewTab(),

                // NÃºt KÃ½ nháº­n cho NhÃ¢n viÃªn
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

                        $signature = app(\App\Services\SignatureService::class)->storeForUser($user, $signature, ($data['signature_source'] === 'saved') || ($data['save_as_default'] ?? false));

                        // Determine if they are signing as Transferor or Recipient
                        $isTransferor = app(\App\Services\ApprovalService::class)->isUserTurn($record, $user, 'transferor_sign');
                        $isRecipient = app(\App\Services\ApprovalService::class)->isUserTurn($record, $user, 'recipient_sign');

                        if ($isTransferor) {
                            $record->update([
                                'admin_signature' => $signature,
                                'admin_signature_path' => $signature,
                                'admin_signed_at' => now(), // Transferor signature is printed in the Admin/Transferor slot on PDF
                                'transferor_name_snapshot' => $user->name,
                            ]);
                        } else {
                            $record->update([
                                'user_signature' => $signature,
                                'user_signature_path' => $signature,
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
                    ->visible(fn(Handover $record) => app(\App\Services\ApprovalService::class)->isUserTurn($record, auth()->user())),

                // ─── Decline / Reject action ────────────────────────────────────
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
                                ->body(__('The handover has been declined and the asset(s) rolled back to Active. The initiator has been notified.'))
                                ->send();
                        } else {
                            \Filament\Notifications\Notification::make()
                                ->title(__('Could not decline'))
                                ->danger()
                                ->body(__('No pending approval step was found for this handover.'))
                                ->send();
                        }
                    }),
            ])
            ->bulkActions([
                // KhÃ´ng cho phÃ©p bulk delete
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function scopeNeedsCurrentUserSignature(Builder $query): Builder
    {
        $user = auth()->user();

        if (!$user) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereHas('approvalRequest', function (Builder $approvalQuery) use ($user) {
            $approvalQuery
                ->where('status', 'pending')
                ->whereHas('currentStep', function (Builder $stepQuery) use ($user) {
                    $stepQuery->where(function (Builder $stepConditions) use ($user) {
                        $stepConditions
                            ->where('user_id', $user->id)
                            ->orWhere(function (Builder $recipientQuery) use ($user) {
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
    }

    public static function applyNeedsSignatureFirstSort(Builder $query): Builder
    {
        $user = auth()->user();

        if (!$user) {
            return $query;
        }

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
                    or (approval_steps.dynamic_role = 'recipient' and ((handovers.type = 'Inbound' and handovers.admin_id = ?) or (handovers.type != 'Inbound' and handovers.user_id = ?)))
                    or (approval_steps.dynamic_role = 'transferor' and ((handovers.type = 'Outbound' and handovers.admin_id = ?) or (handovers.type != 'Outbound' and handovers.transferor_id = ?)))
                  )
            ) then 0 else 1 end
        ", [Handover::class, $user->id, $user->id, $user->id, $user->id, $user->id]);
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


