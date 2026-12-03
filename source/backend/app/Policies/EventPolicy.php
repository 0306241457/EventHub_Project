<?php

namespace App\Policies;

use App\Models\Event;
use App\Models\User;

class EventPolicy
{
    public function view(?User $user, Event $event): bool
    {
        return in_array($event->status, ['published', 'completed'], true)
            || ($user !== null && $this->manage($user, $event));
    }

    public function create(User $user): bool
    {
        return in_array($user->role, ['organizer', 'admin'], true);
    }

    public function manage(User $user, Event $event): bool
    {
        return $user->role === 'admin'
            || ($user->role === 'organizer' && $event->organizer_id === $user->id);
    }
}
