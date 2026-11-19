<?php

namespace App\Services;

use App\Models\ApprovalFlow;
use App\Models\ApprovalLog;
use App\Models\ApprovalRequest;
use App\Models\ApprovalStep;
use App\Models\User;
use App\Models\Assignment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use App\Notifications\FlexibleNotification;

class ApprovalService
{
    /**
     * Initiate a workflow for a model.
     */
    public function initiate(Model $model): ?ApprovalRequest
    {
        $flow = ApprovalFlow::where('model_type', get_class($model))
            ->where('is_active', true)
            ->first();

        if (!$flow) {
            return null;
        }

        $firstStep = $flow->steps()->orderBy('sort_order')->first();

        $request = ApprovalRequest::create([
            'approval_flow_id' => $flow->id,
            'approvable_id' => $model->id,
            'approvable_type' => get_class($model),
            'current_step_id' => $firstStep?->id,
            'status' => 'pending',
        ]);

        if ($firstStep) {
            $this->notifyApprovers($model, $firstStep);
        }

        return $request;
    }

    /**
     * Approve the current step.
     */
    public function approve(Model $model, User $user, array $data = []): bool
    {
        $request = ApprovalRequest::where('approvable_id', $model->id)
            ->where('approvable_type', get_class($model))
            ->where('status', 'pending')
            ->first();

        if (!$request || !$request->currentStep) {
            Log::warning("Approval failed: No pending request found for " . get_class($model) . " ID: " . $model->id);
            return false;
        }

        $currentStep = $request->currentStep;
        
        // Check if this step already has a log to prevent duplicate processing
        $existingLog = ApprovalLog::where('approval_request_id', $request->id)
            ->where('approval_step_id', $currentStep->id)
            ->first();
            
        if ($existingLog) {
            Log::info("Step {$currentStep->name} already approved for request {$request->id}");
            return true;
        }

        // Log the approval
        ApprovalLog::create([
            'approval_request_id' => $request->id,
            'approval_step_id' => $currentStep->id,
            'user_id' => $user->id,
            'action' => 'approved',
            'signature' => $data['signature'] ?? null,
            'comments' => $data['comments'] ?? null,
        ]);

        // Find next step
        $nextStep = ApprovalStep::where('approval_flow_id', $request->approval_flow_id)
            ->where('sort_order', '>', $currentStep->sort_order)
            ->orderBy('sort_order')
            ->first();

        if ($nextStep) {
            Log::info("Moving to next step: {$nextStep->name} (Order: {$nextStep->sort_order})");
            $request->update([
                'current_step_id' => $nextStep->id,
            ]);
            $this->notifyApprovers($model, $nextStep);
        } else {
            Log::info("No next step found. Marking request as approved.");
            $request->update([
                'status' => 'approved',
                'current_step_id' => null,
            ]);

            // Final completion logic for Handover
            if ($model instanceof \App\Models\Handover) {
                // Ensure all legacy fields are filled if they weren't already
                $model->notifyCompletion();
            }
        }

        return true;
    }

    /**
     * Reject (decline) the current approval step.
     * Rolls back assignment changes for Handover models.
     */
    public function reject(Model $model, User $user, array $data = []): bool
    {
        $request = ApprovalRequest::where('approvable_id', $model->id)
            ->where('approvable_type', get_class($model))
            ->where('status', 'pending')
            ->first();

        if (!$request || !$request->currentStep) {
            Log::warning("Rejection failed: No pending request for " . get_class($model) . " ID: " . $model->id);
            return false;
        }

        $currentStep = $request->currentStep;

        ApprovalLog::create([
            'approval_request_id' => $request->id,
            'approval_step_id'    => $currentStep->id,
            'user_id'             => $user->id,
            'action'              => 'rejected',
            'comments'            => $data['reason'] ?? null,
        ]);

        $request->update([
            'status'          => 'rejected',
            'current_step_id' => null,
        ]);

        if ($model instanceof \App\Models\Handover) {
            $this->handleHandoverRejection($model, $data['reason'] ?? null, $user);
        }

        return true;
    }

