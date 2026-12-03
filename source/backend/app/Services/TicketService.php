<?php

namespace App\Services;

use App\Jobs\SendTicketEmail;
use App\Models\Registration;
use Illuminate\Support\Facades\Log;
use Throwable;

class TicketService
{
    public function issue(Registration $registration): void
    {
        $token = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
        $registration->qr_token_encrypted = $token;
        $registration->qr_token_hash = self::hash($token);
    }

    public static function hash(string $token): string
    {
        return hash('sha256', $token);
    }

    public function token(Registration $registration): ?string
    {
        if ($registration->status === 'cancelled' || $registration->event->status === 'cancelled') {
            return null;
        }

        return $registration->qr_token_encrypted;
    }

    public function queueConfirmation(int $registrationId, string $expectedHash): bool
    {
        try {
            SendTicketEmail::dispatch($registrationId, $expectedHash);

            return true;
        } catch (Throwable) {
            Log::warning('Could not queue ticket confirmation.', ['registration_id' => $registrationId]);

            return false;
        }
    }
}
