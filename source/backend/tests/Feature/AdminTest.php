<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Mockery;
use Tests\Concerns\BuildsEvents;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use BuildsEvents, RefreshDatabase;

    public function test_admin_can_list_users_change_roles_and_preserve_last_admin(): void
    {
        $admin = $this->account('admin');
        $member = $this->account();
        $url = '/api/v1/admin/users';
        $logger = Mockery::mock();
        Log::shouldReceive('channel')->with('audit')->twice()->andReturn($logger);
        $logger->shouldReceive('info')->with('admin.user_role_changed', Mockery::type('array'))->twice();

        $this->actingAs($member)->getJson($url)->assertForbidden();
        $this->patchJson($url.'/'.$member->id.'/role', ['role' => 'admin'])->assertForbidden();
        $this->actingAs($admin)->getJson($url.'?q='.urlencode($member->email))->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonMissingPath('data.0.password');
        $this->patchJson($url.'/'.$member->id.'/role', ['role' => 'root'])->assertUnprocessable();
        $this->patchJson($url.'/'.$admin->id.'/role', ['role' => 'participant'])->assertConflict()
            ->assertJsonPath('code', 'LAST_ADMIN');
        $this->patchJson($url.'/'.$member->id.'/role', ['role' => 'organizer'])->assertOk()
            ->assertJsonPath('data.role', 'organizer');
        $this->patchJson($url.'/'.$member->id.'/role', ['role' => 'admin'])->assertOk()
            ->assertJsonPath('data.role', 'admin');

        $this->assertDatabaseHas('users', ['id' => $member->id, 'role' => 'admin']);
    }

    public function test_admin_can_filter_and_cancel_events_without_deleting_history(): void
    {
        $owner = $this->account('organizer');
        $admin = $this->account('admin');
        $event = $this->event($owner);
        $this->event($owner, status: 'draft');
        $ticket = $this->ticket($event, $this->account());
        $this->actingAs($owner)->getJson('/api/v1/admin/events')->assertForbidden();

        $logger = Mockery::mock();
        Log::shouldReceive('channel')->with('audit')->once()->andReturn($logger);
        $logger->shouldReceive('info')->once()->with('admin.event_cancelled', [
            'actor_id' => $admin->id, 'event_id' => $event->id, 'previous_status' => 'published', 'status' => 'cancelled',
        ]);

        $this->actingAs($admin)->getJson('/api/v1/admin/events?status=draft')->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.status', 'draft');
        $this->postJson('/api/v1/events/'.$event->id.'/cancel')->assertOk()->assertJsonPath('data.status', 'cancelled');
        $this->assertDatabaseHas('registrations', ['id' => $ticket->id, 'status' => 'confirmed']);
    }
}
