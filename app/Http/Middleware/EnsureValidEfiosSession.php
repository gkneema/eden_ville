<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureValidEfiosSession
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return $this->unauthenticatedResponse($request, 'Authentication required.');
        }

        $sessionVersion = $request->session()->get('efios_session_version');
        if (! $user->is_active || (int) $sessionVersion !== (int) $user->session_version) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return $this->unauthenticatedResponse($request, 'Your session was revoked or your account was deactivated.');
        }

        return $next($request);
    }

    private function unauthenticatedResponse(Request $request, string $message): Response
    {
        if ($request->is('api/*') || $request->expectsJson()) {
            return response()->json([
                'error' => [
                    'code' => 'authentication_required',
                    'message' => $message,
                ],
            ], 401);
        }

        return redirect()->route('login')->withErrors(['email' => $message]);
    }
}
