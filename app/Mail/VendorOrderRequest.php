<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class VendorOrderRequest extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /**
     * @param array $items Array of items: [['material_name' => string, 'material_code' => string, 'quantity' => float|int, 'unit' => string, 'unit_price' => float|null]]
     * @param string|null $notes Additional notes for the vendor
     * @param string|null $senderName Name of the person/team placing the order
     * @param string|null $customSubject Custom email subject if provided
     */
    public function __construct(
        public array $items,
        public ?string $notes = null,
        public ?string $senderName = null,
        public ?string $customSubject = null,
    ) {
        $this->senderName = $senderName ?? __('Warehouse Team');
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->customSubject ?? __('Purchase Order Request - :date', ['date' => now()->format('d/m/Y')]),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.vendor-order-request',
        );
    }
}
