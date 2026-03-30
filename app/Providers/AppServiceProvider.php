<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        JsonResource::withoutWrapping();

        RateLimiter::for('verify-candidate', function (Request $request) {
            return Limit::perMinute((int) config('mobility.verification_rate_limit.max_attempts_per_minute'))
                ->by(($request->ip() ?? 'unknown').'|'.$request->input('passport_number').'|'.$request->input('dossier_number'));
        });
    }
}
