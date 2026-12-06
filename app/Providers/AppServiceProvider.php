<?php

namespace App\Providers;

use App\Support\ProductionSecurityValidator;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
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

        if ($this->shouldValidateConfig()) {
            ProductionSecurityValidator::assertValid();
        }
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
