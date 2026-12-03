<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\CheckInRequest;
use App\Models\Event;
use App\Services\CheckInService;

class CheckInController
{
    public function __invoke(CheckInRequest $request, Event $event, CheckInService $service)
    {
        $checkIn = $service->scan($event, $request->user(), $request->validated('token'));

        return response()->json([
            'data' => [
                'registration_id' => $checkIn->registration_id,
                'status' => 'checked_in',
                'checked_in_at' => $checkIn->checked_in_at->toIso8601ZuluString(),
            ],
        ]);
    }
}
