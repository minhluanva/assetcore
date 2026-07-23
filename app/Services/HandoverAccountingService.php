<?php

namespace App\Services;

use App\Models\Handover;
use App\Models\HandoverAccountingLog;
use App\Notifications\FlexibleNotification;
use Illuminate\Support\Facades\Notification;
use Throwable;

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

        try {
            if (! $handover->isFullySigned()) {
                throw new \RuntimeException(__('Handover is not fully signed.'));
            }

            if ($recipientList === []) {
                throw new \RuntimeException(__('Recipient email is required.'));
            }

            $exportService = app(HandoverExportService::class);
            $attachmentData = [[
                'data' => $exportService->exportToPdf($handover),
                'name' => $exportService->filename($handover),
                'options' => ['mime' => 'application/pdf'],
            ]];

            foreach ($recipientList as $recipient) {
                Notification::route('mail', $recipient)
                    ->notify(new FlexibleNotification([
                        'via' => ['mail'],
                        'title' => $subject ?: __('Handover Protocol Completed'),
                        'message' => $note ?: __('A fully signed handover protocol (:id) is attached for Accounting.', ['id' => $handover->id]),
                        'actionLabel' => __('View Handovers'),
                        'actionUrl' => url('/admin/handovers'),
                        'type' => 'success',
                        'attachmentData' => $attachmentData,
                        'cc' => $ccList,
                    ]));
            }

            return $handover->accountingLogs()->create([
                'sent_by' => $sentBy,
                'sent_to' => $sentTo,
                'sent_cc' => $sentCc ?: null,
                'note' => $note,
                'status' => 'sent',
            ]);
        } catch (Throwable $e) {
            return $handover->accountingLogs()->create([
                'sent_by' => $sentBy,
                'sent_to' => $sentTo ?: (is_string($recipients) ? $recipients : implode(', ', $recipients)),
                'sent_cc' => $sentCc ?: (is_string($cc) ? $cc : (is_array($cc) ? implode(', ', $cc) : null)),
                'note' => $note,
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);
        }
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
