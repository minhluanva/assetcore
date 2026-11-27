<?php

namespace App\Services;

use App\Models\Handover;
use App\Models\User;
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
        $signaturePath = null;

        if ($userSignature && $userId) {
            $signingUser = User::find($userId);

            if ($signingUser) {
                $signaturePath = app(SignatureService::class)->storeForUser($signingUser, $userSignature, false);
            }
        }

        $effectiveTransferorId = $transferorId ?? (strtolower($type) === 'outbound' ? Auth::id() : null);
        $transferorName = $effectiveTransferorId ? User::find($effectiveTransferorId)?->name : Auth::user()?->name;

        $recipientName = $userId
            ? User::find($userId)?->name
            : (strtolower($type) === 'inbound' ? (Auth::user()?->name ?? __('IT Warehouse')) : null);

        $handover = Handover::create([
            'user_id' => $userId,
            'transferor_id' => $effectiveTransferorId,
            'admin_id' => Auth::id(),
            'type' => $type,
            'condition_notes' => $conditionNotes,
            'transferor_name_snapshot' => $transferorName,
            'recipient_name_snapshot' => $recipientName,
            'admin_signed_at' => now(),
            'user_signature' => $signaturePath,
            'user_signature_path' => $signaturePath,
            'user_signed_at' => $signaturePath ? now() : null,
        ]);

        $handover->assignments()->attach($assignmentIds);

        app(\App\Services\ApprovalService::class)->initiate($handover);

        return $handover;
    }
}
