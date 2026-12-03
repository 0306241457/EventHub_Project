<?php

namespace Tests\Feature;

use App\Services\RegistrationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsEvents;
use Tests\TestCase;

class StatisticsTest extends TestCase
{
    use BuildsEvents, RefreshDatabase;

    public function test_stats_exclude_cancelled_tickets_from_denominator_and_respect_ownership(): void
    {
        $owner = $this->account('organizer');
        $event = $this->event($owner);
        $path = '/api/v1/events/'.$event->id;
        $this->actingAs($owner)->getJson($path.'/stats')->assertOk()->assertJsonPath('data.attendance_rate', 0);

        $this->ticket($event, $this->account());
        $participant = $this->account();
        $checkedIn = $this->ticket($event, $participant);
        $this->checkIn($event, $owner, $checkedIn);
        $cancelled = $this->ticket($event, $this->account());
        app(RegistrationService::class)->cancel($cancelled);
        $this->travelTo($event->ends_at->copy()->addMinute());
        $this->postJson($path.'/survey', [
            'title' => 'Phản hồi',
            'is_published' => true,
            'questions' => [['prompt' => 'Góp ý', 'type' => 'text', 'required' => false]],
        ])->assertCreated();
        $this->actingAs($participant)->postJson($path.'/survey/responses', ['answers' => []])->assertCreated();

        $this->actingAs($this->account('organizer'))->getJson($path.'/stats')->assertForbidden();
        $this->getJson($path.'/registrations')->assertForbidden();
        $this->actingAs($owner)->getJson($path.'/stats')->assertOk()
            ->assertJsonPath('data.confirmed', 1)
            ->assertJsonPath('data.checked_in', 1)
            ->assertJsonPath('data.cancelled', 1)
            ->assertJsonPath('data.active_registrations', 2)
            ->assertJsonPath('data.attendance_rate', 50)
            ->assertJsonPath('data.survey_responses', 1);
        $this->getJson($path.'/registrations')->assertOk()->assertJsonCount(3, 'data')
            ->assertJsonMissingPath('data.0.qr_token_hash');
    }
}
