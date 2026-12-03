<?php

namespace Tests\Feature;

use App\Jobs\SendTicketEmail;
use App\Services\TicketService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use RuntimeException;
use Tests\Concerns\BuildsEvents;
use Tests\TestCase;

class TicketEmailTest extends TestCase
{
    use BuildsEvents, RefreshDatabase;

    public function test_ticket_token_is_private_opaque_encrypted_and_rotated(): void
    {
        Queue::fake();
        $event = $this->event($this->account('organizer'));
        $member = $this->account();
        $registration = $this->ticket($event, $member);
        $url = '/api/v1/me/registrations/'.$registration->id;

        $this->actingAs($this->account())->getJson($url.'/ticket')->assertForbidden();
        $response = $this->actingAs($member)->getJson($url.'/ticket')->assertOk();
        $token = $response->json('data.token');
        $this->assertMatchesRegularExpression('/^[A-Za-z0-9_-]{43}$/', $token);
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertSame(TicketService::hash($token), $registration->qr_token_hash);
        $this->assertNotSame($token, $registration->getRawOriginal('qr_token_encrypted'));

        for ($i = 0; $i < 3; $i++) {
            $this->postJson($url.'/resend-email')->assertOk()->assertJsonPath('data.queued', true);
        }
        $this->postJson($url.'/resend-email')->assertTooManyRequests()->assertJsonPath('code', 'RATE_LIMITED');

        $this->postJson($url.'/cancel')->assertOk();
        $this->getJson($url.'/ticket')->assertOk()->assertJsonPath('data.token', null);
        $this->postJson('/api/v1/events/'.$event->id.'/registrations')->assertOk();
        $this->assertNotSame($token, $this->getJson($url.'/ticket')->json('data.token'));
    }

    public function test_email_dispatches_only_after_commit_and_contains_a_png_qr(): void
    {
        Queue::fake();
        $member = $this->account();
        $event = $this->event($this->account('organizer'));

        DB::beginTransaction();
        $registration = $this->ticket($event, $member);
        Queue::assertNothingPushed();
        DB::commit();
        Queue::assertPushed(SendTicketEmail::class, fn ($job) => $job->registrationId === $registration->id);

        (new SendTicketEmail($registration->id, $registration->qr_token_hash))->handle(app(TicketService::class));
        $message = Mail::getSymfonyTransport()->messages()->sole()->getOriginalMessage();
        $this->assertSame($member->email, $message->getTo()[0]->getAddress());
        $this->assertStringStartsWith("\x89PNG", $message->getAttachments()[0]->getBody());
        $this->assertStringContainsString('/my-tickets/'.$registration->id, $message->getHtmlBody());
    }

    public function test_smtp_failure_keeps_the_ticket_and_strips_transport_details(): void
    {
        Queue::fake();
        $registration = $this->ticket($this->event($this->account('organizer')), $this->account());
        Mail::shouldReceive('to')->once()->andThrow(new RuntimeException('Simulated SMTP failure'));

        $job = new SendTicketEmail($registration->id, $registration->qr_token_hash);
        try {
            $job->handle(app(TicketService::class));
            $this->fail('Expected the job to fail.');
        } catch (RuntimeException $error) {
            $this->assertSame('Ticket confirmation delivery failed.', $error->getMessage());
            $this->assertSame(3, $job->tries);
            $this->assertDatabaseHas('registrations', ['id' => $registration->id, 'status' => 'confirmed']);
        }
    }
}
