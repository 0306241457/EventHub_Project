<?php

namespace Tests\Feature;

use App\Models\Registration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsEvents;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use BuildsEvents, RefreshDatabase;

    public function test_signup_capacity_duplicate_cancellation_and_reissue(): void
    {
        $event = $this->event($this->account('organizer'), ['capacity' => 1]);
        $first = $this->account();
        $second = $this->account();
        $registrations = '/api/v1/events/'.$event->id.'/registrations';

        $response = $this->actingAs($first)->postJson($registrations)->assertCreated()
            ->assertJsonPath('data.status', 'confirmed')->assertJsonMissingPath('data.token')
            ->assertJsonPath('data.event.available_spots', 0);
        $id = $response->json('data.id');
        $oldHash = Registration::findOrFail($id)->qr_token_hash;
        $this->postJson($registrations)->assertConflict()->assertJsonPath('code', 'ALREADY_REGISTERED');
        $this->actingAs($second)->postJson($registrations)->assertConflict()->assertJsonPath('code', 'EVENT_FULL');
        $this->postJson("/api/v1/me/registrations/{$id}/cancel")->assertForbidden();
        $this->actingAs($first)->postJson("/api/v1/me/registrations/{$id}/cancel")->assertOk()
            ->assertJsonPath('data.status', 'cancelled')->assertJsonPath('data.event.available_spots', 1);
        $this->assertDatabaseHas('registrations', ['id' => $id, 'qr_token_hash' => null, 'qr_token_encrypted' => null]);
        $this->postJson($registrations)->assertOk()->assertJsonPath('data.id', $id);
        $this->assertNotSame($oldHash, Registration::findOrFail($id)->qr_token_hash);
        $this->assertDatabaseCount('registrations', 1);
        $this->getJson('/api/v1/me/registrations')->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_registration_and_cancellation_time_limits_and_event_cancellation(): void
    {
        $owner = $this->account('organizer');
        $member = $this->account();
        $this->freezeSecond();
        $event = $this->event($owner, ['registration_deadline' => now()->toIso8601ZuluString()]);
        $this->actingAs($member)->postJson('/api/v1/events/'.$event->id.'/registrations')
            ->assertConflict()->assertJsonPath('code', 'REGISTRATION_CLOSED');

        $live = $this->event($owner);
        $ticket = $this->ticket($live, $member);
        $this->travelTo($live->starts_at);
        $this->postJson('/api/v1/me/registrations/'.$ticket->id.'/cancel')->assertConflict();
        $this->actingAs($owner)->postJson('/api/v1/events/'.$live->id.'/cancel')->assertOk();
        $this->actingAs($this->account())->postJson('/api/v1/events/'.$live->id.'/registrations')
            ->assertConflict()->assertJsonPath('code', 'EVENT_CANCELLED');
        $this->assertDatabaseHas('registrations', ['id' => $ticket->id, 'status' => 'confirmed']);
    }

    public function test_organizer_cannot_reduce_capacity_below_active_registrations(): void
    {
        $owner = $this->account('organizer');
        $event = $this->event($owner, ['capacity' => 2]);
        $this->ticket($event, $this->account());
        $this->ticket($event, $this->account());

        $this->actingAs($owner)->patchJson('/api/v1/events/'.$event->id, ['capacity' => 1])
            ->assertConflict()->assertJsonPath('code', 'CAPACITY_BELOW_REGISTRATIONS');
    }
}
