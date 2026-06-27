<?php

namespace App\Services;

use App\Models\Handover;
use Illuminate\Support\Facades\Auth;

class HandoverService
{
    /**
     * Create a new handover record and attach it to the specified assignments.
     *
     * @param int|null $userId
     * @param string $type
     * @param string $conditionNotes
     * @param array|\Illuminate\Support\Collection $assignmentIds
     * @return Handover
     */
    public function createHandover(?int $userId, string $type, string $conditionNotes, $assignmentIds, ?string $userSignature = null, ?int $transferorId = null): Handover
    {
        $handover = Handover::create([
            'user_id' => $userId,
            'transferor_id' => $transferorId,
            'admin_id' => Auth::id(),
            'type' => $type,
            'condition_notes' => $conditionNotes,
            'admin_signed_at' => now(),
            'user_signature' => $userSignature,
            'user_signed_at' => $userSignature ? now() : null,
        ]);

        $handover->assignments()->attach($assignmentIds);

        // Initiate Sequential Approval Workflow
        app(\App\Services\ApprovalService::class)->initiate($handover);

        return $handover;
    }
}
