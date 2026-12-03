<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;

class RegistrationResource extends PaginatedResource
{
    public function toArray(Request $request): array
    {
        return [
            ...$this->resource->only(['id', 'status']),
            'registered_at' => $this->registered_at->toIso8601ZuluString(),
            'cancelled_at' => $this->cancelled_at?->toIso8601ZuluString(),
            'checked_in_at' => $this->relationLoaded('checkIn') ? $this->checkIn?->checked_in_at->toIso8601ZuluString() : null,
            'event' => $this->whenLoaded('event', fn () => new EventResource($this->event)),
            'user' => $this->whenLoaded('user', fn () => new UserResource($this->user)),
        ];
    }
}
