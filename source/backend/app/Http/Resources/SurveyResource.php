<?php

namespace App\Http\Resources;

use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SurveyResource extends JsonResource
{
    public function __construct($resource, private readonly Event $event, private readonly bool $hasResponded = false)
    {
        parent::__construct($resource);
    }

    public function toArray(Request $request): array
    {
        return [
            ...$this->resource->only(['id', 'event_id', 'title', 'is_published']),
            'closes_at' => $this->closes_at?->toIso8601ZuluString(),
            'is_open' => $this->resource->isOpen($this->event),
            'has_responded' => $this->hasResponded,
            'questions' => $this->questions->map->only(['id', 'prompt', 'type', 'position', 'required'])->values(),
        ];
    }
}
