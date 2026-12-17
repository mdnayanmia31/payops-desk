<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        Fortify::ignoreRoutes();
    }

    public function boot(): void
    {
        Fortify::loginView(function () {
            Inertia::clearHistory();

            return Inertia::render('auth/login', ['demo' => app()->isLocal()]);
        });

        RateLimiter::for('login', function (Request $request) {
            $email = Str::lower((string) $request->string('email'));

            return Limit::perMinute(5)->by($email.'|'.$request->ip());
        });
    }
}
