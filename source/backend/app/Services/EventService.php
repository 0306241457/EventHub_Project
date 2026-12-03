<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\Event;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EventService
{
    public function create(User $owner, array $input): Event
    {
        $event = new Event;
        $event->organizer_id = $owner->id;
        $event->status = 'draft';
        $this->applyFields($event, $input);
        $event->save();

        return $event;
    }

    public function update(Event $event, array $input): Event
    {
        return DB::transaction(function () use ($event, $input) {
            $locked = Event::lockForUpdate()->findOrFail($event->id);
            $this->requireEditable($locked);
            $this->applyFields($locked, $input);
            if ($locked->isDirty('capacity') && $locked->capacity < $locked->activeRegistrations()->count()) {
                throw new BusinessException('CAPACITY_BELOW_REGISTRATIONS', 'Sức chứa không thể thấp hơn số vé đang có hiệu lực.');
            }
            $locked->save();

            return $locked;
        }, 3);
    }

    public function publish(Event $event): Event
    {
        return DB::transaction(function () use ($event) {
            $locked = Event::lockForUpdate()->findOrFail($event->id);
            if ($locked->status !== 'draft' || now()->gte($locked->starts_at)) {
                throw new BusinessException('EVENT_NOT_PUBLISHABLE', 'Chỉ có thể công bố bản nháp trước giờ bắt đầu.');
            }

            $locked->status = 'published';
            $locked->save();

            return $locked;
        }, 3);
    }

    public function cancel(Event $event, User $actor): Event
    {
        return DB::transaction(function () use ($event, $actor) {
            $locked = Event::lockForUpdate()->findOrFail($event->id);
            $this->requireEditable($locked);
            $previous = $locked->status;
            $locked->status = 'cancelled';
            $locked->save();
            if ($actor->role === 'admin') {
                AuditLog::afterCommit('admin.event_cancelled', [
                    'actor_id' => $actor->id,
                    'event_id' => $locked->id,
                    'previous_status' => $previous,
                    'status' => $locked->status,
                ]);
            }

            return $locked;
        }, 3);
    }

    private function requireEditable(Event $event): void
    {
        if (! in_array($event->status, ['draft', 'published'], true)
            || ($event->status === 'published' && now()->gte($event->ends_at))) {
            throw new BusinessException('EVENT_NOT_EDITABLE', 'Sự kiện đã hủy hoặc kết thúc.');
        }
    }

    private function applyFields(Event $event, array $input): void
    {
        foreach (['starts_at', 'ends_at', 'registration_deadline', 'checkin_opens_at'] as $field) {
            if (isset($input[$field])) {
                $input[$field] = Carbon::parse($input[$field])->utc();
            }
        }

        $event->fill($input);

        $errors = [];
        if ($event->ends_at->lte($event->starts_at)) {
            $errors['ends_at'] = 'Giờ kết thúc phải sau giờ bắt đầu.';
        }
        if ($event->registration_deadline->gt($event->starts_at)) {
            $errors['registration_deadline'] = 'Hạn đăng ký phải trước hoặc bằng giờ bắt đầu.';
        }
        if ($event->checkin_opens_at->gte($event->ends_at)) {
            $errors['checkin_opens_at'] = 'Giờ mở check-in phải trước giờ kết thúc.';
        }
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }
}