    /**
     * Rollback assignment changes when a Handover is rejected.
     * - Transfer: deactivate new assignment, reactivate old one.
     * - Inbound: reactivate the employee's assignment, remove the warehouse placeholder.
     */
    protected function handleHandoverRejection(\App\Models\Handover $handover, ?string $reason, User $rejector): void
    {
        $inactiveStatus = \App\Models\AssignmentStatus::findByEnglishName('Inactive');
        $activeStatus   = \App\Models\AssignmentStatus::findByEnglishName('Active');

        $handover->loadMissing('assignments');

        foreach ($handover->assignments as $assignment) {
            if ($handover->type === 'Transfer') {
                // Deactivate the new (recipient) assignment
                $assignment->update([
                    'assignment_status' => $inactiveStatus?->id,
                    'end_date'          => now(),
                ]);

                // Restore the previous assignment of the same asset
                $previous = \App\Models\Assignment::where('asset_id', $assignment->asset_id)
                    ->where('id', '<', $assignment->id)
                    ->whereNotNull('employee_id')
                    ->orderByDesc('id')
                    ->first();

                if ($previous && (int) $previous->assignment_status === (int) $inactiveStatus?->id) {
                    $previous->update([
                        'assignment_status' => $activeStatus?->id,
                        'end_date'          => null,
                    ]);
                    \App\Helpers\StatusSynchronizationHelper::syncAssetStatusFromAssignment($previous);
                }

            } elseif ($handover->type === 'Inbound') {
                // Reactivate the employee's original assignment
                $assignment->update([
                    'assignment_status' => $activeStatus?->id,
                    'end_date'          => null,
                ]);

                // Remove the empty warehouse placeholder assignment created during recall
                \App\Models\Assignment::where('asset_id', $assignment->asset_id)
                    ->where('id', '>', $assignment->id)
                    ->whereNull('employee_id')
                    ->orderBy('id')
                    ->first()
                    ?->delete();

                \App\Helpers\StatusSynchronizationHelper::syncAssetStatusFromAssignment($assignment);
            }
        }

        // Notify the initiator (transferor → user → admin, in that priority)
        $notifyUser = $handover->relationLoaded('transferor') ? $handover->transferor : null;
        if (!$notifyUser && $handover->transferor_id) {
            $notifyUser = User::find($handover->transferor_id);
        }
        if (!$notifyUser) {
            $notifyUser = $handover->user ?? $handover->admin;
        }

        if (!$notifyUser || !$notifyUser->email) {
            return;
        }

        $originalLocale = app()->getLocale();

        try {
            app()->setLocale($notifyUser->locale ?? config('app.locale'));

            $notifyUser->notify((new FlexibleNotification([
                'title'       => __('Handover Request Declined'),
                'message'     => __('Your handover protocol (:id) was declined by :name. Reason: :reason', [
                    'id'     => $handover->id,
                    'name'   => $rejector->name,
                    'reason' => $reason ?? __('No reason given'),
                ]),
                'actionLabel' => __('View'),
                'actionUrl'   => url('/user/handovers'),
                'type'        => 'danger',
            ]))->locale(app()->getLocale()));
        } catch (\Throwable $e) {
            Log::error('Failed to notify about handover rejection', [
                'handover_id' => $handover->id,
                'error'       => $e->getMessage(),
            ]);
        } finally {
            app()->setLocale($originalLocale);
        }
    }

