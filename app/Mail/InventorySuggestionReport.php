<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

use Illuminate\Contracts\Queue\ShouldQueue;

class InventorySuggestionReport extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public int $tries = 3;
    public array $backoff = [30, 60, 120];
    public int $timeout = 120;

    public $suggestions;
    public $notes;
    public $userName;
    public $reviewUrl;

    protected ?string $pdfContent;
    protected ?string $pdfFilename;

    /**
     * Create a new message instance.
     */
    public function __construct(
        array $suggestions,
        ?string $notes = null,
        ?string $userName = null,
        ?string $reviewUrl = null,
        ?string $pdfContent = null,
        ?string $pdfFilename = null,
    ) {
        $this->suggestions = $suggestions;
        $this->notes = $notes;
        $this->userName = $userName ?? __('Warehouse Team');
        $this->reviewUrl = $reviewUrl;
        $this->pdfContent = $pdfContent;
        $this->pdfFilename = $pdfFilename;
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
        if (! $this->pdfContent) {
            return [];
        }

        return [
            Attachment::fromData(fn () => $this->pdfContent, $this->pdfFilename ?? 'restock-suggestion.pdf')
                ->withMime('application/pdf'),
        ];
    }
}
