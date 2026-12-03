<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class AuditLog
{
    public static function afterCommit(string $action, array $context): void
    {
        DB::afterCommit(function () use ($action, $context) {
            try {
                Log::channel('audit')->info($action, $context);
            } catch (Throwable) {
                Log::warning($action, $context);
            }
        });
    }
}