    /**
     * Check if it is currently this user's turn to approve a specific step.
     */
    public function isUserTurn(Model $model, User $user, ?string $stepKey = null): bool
    {
        // Try to get from relationship if pre-loaded, otherwise query
        $request = $model->relationLoaded('approvalRequest') 
            ? $model->approvalRequest 
            : ApprovalRequest::where('approvable_id', $model->id)
                ->where('approvable_type', get_class($model))
                ->where('status', 'pending')
                ->first();

        if (!$request || !$request->currentStep || $request->status !== 'pending') {
            return false;
        }

        $step = $request->currentStep;

        // If a specific key is requested, check it
        if ($stepKey && $step->key !== $stepKey) {
            return false;
        }

        // 1. Check Specific User
        if ($step->user_id && $step->user_id == $user->id) {
            return true;
        }

        // 2. Check Static Role
        if ($step->role && $user->hasRole($step->role)) {
            return true;
        }

        // 3. Check Dynamic Role
        if ($step->dynamic_role) {
            $approverId = $this->resolveDynamicRole($model, $step->dynamic_role);
            if ($approverId == $user->id) {
                return true;
            }
            if ($user->hasAnyRole(['admin', 'super_admin'])) {
                return true;
            }
        }

        return false;
    }

    protected function resolveDynamicRole(Model $model, string $role): ?int
    {
        if ($role === 'recipient') {
            if ($model instanceof \App\Models\Handover && $model->type === 'Inbound') {
                return $model->admin_id; // For Inbound, the Recipient is the Admin
            }
            return $model->user_id;
        }

        if ($role === 'transferor') {
            if ($model instanceof \App\Models\Handover && $model->type === 'Outbound') {
                return $model->admin_id; // For Outbound, the Transferor is the Admin
            }

            // Logic to find transferor (previous holder)
            if (isset($model->transferor_id) && $model->transferor_id) {
                return $model->transferor_id;
            }

            // If not set, try to find from assignments
            if ($model instanceof \App\Models\Handover) {
                 $firstAssignment = $model->assignments()->orderBy('assignments.id', 'asc')->first();
                 if ($firstAssignment) {
                     // Find the assignment immediately BEFORE this one for the same asset
                     $previousAssignment = Assignment::where('asset_id', $firstAssignment->asset_id)
                        ->where('id', '<', $firstAssignment->id)
                        ->orderBy('id', 'desc')
                        ->first();
                    
                     if ($previousAssignment && $previousAssignment->employee_id) {
                         $prevUser = User::where('manv', $previousAssignment->employee_id)->first();
                         if ($prevUser) {
                             return $prevUser->id;
                         }
                     }
                 }
            }
            
            // Fallback to creator/admin if it's an outbound process without a previous holder
            return $model->admin_id;
        }

        return null;
    }

    /**
     * Notify potential approvers for a step.
     */
    protected function notifyApprovers(Model $model, ApprovalStep $step): void
    {
        $usersToNotify = collect();

        if ($step->user_id) {
            $usersToNotify->push(User::find($step->user_id));
        }

        if ($step->role) {
            $usersToNotify = $usersToNotify->merge(User::role($step->role)->get());
        }

        if ($step->dynamic_role) {
            $userId = $this->resolveDynamicRole($model, $step->dynamic_role);
            if ($userId) {
                $usersToNotify->push(User::find($userId));
            }
        }

        $usersToNotify = $usersToNotify->filter()->unique('id');

        Log::info("Found " . $usersToNotify->count() . " users to notify for step: {$step->name}");

        $typeName = method_exists($model, 'getModelLabel') ? $model->getModelLabel() : class_basename($model);

        $originalLocale = app()->getLocale();

        foreach ($usersToNotify as $user) {
            if ($user->email) {
                try {
                    app()->setLocale($user->locale ?? config('app.locale'));
                    
                    $user->notify((new FlexibleNotification([
                        'title' => __('Approval Required'),
                        'message' => __('You have a pending approval step (:step) for :type.', [
                            'step' => __($step->name),
                            'type' => __($typeName),
                        ]),
                        'actionLabel' => __('View & Action'),
                        'actionUrl' => $this->resolveActionUrl($model, $step),
                        'type' => 'warning',
                    ]))->locale(app()->getLocale()));
                    
                    Log::info("Sent approval notification to {$user->email} for step {$step->name}");
                } catch (\Exception $e) {
                    Log::error("Failed to notify user {$user->id} for step {$step->id}: " . $e->getMessage());
                }
            }
        }
        
        app()->setLocale($originalLocale);
    }

