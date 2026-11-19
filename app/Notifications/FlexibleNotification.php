<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class FlexibleNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;
    public array $backoff = [30, 60, 120];
    public int $timeout = 120;

    public $data;

    public function __construct(array $data)
    {
        $this->data = array_merge([
            'title' => 'AssetCore Notification',
            'message' => '',
            'actionUrl' => url('/'),
            'actionLabel' => 'View Details',
            'type' => 'info',
            'attachments' => [],
            'attachmentData' => [],
            'cc' => [],
        ], $data);

        $this->data['attachmentData'] = array_map(
            fn (array $attachment) => $this->normalizeAttachmentData($attachment),
            $this->data['attachmentData']
        );
    }

    public function via(object $notifiable): array
    {
        return $this->data['via'] ?? ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject($this->data['title'])
            ->greeting($this->data['title'])
            ->line($this->data['message'])
            ->action($this->data['actionLabel'], $this->data['actionUrl'])
            ->line(__('Thank you for using AssetCore!'));

        if ($this->data['type'] === 'warning') {
            $mail->error();
        }

        $cc = $this->normalizeRecipients($this->data['cc'] ?? []);
        if ($cc !== []) {
            $mail->cc($cc);
        }

        foreach ($this->data['attachments'] as $attachment) {
            $mail->attach($attachment);
        }

        foreach ($this->data['attachmentData'] as $attachment) {
            $mail->attachData(
                base64_decode($attachment['data'], true) ?: '',
                $attachment['name'],
                $attachment['options'] ?? ['mime' => 'application/pdf']
            );
        }

        return $mail;
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => $this->data['title'],
            'message' => $this->data['message'],
            'actionUrl' => $this->data['actionUrl'],
            'type' => $this->data['type'],
        ];
    }

    protected function normalizeAttachmentData(array $attachment): array
    {
        return [
            'data' => base64_encode($attachment['data'] ?? ''),
            'name' => $attachment['name'] ?? 'attachment.pdf',
            'options' => $attachment['options'] ?? ['mime' => 'application/pdf'],
        ];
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
