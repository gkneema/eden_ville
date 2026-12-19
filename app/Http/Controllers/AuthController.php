<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AccessControlService;
use App\Services\AuditLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    private const DUMMY_HASH = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';

    public function showLogin(Request $request, AccessControlService $access): View|RedirectResponse
    {
        if ($user = $request->user()) {
            $activeOrg = $access->resolveActiveOrganization($user, $request);
            if ($activeOrg && $access->isOrganizationAdmin($user, $activeOrg->id)) {
                return redirect()->route('admin.dashboard');
            }

            return redirect()->route('portal.index');
        }

        return view('auth.login', [
            'title' => 'Sign In · '.config('efios.site_name'),
        ]);
    }

    public function login(Request $request, AccessControlService $access, AuditLogger $audit): JsonResponse|RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email', 'max:190'],
            'password' => ['required', 'string', 'max:200'],
        ]);

        $email = strtolower(trim($credentials['email']));
        $user = User::query()->where('email', $email)->first();

        if (! $user) {
            Hash::check($credentials['password'], self::DUMMY_HASH);

            return $this->failedLoginResponse($request, 'Incorrect email or password.', 401);
        }

        $activeOrgId = $access->resolveActiveOrganization($user, $request)?->id;

        if (! $user->is_active) {
            $audit->record($activeOrgId, 'auth.login_inactive_blocked', 'user', $user->id, ['email' => $email], $user->id, $request);

            return $this->failedLoginResponse($request, 'This account is inactive. Contact an administrator.', 403);
        }

        if ($user->isLocked()) {
            $audit->record($activeOrgId, 'auth.login_locked_blocked', 'user', $user->id, ['email' => $email], $user->id, $request);

            return $this->failedLoginResponse($request, 'Account temporarily locked after repeated failures. Try again later.', 423);
        }

        if (! Hash::check($credentials['password'], $user->password)) {
            $attempts = (int) $user->failed_login_attempts + 1;
            $updates = ['failed_login_attempts' => $attempts];
            if ($attempts >= 5) {
                $updates['locked_until'] = now()->addMinutes(15);
            }
            $user->forceFill($updates)->save();

            $audit->record(
                $activeOrgId,
                $attempts >= 5 ? 'auth.login_locked' : 'auth.login_failed',
                'user',
                $user->id,
                ['email' => $email, 'attempt' => $attempts],
                $user->id,
                $request
            );

            return $this->failedLoginResponse($request, 'Incorrect email or password.', 401);
        }

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->forget('efios_active_organization_id');
        $request->session()->put('efios_session_version', (int) $user->session_version);

        $user->forceFill([
            'failed_login_attempts' => 0,
            'locked_until' => null,
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ])->save();

        $audit->record($activeOrgId, 'auth.login', 'user', $user->id, ['role' => $user->role], $user->id, $request);

        $isAdmin = $activeOrgId !== null && $access->isOrganizationAdmin($user, $activeOrgId);

        if ($request->is('api/*') || $request->expectsJson()) {
            return response()->json([
                'user' => [
                    'id' => $user->id,
                    'email' => $user->email,
                    'name' => $user->name,
                    'role' => $user->role,
                ],
                'activeOrganizationId' => $activeOrgId,
            ]);
        }

        return redirect()->intended($isAdmin ? route('admin.dashboard') : route('portal.index'));
    }

    public function logout(Request $request, AccessControlService $access, AuditLogger $audit): JsonResponse|RedirectResponse
    {
        if ($user = $request->user()) {
            $activeOrgId = $access->resolveActiveOrganization($user, $request)?->id;
            $audit->record($activeOrgId, 'auth.logout', 'user', $user->id, [], $user->id, $request);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->is('api/*') || $request->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return redirect()->route('login')->with('status', 'Signed out cleanly.');
    }

    public function me(Request $request, AccessControlService $access): JsonResponse
    {
        $user = $request->user();
        if (! $user) {
            return response()->json(['user' => null]);
        }

        return response()->json([
            'user' => [
                'id' => $user->id,
                'email' => $user->email,
                'name' => $user->name,
                'role' => $user->role,
            ],
            'activeOrganizationId' => $access->resolveActiveOrganization($user, $request)?->id,
        ]);
    }

    public function changePassword(Request $request, AccessControlService $access, AuditLogger $audit): JsonResponse|RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'current_password' => ['required', 'string', 'max:200'],
            'password' => ['required', 'string', 'confirmed', Password::min(10)->mixedCase()->numbers()],
        ]);

        if (! Hash::check($validated['current_password'], $user->password)) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'error' => ['code' => 'invalid_credentials', 'message' => 'Your current password is incorrect.'],
                ], 401);
            }

            return back()->withErrors(['current_password' => 'Your current password is incorrect.']);
        }

        $activeOrgId = $access->resolveActiveOrganization($user, $request)?->id;

        DB::transaction(function () use ($user, $validated) {
            $user->forceFill([
                'password' => Hash::make($validated['password']),
                'session_version' => (int) $user->session_version + 1,
            ])->save();

            DB::table('sessions')->where('user_id', $user->id)->delete();
        });

        $audit->record($activeOrgId, 'auth.password_changed', 'user', $user->id, [], $user->id, $request);

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->is('api/*') || $request->expectsJson()) {
            return response()->json(['ok' => true, 'reauthenticationRequired' => true]);
        }

        return redirect()->route('login')->with('status', 'Password updated. All active sessions have been rotated—please sign in again.');
    }

    private function failedLoginResponse(Request $request, string $message, int $status): JsonResponse|RedirectResponse
    {
        if ($request->is('api/*') || $request->expectsJson()) {
            return response()->json([
                'error' => [
                    'code' => $status === 423 ? 'account_locked' : 'invalid_credentials',
                    'message' => $message,
                ],
            ], $status);
        }

        return back()->withErrors(['email' => $message])->onlyInput('email');
    }
}
