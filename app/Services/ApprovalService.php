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
                $approverId = $this->resolveDynamicRole($model, $step->dynamic_role);
                $approver = User::find($approverId);
                
                if ($approver && ($approver->hasAnyRole(['admin', 'super_admin']) || $approver->id === $model->admin_id)) {
                    return url('/admin/handovers');
                }
                
                // Dynamic roles (transferor, recipient) belong to normal employees, send them to the User App
                return url('/app/handovers');
            }
            
            // Managers and Internal Control users should go to the Admin portal
            return url('/admin/handovers'); 
        }

        return url('/admin');
    }
}
