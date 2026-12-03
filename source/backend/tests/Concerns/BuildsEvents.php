<?php

namespace Tests\Concerns;

use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use App\Services\CheckInService;
use App\Services\RegistrationService;

trait BuildsEvents
{
    protected function account(string $role = 'participant'): User
    {
        return User::factory()->create(['role' => $role]);
    }

    protected function eventInput(array $changes = []): array
    {
        return array_replace([
            'title' => 'Workshop EventHub',
            'description' => 'Mô tả sự kiện để kiểm thử.',
            'location' => 'Hội trường A',
            'starts_at' => now()->addHours(2)->toIso8601ZuluString(),
            'ends_at' => now()->addHours(4)->toIso8601ZuluString(),
            'registration_deadline' => now()->addHour()->toIso8601ZuluString(),
            'checkin_opens_at' => now()->subMinute()->toIso8601ZuluString(),
            'capacity' => 6,
        ], $changes);
    }

    protected function event(User $owner, array $changes = [], string $status = 'published'): Event
    {
        $event = new Event($this->eventInput($changes));
        $event->organizer_id = $owner->id;
        $event->status = $status;
        $event->save();

        return $event->refresh();
    }

    protected function ticket(Event $event, User $user): Registration
    {
        return app(RegistrationService::class)->register($event, $user);
    }

    protected function checkIn(Event $event, User $owner, Registration $registration): void
    {
        app(CheckInService::class)->scan($event, $owner, $registration->qr_token_encrypted);
    }
}
