<?php

namespace App\Jobs;

use App\Mail\TicketConfirmation;
use App\Models\Registration;
use App\Services\TicketService;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Throwable;

class SendTicketEmail implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(
        public readonly int $registrationId,
        private readonly string $expectedHash,
    ) {}

    public function backoff(): array
    {
        return [30, 120];
    }

    public function handle(TicketService $tickets): void
    {
        $registration = Registration::with(['event', 'user'])->find($this->registrationId);
        if (! $registration || $registration->qr_token_hash !== $this->expectedHash) {
            return;
        }

        try {
            $token = $tickets->token($registration);
            if ($token === null) {
                return;
            }

            // The log transport would write the QR image and recipient into application logs.
            $transport = config('mail.mailers.'.config('mail.default').'.transport');
            if ($transport === 'log') {
                throw new RuntimeException('Log mail transport is disabled for tickets.');
            }

            Mail::to($registration->user->email)->send(new TicketConfirmation($registration, $token));
        } catch (Throwable) {
            throw new RuntimeException('Ticket confirmation delivery failed.');
        }
    }
}
