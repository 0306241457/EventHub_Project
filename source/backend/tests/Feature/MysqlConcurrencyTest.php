<?php

namespace Tests\Feature;

use App\Models\Event;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Symfony\Component\Process\Process;
use Tests\Concerns\BuildsEvents;
use Tests\TestCase;

class MysqlConcurrencyTest extends TestCase
{
    use BuildsEvents, DatabaseMigrations;

    public function test_two_connections_compete_for_one_remaining_seat(): void
    {
        $event = $this->event($this->account('organizer'), ['capacity' => 1]);
        $results = $this->compete($event, 'register', [$this->account()->id, $this->account()->id]);

        $this->assertEqualsCanonicalizing(['REGISTERED', 'EVENT_FULL'], $results);
        $this->assertDatabaseCount('registrations', 1);
    }

    public function test_two_connections_scan_the_same_ticket_once(): void
    {
        Queue::fake();
        $owner = $this->account('organizer');
        $admin = $this->account('admin');
        $event = $this->event($owner);
        $ticket = $this->ticket($event, $this->account());
        $results = $this->compete($event, 'check-in', [$owner->id, $admin->id], $ticket->qr_token_encrypted);

        $this->assertEqualsCanonicalizing(['CHECKED_IN', 'ALREADY_CHECKED_IN'], $results);
        $this->assertDatabaseCount('check_ins', 1);
        $this->assertDatabaseHas('registrations', ['id' => $ticket->id, 'status' => 'checked_in']);
    }

    private function compete(Event $event, string $operation, array $users, ?string $token = null): array
    {
        $base = sys_get_temp_dir().DIRECTORY_SEPARATOR.'eventhub-race-'.bin2hex(random_bytes(8));
        $markers = [$base.'-go'];
        $workers = [];
        $database = config('database.connections.mysql');
        $environment = [
            'APP_ENV' => 'testing',
            'APP_KEY' => config('app.key'),
            'DB_HOST' => $database['host'],
            'DB_PORT' => (string) $database['port'],
            'DB_USERNAME' => $database['username'],
            'DB_PASSWORD' => (string) $database['password'],
            'DB_CONNECTION' => 'mysql',
            'DB_DATABASE' => 'eventhub_testing',
            'DB_URL' => '',
            'QUEUE_CONNECTION' => 'database',
        ];

        try {
            DB::beginTransaction();
            Event::lockForUpdate()->findOrFail($event->id);
            foreach ($users as $index => $user) {
                $ready = $base.'-ready-'.$index;
                $attempt = $base.'-attempt-'.$index;
                array_push($markers, $ready, $attempt);
                $worker = new Process([PHP_BINARY, base_path('tests/Support/concurrency-worker.php')], base_path(), $environment);
                $worker->setTimeout(20)->setInput(json_encode([
                    'operation' => $operation, 'event_id' => $event->id, 'user_id' => $user,
                    'token' => $token, 'go_path' => $markers[0], 'ready_path' => $ready, 'attempt_path' => $attempt,
                ], JSON_THROW_ON_ERROR));
                $worker->start();
                $workers[] = $worker;
            }

            $this->waitForMarkers([$markers[1], $markers[3]]);
            file_put_contents($markers[0], 'go');
            $this->waitForMarkers([$markers[2], $markers[4]]);
            foreach ($workers as $worker) {
                $this->assertTrue($worker->isRunning(), 'Each operation must wait for the held event lock.');
            }
            DB::commit();

            return array_map(function (Process $worker) {
                $worker->wait();
                $this->assertTrue($worker->isSuccessful(), $worker->getErrorOutput());

                return trim($worker->getOutput());
            }, $workers);
        } finally {
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }
            foreach ($workers as $worker) {
                if ($worker->isRunning()) {
                    $worker->stop();
                }
            }
            foreach ($markers as $file) {
                if (is_file($file)) {
                    unlink($file);
                }
            }
        }
    }

    private function waitForMarkers(array $paths): void
    {
        $deadline = microtime(true) + 10;
        do {
            if (count(array_filter($paths, 'is_file')) === count($paths)) {
                return;
            }
            usleep(10000);
        } while (microtime(true) < $deadline);

        $this->fail('The concurrent workers did not reach the synchronization barrier.');
    }
}
