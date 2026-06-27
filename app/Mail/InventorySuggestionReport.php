<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class InventorySuggestionReport extends Mailable
{
    use Queueable, SerializesModels;

    public $suggestions;
    public $notes;
    public $userName;

    /**
     * Create a new message instance.
     */
    public function __construct(array $suggestions, ?string $notes = null, ?string $userName = null)
    {
        $this->suggestions = $suggestions;
        $this->notes = $notes;
        $this->userName = $userName ?: auth()->user()->name;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('Inventory Restock Suggestion Report - :date', ['date' => now()->format('d/m/Y')]),
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.inventory-suggestion-report',
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
