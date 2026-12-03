<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::define('admin', fn (User $user) => $user->role === 'admin');
        RateLimiter::for('auth', function (Request $request) {
            $email = $request->input('email');
            $identity = is_string($email) ? hash('sha256', strtolower(substr($email, 0, 254))) : '';

            return [
                Limit::perMinute(30)->by($request->ip()),
                Limit::perMinute(6)->by($request->ip().'|'.$identity),
            ];
        });
        RateLimiter::for('registration', fn (Request $request) => Limit::perMinute(15)->by($request->user()->id));
        RateLimiter::for('check-in', fn (Request $request) => Limit::perMinute(120)->by($request->user()->id));
        RateLimiter::for('ticket-email', fn (Request $request) => Limit::perMinute(3)->by($request->user()->id));
    }
}
