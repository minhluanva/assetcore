<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class FlexibleNotification extends Notification implements ShouldQueue
{
    use Queueable;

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
        ], $data);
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

        foreach ($this->data['attachments'] as $attachment) {
            $mail->attach($attachment);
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
}
