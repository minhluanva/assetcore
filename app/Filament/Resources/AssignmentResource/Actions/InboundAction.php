<?php

namespace App\Filament\Resources\AssignmentResource\Actions;

use App\Filament\Support\AssignmentActionVisibility;
use App\Models\Assignment;
use App\Models\AssignmentStatus;
use App\Models\User;
use App\Models\Asset;
use Carbon\Carbon;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Tables\Actions\Action;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class InboundAction
{
    public static function make(): Action
    {
        return Action::make('inbound')
            ->label(__('Inbound (Return)'))
            ->icon('heroicon-o-arrow-down-tray')
            ->color('danger')
            ->requiresConfirmation()
            ->modalHeading(__('Inbound Asset to Warehouse'))
            ->modalDescription(__('This action will recall the asset to the IT warehouse, set it to Inactive, and unassign it from the current employee. An Inbound Handover protocol will be created.'))
            ->visible(fn (Assignment $record) => AssignmentActionVisibility::canInbound($record))
            ->form([
                Textarea::make('reason')
                    ->label(__('Reason / Condition Notes'))
                    ->placeholder(__('e.g., Broken, Employee resigned, etc.'))
                    ->required()
                    ->columnSpanFull(),
            ])
            ->action(function (Assignment $record, array $data) {
                static::handleInbound($record, $data);
            });
    }

    protected static function handleInbound(Assignment $record, array $data)
    {
        DB::beginTransaction();

        try {
            $fromUser = $record->user;
            $fromUserName = $fromUser ? $fromUser->name : __('Unknown');
            $reason = $data['reason'] ?? __('No reason provided');

            $inactiveStatus = AssignmentStatus::findByEnglishName('Inactive');

            // 1. End the current assignment
            $record->update([
                'assignment_status' => $inactiveStatus->id,
                'end_date' => now(),
            ]);

            // 2. Create Handover (Inbound) attached to the current assignment
            // Transferor = Employee, Recipient = Admin
            $handoverService = app(\App\Services\HandoverService::class);
            $handoverService->createHandover(
                null, // Recipient is IT (Admin), we don't strictly need user_id here as Admin signs it
                'Inbound',
                "Thu hồi về kho IT từ {$fromUserName}. Lý do: {$reason}",
                [$record->id],
                null,
                $fromUser ? $fromUser->id : null // transferor_id = Employee
            );

            // 3. Create a NEW empty assignment for the Warehouse so it shows as "Không gán cho ai"
            $newAssignment = Assignment::create([
                'asset_id' => $record->asset_id,
                'employee_id' => null, // Unassigned
                'assignment_status' => $inactiveStatus->id,
                'start_date' => now()->format('Y-m-d'),
                'remarks' => __('Returned to IT Warehouse'),
            ]);

            // Sync Asset Status
            \App\Helpers\StatusSynchronizationHelper::syncAssetStatusFromAssignment($newAssignment);

            DB::commit();

            Notification::make()
                ->title(__('Asset Recalled Successfully'))
                ->success()
                ->send();

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Inbound Action Error: ' . $e->getMessage());
            Notification::make()
                ->title(__('Error processing Inbound'))
                ->danger()
                ->send();
            throw $e;
        }
    }
}
