<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\CheckIn;
use App\Models\Event;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CheckInService
{
    public function scan(Event $event, User $scanner, string $token): CheckIn
    {
        return DB::transaction(function () use ($event, $scanner, $token) {
            $locked = Event::lockForUpdate()->findOrFail($event->id);
            $now = now();
            if ($locked->status === 'cancelled') {
                throw new BusinessException('EVENT_CANCELLED', 'Sự kiện đã bị hủy.');
            }
            if ($locked->status !== 'published' || $now->lt($locked->checkin_opens_at) || $now->gt($locked->ends_at)) {
                throw new BusinessException('CHECKIN_CLOSED', 'Sự kiện đang ngoài khung giờ check-in.');
            }

            $registration = $locked->registrations()->where('qr_token_hash', TicketService::hash($token))
                ->lockForUpdate()->first();
            if (! $registration) {
                throw new BusinessException('INVALID_TICKET', 'Không tìm thấy vé hợp lệ cho sự kiện này.', 404);
            }
            if ($registration->status === 'checked_in') {
                throw new BusinessException('ALREADY_CHECKED_IN', 'Vé này đã được check-in.');
            }
            if ($registration->status === 'cancelled') {
                throw new BusinessException('TICKET_CANCELLED', 'Vé này đã bị hủy.');
            }

            $checkIn = $registration->checkIn()->create([
                'checked_in_by' => $scanner->id,
                'checked_in_at' => $now,
            ]);
            $registration->status = 'checked_in';
            $registration->save();

            return $checkIn;
        }, 3);
    }
}
