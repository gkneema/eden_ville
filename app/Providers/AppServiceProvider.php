<?php

namespace App\Providers;

use App\Support\ProductionSecurityValidator;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Model::preventLazyLoading(! $this->app->isProduction());

        if (config('efios.trust_proxy') && config('efios.trusted_proxies') !== []) {
            TrustProxies::at(config('efios.trusted_proxies'));
            TrustProxies::withHeaders(
                Request::HEADER_X_FORWARDED_FOR
                | Request::HEADER_X_FORWARDED_HOST
                | Request::HEADER_X_FORWARDED_PORT
                | Request::HEADER_X_FORWARDED_PROTO
            );
        } else {
            TrustProxies::at([]);
        }

        $this->configureRateLimiters();

        if ($this->shouldValidateConfig()) {
            ProductionSecurityValidator::assertValid();
        }
    }

    private function configureRateLimiters(): void
    {
        RateLimiter::for('login', function (Request $request) {
            $email = strtolower(trim((string) $request->input('email', '')));

            return [
                Limit::perMinute(10)->by($request->ip()),
                Limit::perMinute(8)->by($request->ip().'|'.$email),
            ];
        });

        RateLimiter::for('web-read', function (Request $request) {
            return Limit::perMinute(120)->by($request->ip());
        });

        RateLimiter::for('api-write', function (Request $request) {
            $key = $request->user()?->id ? 'user:'.$request->user()->id : $request->ip();

            return Limit::perMinute(60)->by($key);
        });

        RateLimiter::for('public-submit', function (Request $request) {
            $email = strtolower(trim((string) $request->input('email', '')));

            return [
                Limit::perMinute(15)->by($request->ip()),
                Limit::perMinute(8)->by($request->ip().'|'.$email),
            ];
        });
    }

    private function shouldValidateConfig(): bool
    {
        if (! $this->app->runningInConsole()) {
            return true;
        }

        $command = $_SERVER['argv'][1] ?? null;

        return ! in_array($command, [
            'package:discover',
            'key:generate',
            'config:clear',
            'config:cache',
            'optimize:clear',
            'clear-compiled',
        ], true);
    }
}