    protected function resolveActionUrl(Model $model, ?ApprovalStep $step = null): string
    {
        if ($model instanceof \App\Models\Handover) {
            if ($step && $step->dynamic_role) {
                $role = $step->dynamic_role;

                // Admin signs: Transferor in Outbound (Admin delivers) OR Recipient in Inbound (Admin receives)
                $isAdminRole = ($role === 'transferor' && $model->type === 'Outbound')
                            || ($role === 'recipient'  && $model->type === 'Inbound');

                return $isAdminRole ? url('/admin/handovers') : url('/user/handovers');
            }

            // Managers and Internal Control users should go to the Admin portal
            return url('/admin/handovers');
        }

        return url('/admin');
    }

    /**
     * Get users who need to sign/approve the current step of a model.
     */
    public function getPendingApprovers(Model $model): \Illuminate\Support\Collection
    {
        $request = $model->relationLoaded('approvalRequest')
            ? $model->approvalRequest
            : ApprovalRequest::where('approvable_id', $model->id)
                ->where('approvable_type', get_class($model))
                ->where('status', 'pending')
                ->first();

        if (!$request || !$request->currentStep || $request->status !== 'pending') {
            return collect();
        }

        $step = $request->currentStep;
        $users = collect();

        if ($step->user_id) {
            $users->push(User::find($step->user_id));
        }

        if ($step->role) {
            $users = $users->merge(User::role($step->role)->get());
        }

        if ($step->dynamic_role) {
            $userId = $this->resolveDynamicRole($model, $step->dynamic_role);
            if ($userId) {
                $users->push(User::find($userId));
            }
        }

        return $users->filter()->unique('id');
    }

    /**
     * Send signature reminder emails & notifications to current pending approver(s).
     */
    public function sendReminder(Model $model, ?string $customNote = null): int
    {
        $users = $this->getPendingApprovers($model);
        if ($users->isEmpty()) {
            return 0;
        }

        $request = $model->relationLoaded('approvalRequest')
            ? $model->approvalRequest
            : ApprovalRequest::where('approvable_id', $model->id)
                ->where('approvable_type', get_class($model))
                ->where('status', 'pending')
                ->first();

        $step = $request?->currentStep;
        $typeName = method_exists($model, 'getModelLabel') ? $model->getModelLabel() : class_basename($model);
        $originalLocale = app()->getLocale();
        $sentCount = 0;

        foreach ($users as $user) {
            if ($user->email) {
                try {
                    app()->setLocale($user->locale ?? config('app.locale'));

                    $message = __('Signature Reminder: You have a pending signature required (:step) for :type #:id.', [
                        'step' => __($step?->name ?? ''),
                        'type' => __($typeName),
                        'id'   => $model->id,
                    ]);

                    if ($customNote) {
                        $message .= "\n\n" . __('Note') . ": {$customNote}";
                    }

                    $user->notify((new FlexibleNotification([
                        'title'       => __('Signature Reminder: :type #:id', ['type' => __($typeName), 'id' => $model->id]),
                        'message'     => $message,
                        'actionLabel' => __('Sign Now'),
                        'actionUrl'   => $this->resolveActionUrl($model, $step),
                        'type'        => 'warning',
                    ]))->locale(app()->getLocale()));

                    $sentCount++;
                    Log::info("Sent signature reminder to {$user->email} for " . get_class($model) . " ID: {$model->id}");
                } catch (\Exception $e) {
                    Log::error("Failed to send signature reminder to user {$user->id}: " . $e->getMessage());
                }
            }
        }

        app()->setLocale($originalLocale);

        return $sentCount;
    }
}
