<?php

namespace App\Services;

use App\Models\Handover;
use App\Models\HandoverAccountingLog;
use App\Notifications\FlexibleNotification;
use Illuminate\Support\Facades\Notification;
use Throwable;

use App\Jobs\SendHandoverAccountingMailJob;

class HandoverAccountingService
{
    public function send(
        Handover $handover,
        array|string $recipients,
        ?string $note = null,
        ?int $sentBy = null,
        ?string $subject = null,
        array|string|null $cc = null
    ): HandoverAccountingLog {
        $recipientList = $this->normalizeRecipients($recipients);
        $ccList = $this->normalizeRecipients($cc);
        $sentTo = implode(', ', $recipientList);
        $sentCc = implode(', ', $ccList);

        if (! $handover->isFullySigned()) {
            throw new \RuntimeException(__('Handover is not fully signed.'));
        }

        if ($recipientList === []) {
            throw new \RuntimeException(__('Recipient email is required.'));
        }

        // 1. Create log record synchronously with status = 'pending'
        $log = $handover->accountingLogs()->create([
            'sent_by' => $sentBy,
            'sent_to' => $sentTo,
            'sent_cc' => $sentCc ?: null,
            'note' => $note,
            'status' => 'pending',
        ]);

        // 2. Dispatch background job to process PDF export & email sending
        SendHandoverAccountingMailJob::dispatch($log->id, $subject);

        return $log;
    }

    public function shouldAutoSend(Handover $handover): bool
    {
        $settings = \App\Models\MailSetting::where('is_active', true)->first();

        if (! $settings?->auto_send_handovers_to_accounting || blank($settings->mail_group)) {
            return false;
        }

        if ($handover->accountingLogs()->where('status', 'sent')->exists()) {
            return false;
        }

        $types = $settings->auto_send_types ?: ['Outbound', 'Inbound', 'Transfer'];

        return in_array($handover->type, $types, true);
    }

    public function normalizeRecipients(array|string|null $recipients): array
    {
        if (is_array($recipients)) {
            $recipients = implode(',', $recipients);
        }

        return collect(preg_split('/[,;\s]+/', (string) $recipients))
            ->map(fn (string $recipient) => trim($recipient))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }
}
