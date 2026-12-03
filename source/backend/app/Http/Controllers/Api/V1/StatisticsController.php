<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\EventResource;
use App\Models\Event;
use App\Services\StatisticsService;
use Illuminate\Support\Facades\Gate;

class StatisticsController
{
    public function __invoke(Event $event, StatisticsService $statistics)
    {
        Gate::authorize('manage', $event);
        $data = $statistics->forEvent($event);
        $data['event'] = new EventResource($data['event']);

        return response()->json(['data' => $data]);
    }
}
