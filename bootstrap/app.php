<?php

use App\Http\Middleware\EnsureSchemaCurrentMiddleware;
use App\Http\Middleware\EnsureValidEfiosSession;
use App\Http\Middleware\ForceHttpsMiddleware;
use App\Http\Middleware\RequireInternalStaff;
use App\Http\Middleware\RequireOrganizationAdmin;
use App\Http\Middleware\SecurityHeadersMiddleware;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->append([
            SecurityHeadersMiddleware::class,
            ForceHttpsMiddleware::class,
            EnsureSchemaCurrentMiddleware::class,
        ]);

        $middleware->alias([
            'efios.auth' => EnsureValidEfiosSession::class,
            'efios.org_admin' => RequireOrganizationAdmin::class,
            'efios.staff' => RequireInternalStaff::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
