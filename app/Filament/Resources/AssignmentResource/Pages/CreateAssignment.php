<?php

namespace App\Filament\Resources\AssignmentResource\Pages;

use App\Filament\App\Resources\AssignmentResource\Actions\ManageApprovalAction;
use App\Helpers\StatusSynchronizationHelper;
use App\Mail\AssetAssignmentNotification;
use App\Models\Assignment;
use App\Filament\Resources\AssignmentResource;
use App\Models\AssignmentStatus;
use App\Models\User;
use Filament\Notifications\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class CreateAssignment extends CreateRecord
{
    protected static string $resource = AssignmentResource::class;

    protected function handleRecordCreation(array $data): \Illuminate\Database\Eloquent\Model
    {
        Log::info("Data received in handleRecordCreation:", $data);

        if (isset($data['asset_id']) && is_array($data['asset_id'])) {
            return $this->handleMultipleAssignmentsCreation($data);
        }

        return $this->handleSingleAssignmentCreation($data);
    }

    protected function handleMultipleAssignmentsCreation(array $data): Assignment
    {
        $createdAssignments = [];

        DB::transaction(function () use ($data, &$createdAssignments) {
            foreach ($data['asset_id'] as $assetId) {
                $assignmentData = $data;
                $assignmentData['asset_id'] = $assetId;
                $assignment = $this->createSingleAssignment($assignmentData);
                $createdAssignments[] = $assignment;

                // Send notification for each asset
                $this->notifyReceivingEmployee($assignment);
            }
        });

        return end($createdAssignments);
    }

    protected function handleSingleAssignmentCreation(array $data): Assignment
    {
        return DB::transaction(function () use ($data): Assignment {
            $assignment = $this->createSingleAssignment($data);
            $this->notifyReceivingEmployee($assignment);
            return $assignment;
        });
    }

    protected function createSingleAssignment(array $data): Assignment
    {
        $assignment = Assignment::create([
            'asset_id' => $data['asset_id'],
            'employee_id' => $data['manv'],
            'assignment_status' => 1, // Default to 1 (Active) as we removed the field from the form
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'],
        ]);

        // Cập nhật trạng thái của Máy (Asset Status) theo lựa chọn trên Form
        if ($assignment->asset && isset($data['asset_status'])) {
            $assignment->asset->update([
                'asset_status' => $data['asset_status']
            ]);
        }

        return $assignment;
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }

    protected function notifyReceivingEmployee(Assignment $assignment): void
    {
        try {
            // Find the receiving user using the employee_id (manv)
            $user = User::where('manv', $assignment->employee_id)->first();

            if (!$user) {
                Log::warning('Could not find user for notification', [
                    'employee_id' => $assignment->employee_id,
                    'assignment_id' => $assignment->id
                ]);
                return;
            }

            // Create and send database notification
            Notification::make()
                ->title(__('New Asset Assignment'))
                ->icon('heroicon-o-clipboard-document-check')
                ->info()
                ->body(Str::markdown(__('Asset **:asset** has been assigned to you.', ['asset' => $assignment->asset?->asset_code ?? __('Unknown Asset')])))
                ->actions([
                    Action::make('view')
                        ->button()
                        ->url(route('filament.app.resources.assignments.view', ['record' => $assignment]))
                        ->label(__('View Assignment')),
                ])
                ->sendToDatabase($user);

            // Send email notification if user has email
            if ($user->email) {
                try {
                    Mail::to($user->email)
                        ->send(new AssetAssignmentNotification($assignment));

                    Log::info('Asset assignment email sent', [
                        'assignment_id' => $assignment->id,
                        'email' => $user->email
                    ]);
                } catch (\Exception $e) {
                    Log::error('Failed to send asset assignment email', [
                        'error' => $e->getMessage(),
                        'assignment_id' => $assignment->id,
                        'email' => $user->email
                    ]);
                }
            } else {
                Log::info('Email notification skipped - no email address found', [
                    'assignment_id' => $assignment->id,
                    'user_id' => $user->id
                ]);
            }

            Log::info('Sent assignment notification', [
                'assignment_id' => $assignment->id,
                'user_id' => $user->id
            ]);
        } catch (\Exception $e) {
            Log::error("Error sending assignment notification: " . $e->getMessage(), [
                'assignment_id' => $assignment->id,
                'trace' => $e->getTraceAsString()
            ]);
        }
    }
}
