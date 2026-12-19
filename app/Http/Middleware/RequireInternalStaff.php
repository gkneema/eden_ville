<?php

namespace App\Http\Middleware;

use App\Services\AccessControlService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireInternalStaff
{
    public function __construct(private readonly AccessControlService $access)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user) {
            return redirect()->route('login');
        }

        $organization = $this->access->resolveActiveOrganization($user, $request);
        if (! $organization || ! $this->access->isOrganizationStaffOrAdmin($user, $organization->id)) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'error' => [
                        'code' => 'organization_not_found',
                        'message' => 'Organization not found or staff access is not permitted.',
                    ],
                ], 404);
            }

            abort(403, 'Compatible active organization staff or administrator membership is required.');
        }

        $request->attributes->set('efios_active_org', $organization);

        return $next($request);
    }
}
