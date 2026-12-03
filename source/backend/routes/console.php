<?php

use App\Exceptions\BusinessException;
use App\Models\Event;
use App\Services\AdminService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('events:complete', function () {
    $updated = Event::where('status', 'published')->where('ends_at', '<', now())->update(['status' => 'completed']);
    $this->info("Completed events: {$updated}");
})->purpose('Mark ended events as completed');

Schedule::command('events:complete')->everyMinute()->withoutOverlapping();

Artisan::command('eventhub:bootstrap-admin {email}', function (AdminService $admin) {
    try {
        $user = $admin->bootstrapAdmin($this->argument('email'));
    } catch (BusinessException $error) {
        $this->error($error->getMessage());

        return 1;
    }

    $this->info('Đã cấp quyền admin cho tài khoản #'.$user->id.'.');

    return 0;
})->purpose('Promote a registered account when no administrator exists');
