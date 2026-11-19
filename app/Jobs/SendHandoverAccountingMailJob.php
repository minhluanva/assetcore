<?php

namespace App\Jobs;

use App\Models\HandoverAccountingLog;
use App\Notifications\FlexibleNotification;
use App\Services\HandoverExportService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Notification;
use Throwable;

class SendHandoverAccountingMailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public array $backoff = [30, 60, 120];
    public int $timeout = 180;

    public function __construct(
        public int $logId,
        public ?string $subject = null,
    ) {}

    public function handle(): void
    {
        $log = HandoverAccountingLog::with('handover')->find($this->logId);

        if (! $log || $log->status === 'sent') {
            return;
        }

        try {
            $handover = $log->handover;

            if (! $handover) {
                throw new \RuntimeException(__('Handover record not found.'));
            }

            if (! $handover->isFullySigned()) {
                throw new \RuntimeException(__('Handover is not fully signed.'));
            }

            $exportService = app(HandoverExportService::class);
            $pdfData = $exportService->exportToPdf($handover);
            $pdfFilename = $exportService->filename($handover);

            $attachmentData = [[
                'data' => $pdfData,
                'name' => $pdfFilename,
                'options' => ['mime' => 'application/pdf'],
            ]];

            $recipients = $this->normalizeRecipients($log->sent_to);
            $ccList = $this->normalizeRecipients($log->sent_cc);

            if ($recipients === []) {
                throw new \RuntimeException(__('Recipient email is required.'));
            }

            foreach ($recipients as $recipient) {
                Notification::route('mail', $recipient)
                    ->notify(new FlexibleNotification([
                        'via' => ['mail'],
                        'title' => $this->subject ?: __('Handover Protocol Completed'),
                        'message' => $log->note ?: __('A fully signed handover protocol (:id) is attached for Accounting.', ['id' => $handover->id]),
                        'actionLabel' => __('View Handovers'),
                        'actionUrl' => url('/admin/handovers'),
                        'type' => 'success',
                        'attachmentData' => $attachmentData,
                        'cc' => $ccList,
                    ]));
            }

            $log->update([
                'status' => 'sent',
                'error_message' => null,
            ]);
        } catch (Throwable $e) {
            $log->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    protected function normalizeRecipients(array|string|null $recipients): array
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
