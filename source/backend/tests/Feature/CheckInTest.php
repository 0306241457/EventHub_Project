<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsEvents;
use Tests\TestCase;

class CheckInTest extends TestCase
{
    use BuildsEvents, RefreshDatabase;

    public function test_valid_checkin_records_actor_and_rejects_duplicates(): void
    {
        $owner = $this->account('organizer');
        $event = $this->event($owner);
        $member = $this->account();
        $ticket = $this->ticket($event, $member);
        $input = ['token' => $ticket->qr_token_encrypted];
        $url = '/api/v1/events/'.$event->id.'/check-in';

        $this->actingAs($member)->postJson($url, $input)->assertForbidden();
        $this->actingAs($this->account('organizer'))->postJson($url, $input)->assertForbidden();
        $this->actingAs($owner)->postJson($url, $input)->assertOk()
            ->assertJsonPath('data.registration_id', $ticket->id)->assertJsonPath('data.status', 'checked_in')
            ->assertJsonMissingPath('data.token');
        $this->postJson($url, $input)->assertConflict()->assertJsonPath('code', 'ALREADY_CHECKED_IN');
        $this->assertDatabaseCount('check_ins', 1);
        $this->assertDatabaseHas('check_ins', ['registration_id' => $ticket->id, 'checked_in_by' => $owner->id]);
        $this->assertDatabaseHas('registrations', ['id' => $ticket->id, 'status' => 'checked_in']);
    }

    public function test_wrong_event_old_qr_closed_window_and_cancelled_event(): void
    {
        $owner = $this->account('organizer');
        $member = $this->account();
        $event = $this->event($owner, ['checkin_opens_at' => now()->addMinutes(10)->toIso8601ZuluString()]);
        $wrong = $this->event($owner);
        $ticket = $this->ticket($event, $member);
        $input = ['token' => $ticket->qr_token_encrypted];
        $url = '/api/v1/events/'.$event->id;

        $this->actingAs($owner)->postJson('/api/v1/events/'.$wrong->id.'/check-in', $input)
            ->assertNotFound()->assertJsonPath('code', 'INVALID_TICKET');
        $this->postJson($url.'/check-in', $input)->assertConflict()->assertJsonPath('code', 'CHECKIN_CLOSED');
        $this->actingAs($member)->postJson('/api/v1/me/registrations/'.$ticket->id.'/cancel')->assertOk();
        $this->ticket($event, $member);
        $this->travelTo($event->checkin_opens_at->copy()->addSecond());
        $this->actingAs($owner)->postJson($url.'/check-in', $input)->assertNotFound()->assertJsonPath('code', 'INVALID_TICKET');
        $this->postJson($url.'/cancel')->assertOk();
        $this->postJson($url.'/check-in', $input)->assertConflict()->assertJsonPath('code', 'EVENT_CANCELLED');
        $this->assertDatabaseCount('check_ins', 0);
    }
}
