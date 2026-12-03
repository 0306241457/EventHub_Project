<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsEvents;
use Tests\TestCase;

class EventManagementTest extends TestCase
{
    use BuildsEvents, RefreshDatabase;

    public function test_public_search_and_private_drafts_respect_visibility(): void
    {
        $owner = $this->account('organizer');
        $draft = $this->event($owner, status: 'draft');
        $public = $this->event($owner, ['title' => 'Buổi gặp gỡ Câu lạc bộ']);

        $this->getJson('/api/v1/events?q=lạc&per_page=1')->assertOk()
            ->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.id', $public->id)->assertJsonMissingPath('links');
        $this->getJson('/api/v1/events?q=Workshop')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/events/'.$draft->id)->assertNotFound();
        $this->getJson('/api/v1/events?per_page=101')->assertUnprocessable();
        $this->actingAs($owner)->getJson('/api/v1/events/'.$draft->id)->assertOk();
    }

    public function test_event_creation_publication_cancellation_and_ownership(): void
    {
        $owner = $this->account('organizer');
        $otherOrganizer = $this->account('organizer');
        $input = $this->eventInput(['starts_at' => now()->addHours(2)->timezone('Asia/Ho_Chi_Minh')->toIso8601String()]);

        $this->actingAs($this->account())->postJson('/api/v1/events', $input)->assertForbidden();
        $this->actingAs($owner)->postJson('/api/v1/events', array_replace($input, ['capacity' => 0]))->assertUnprocessable();
        $this->postJson('/api/v1/events', array_replace($input, ['ends_at' => now()->toIso8601ZuluString()]))->assertUnprocessable();

        $created = $this->postJson('/api/v1/events', $input)->assertCreated()->assertJsonPath('data.status', 'draft');
        $url = '/api/v1/events/'.$created->json('data.id');
        $this->assertStringEndsWith('Z', $created->json('data.starts_at'));
        $this->actingAs($otherOrganizer)->patchJson($url, ['title' => 'Unauthorized edit'])->assertForbidden();
        $this->getJson('/api/v1/organizer/events')->assertJsonCount(0, 'data');

        $this->actingAs($owner)->patchJson($url, ['title' => 'Tên đã sửa'])->assertOk()->assertJsonPath('data.title', 'Tên đã sửa');
        $this->postJson($url.'/publish')->assertOk()->assertJsonPath('data.status', 'published');
        $this->postJson($url.'/cancel')->assertOk()->assertJsonPath('data.status', 'cancelled');
        $this->postJson($url.'/publish')->assertConflict();
        $this->assertDatabaseHas('events', ['id' => $created->json('data.id'), 'status' => 'cancelled']);
    }

    public function test_scheduler_completes_ended_published_events(): void
    {
        $event = $this->event($this->account('organizer'));
        $this->travelTo($event->ends_at->copy()->addSecond());
        $this->artisan('events:complete')->assertSuccessful();
        $this->getJson('/api/v1/events/'.$event->id)->assertOk()->assertJsonPath('data.status', 'completed');
    }
}
