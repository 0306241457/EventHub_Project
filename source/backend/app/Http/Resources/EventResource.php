<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;

class EventResource extends PaginatedResource
{
    public function toArray(Request $request): array
    {
        return [
            ...$this->resource->only(['id', 'organizer_id', 'title', 'description', 'location', 'capacity', 'status']),
            'starts_at' => $this->starts_at->toIso8601ZuluString(),
            'ends_at' => $this->ends_at->toIso8601ZuluString(),
            'registration_deadline' => $this->registration_deadline->toIso8601ZuluString(),
            'checkin_opens_at' => $this->checkin_opens_at->toIso8601ZuluString(),
            'available_spots' => $this->resource->availableSpots(),
            'registration_open' => $this->resource->canRegister(),
        ];
    }
}
