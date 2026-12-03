<?php

use App\Exceptions\BusinessException;
use App\Models\Event;
use App\Models\User;
use App\Services\CheckInService;
use App\Services\RegistrationService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (! $app->environment('testing') || DB::connection()->getDatabaseName() !== 'eventhub_testing') {
    exit(2);
}

$input = json_decode(stream_get_contents(STDIN), true, flags: JSON_THROW_ON_ERROR);
$event = Event::findOrFail($input['event_id']);
$user = User::findOrFail($input['user_id']);
file_put_contents($input['ready_path'], 'ready');

$deadline = microtime(true) + 15;
while (! is_file($input['go_path'])) {
    if (microtime(true) >= $deadline) {
        exit(3);
    }
    usleep(10000);
}

file_put_contents($input['attempt_path'], 'attempting');

try {
    if ($input['operation'] === 'register') {
        $app->make(RegistrationService::class)->register($event, $user);
        echo 'REGISTERED';
    } else {
        $app->make(CheckInService::class)->scan($event, $user, $input['token']);
        echo 'CHECKED_IN';
    }
} catch (BusinessException $error) {
    echo $error->errorCode;
}
