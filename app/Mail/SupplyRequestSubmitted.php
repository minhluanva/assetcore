<?php

namespace App\Mail;

use App\Models\SupplyRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Collection;

class SupplyRequestSubmitted extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public Collection $items;
    public string $requesterName;
    public string $requesterManv;
    public string $department;
    public string $submittedAt;

    /**
     * @param Collection<SupplyRequest> $requests  All SupplyRequest records in this batch
     */
    public function __construct(Collection $requests)
    {
        $user = $requests->first()?->user;

        $this->requesterName = $user?->name ?? '—';
        $this->requesterManv = $user?->manv ?? '—';
        $this->department    = $user?->department ?? '—';
        $this->submittedAt   = now()->format('d/m/Y H:i');

        $this->items = $requests->map(function (SupplyRequest $req) {
            $mat  = $req->material;
            $name = $mat?->material_name;
            if (is_array($name)) {
                $name = $name[app()->getLocale()] ?? $name['en'] ?? '';
            }
            return [
                'code'     => $mat?->material_code ?? '—',
                'name'     => $name ?? '—',
                'unit'     => $mat?->unit ?? '',
                'quantity' => $req->quantity,
            ];
        });
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: '[VN Matsuya] Yêu cầu cấp phát vật tư mới – ' . $this->requesterName . ' (' . $this->submittedAt . ')',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.supply-request-submitted',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
