<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class RouteQrMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $companyName,
        public string $driverName,
        public string $serviceDate,
        public string $qrData,
        public string $qrFilename,
        public string $qrMime,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('ui.emails.route_qr_subject'),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.route-qr',
        );
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [
            Attachment::fromData(fn () => $this->qrData, $this->qrFilename)
                ->withMime($this->qrMime),
        ];
    }
}
