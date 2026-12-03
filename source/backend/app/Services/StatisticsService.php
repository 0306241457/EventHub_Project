<?php

namespace App\Services;

use App\Models\Event;
use App\Models\SurveyResponse;
use Illuminate\Support\Facades\DB;

class StatisticsService
{
    public function forEvent(Event $event): array
    {
        return DB::transaction(function () use ($event) {
            $event->refresh();
            $counts = $event->registrations()->selectRaw('status, COUNT(*) AS total')
                ->groupBy('status')->pluck('total', 'status');
            $confirmed = (int) ($counts['confirmed'] ?? 0);
            $checkedIn = (int) ($counts['checked_in'] ?? 0);
            $active = $confirmed + $checkedIn;
            $event->setAttribute('active_registrations_count', $active);

            return [
                'event' => $event,
                'confirmed' => $confirmed,
                'checked_in' => $checkedIn,
                'cancelled' => (int) ($counts['cancelled'] ?? 0),
                'active_registrations' => $active,
                'attendance_rate' => $active === 0 ? 0 : round(100 * $checkedIn / $active, 2),
                'survey_responses' => SurveyResponse::whereIn('survey_id', $event->survey()->select('id'))->count(),
            ];
        });
    }
}
