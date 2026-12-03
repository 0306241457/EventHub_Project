<?php

namespace App\Mail;

use App\Models\Registration;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class TicketConfirmation extends Mailable
{
    public function __construct(
        private readonly Registration $registration,
        private readonly string $token,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'EventHub · Xác nhận vé tham dự');
    }

    public function content(): Content
    {
        $event = $this->registration->event;
        $qr = (new PngWriter)->write(new QrCode(data: $this->token, size: 270, margin: 20));

        return new Content(view: 'mail.ticket', with: [
            'title' => $event->title,
            'location' => $event->location,
            'startsAt' => $event->starts_at->copy()->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i'),
            'ticketUrl' => rtrim(config('app.frontend_url'), '/').'/my-tickets/'.$this->registration->id,
            'qrImage' => $qr->getString(),
        ]);
    }
}
