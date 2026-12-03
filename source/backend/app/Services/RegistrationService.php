<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class RegistrationService
{
    public function __construct(private readonly TicketService $tickets) {}

    public function register(Event $event, User $participant): Registration
    {
        return DB::transaction(function () use ($event, $participant) {
            $lockedEvent = Event::lockForUpdate()->findOrFail($event->id);
            if ($lockedEvent->status === 'cancelled') {
                throw new BusinessException('EVENT_CANCELLED', 'Sự kiện đã bị hủy.');
            }
            if (! $lockedEvent->canRegister()) {
                throw new BusinessException('REGISTRATION_CLOSED', 'Sự kiện chưa mở hoặc đã hết hạn đăng ký.');
            }

            $registration = $lockedEvent->registrations()->where('user_id', $participant->id)->lockForUpdate()->first();
            if ($registration && $registration->status !== 'cancelled') {
                throw new BusinessException('ALREADY_REGISTERED', 'Bạn đã có vé cho sự kiện này.');
            }
            if ($lockedEvent->activeRegistrations()->count() >= $lockedEvent->capacity) {
                throw new BusinessException('EVENT_FULL', 'Sự kiện đã hết chỗ.');
            }

            $registration ??= new Registration;
            $registration->event_id = $lockedEvent->id;
            $registration->user_id = $participant->id;
            $registration->status = 'confirmed';
            $registration->registered_at = now();
            $registration->cancelled_at = null;
            $this->tickets->issue($registration);
            $registration->save();
            $id = $registration->id;
            $issuedHash = $registration->qr_token_hash;
            DB::afterCommit(fn () => $this->tickets->queueConfirmation($id, $issuedHash));

            return $registration;
        }, 3);
    }

    public function cancel(Registration $registration): Registration
    {
        return DB::transaction(function () use ($registration) {
            $event = Event::lockForUpdate()->findOrFail($registration->event_id);
            $locked = Registration::lockForUpdate()->findOrFail($registration->id);
            if ($locked->status !== 'confirmed' || now()->gte($event->starts_at)) {
                throw new BusinessException('TICKET_NOT_CANCELLABLE', 'Chỉ có thể hủy vé đã xác nhận trước giờ bắt đầu.');
            }

            $locked->status = 'cancelled';
            $locked->cancelled_at = now();
            $locked->qr_token_encrypted = null;
            $locked->qr_token_hash = null;
            $locked->save();

            return $locked;
        }, 3);
    }
}
