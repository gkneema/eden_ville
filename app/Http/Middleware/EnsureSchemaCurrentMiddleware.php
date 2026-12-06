<?php

namespace App\Http\Middleware;

use App\Services\SchemaReadinessService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSchemaCurrentMiddleware
{
    public function __construct(private readonly SchemaReadinessService $readiness)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('api/health', 'api/ready', 'up')) {
            return $next($request);
        }

        $status = $this->readiness->status();
        if (! $status['ready']) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'error' => [
                        'code' => 'schema_not_current',
                        'message' => 'The service is starting up or being upgraded. Please retry shortly.',
                    ],
                ], 503);
            }

            return response('Service unavailable while database migrations are pending.', 503);
        }

        return $next($request);
    }
}
