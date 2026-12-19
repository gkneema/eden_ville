<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Client;
use App\Models\EmailOutbox;
use App\Models\Organization;
use App\Models\OrganizationMembership;
use App\Models\Project;
use App\Models\ProjectMembership;
use App\Models\User;
use App\Services\AccessControlService;
use App\Services\AuditLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AdminWorkspaceController extends Controller
{
    public function dashboard(Request $request, AccessControlService $access): View
    {
        $user = $request->user();
        /** @var Organization $activeOrg */
        $activeOrg = $request->attributes->get('efios_active_org');

        $accessibleOrgs = Organization::query()
            ->active()
            ->whereHas('memberships', fn (Builder $q) => $q
                ->where('user_id', $user->id)
                ->where('is_active', true)
                ->whereIn('organization_role', [OrganizationMembership::ROLE_OWNER, OrganizationMembership::ROLE_ADMIN]))
            ->orderBy('id')
            ->get();

        $clients = Client::query()
            ->where('organization_id', $activeOrg->id)
            ->orderBy('name')
            ->get();

        $projects = Project::query()
            ->with('client')
            ->where('organization_id', $activeOrg->id)
            ->orderByDesc('id')
            ->get();

        $memberCount = OrganizationMembership::query()
            ->where('organization_id', $activeOrg->id)
            ->where('is_active', true)
            ->count();

        $pendingOutbox = EmailOutbox::query()
            ->where('status', EmailOutbox::STATUS_PENDING)
            ->count();

        $recentAudits = AuditLog::query()
            ->with('actor')
            ->where('organization_id', $activeOrg->id)
            ->orderByDesc('id')
            ->limit(8)
            ->get();

        $chainStatus = AuditLogger::verifyChain();

        return view('admin.dashboard', [
            'title' => 'EFIOS Governance Console · '.config('efios.site_name'),
            'currentAdmin' => $user,
            'activeOrg' => $activeOrg,
            'accessibleOrgs' => $accessibleOrgs,
            'clients' => $clients,
            'projects' => $projects,
            'stats' => [
                'active_members' => $memberCount,
                'clients' => $clients->count(),
                'projects' => $projects->count(),
                'outbox_pending' => $pendingOutbox,
                'audit_events' => AuditLog::query()->where('organization_id', $activeOrg->id)->count(),
            ],
            'recentAudits' => $recentAudits,
            'chainStatus' => $chainStatus,
        ]);
    }

    public function switchOrganization(Request $request, AccessControlService $access, AuditLogger $audit): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'organization_id' => ['required', 'integer', 'min:1'],
        ]);

        $targetOrgId = (int) $validated['organization_id'];
        if (! $access->isOrganizationAdmin($user, $targetOrgId)) {
            abort(404, 'Organization not found or administrative access is not permitted.');
        }

        $request->session()->put('efios_active_organization_id', $targetOrgId);
        $audit->record($targetOrgId, 'org.context_switched', 'organization', $targetOrgId, [], $user->id, $request);

        return redirect()->route('admin.dashboard')->with('status', 'Switched active organization boundary.');
    }

    public function organizations(Request $request, AccessControlService $access): View
    {
        $user = $request->user();
        /** @var Organization $activeOrg */
        $activeOrg = $request->attributes->get('efios_active_org');

        $organizations = Organization::query()
            ->with('parent')
            ->withCount(['memberships', 'projects', 'clients'])
            ->whereHas('memberships', fn (Builder $q) => $q
                ->where('user_id', $user->id)
                ->where('is_active', true)
                ->whereIn('organization_role', [OrganizationMembership::ROLE_OWNER, OrganizationMembership::ROLE_ADMIN]))
            ->orderBy('id')
            ->get();

        return view('admin.organizations', [
            'title' => 'Organizations & Hierarchy · '.config('efios.site_name'),
            'currentAdmin' => $user,
            'activeOrg' => $activeOrg,
            'organizations' => $organizations,
            'isRootOwner' => $access->isPlatformRootOwner($user),
        ]);
    }

    public function storeOrganization(Request $request, AccessControlService $access, AuditLogger $audit): RedirectResponse
    {
        $user = $request->user();
        if (! $access->isPlatformRootOwner($user)) {
            abort(403, 'Only an active principal organization owner may provision additional tenant organizations.');
        }

        $rawSlug = trim((string) $request->input('slug', ''));
        $normalizedSlug = Str::slug($rawSlug !== '' ? $rawSlug : (string) $request->input('name', ''));

        $validated = validator(array_merge($request->all(), ['slug' => $normalizedSlug]), [
            'name' => ['required', 'string', 'max:160'],
            'slug' => ['required', 'string', 'max:120', 'unique:organizations,slug'],
            'parent_organization_id' => ['nullable', 'integer', 'exists:organizations,id'],
        ])->validate();

        $parentId = isset($validated['parent_organization_id']) ? (int) $validated['parent_organization_id'] : null;
        if ($access->wouldCreateOrganizationCycle(null, $parentId)) {
            return back()->withErrors(['parent_organization_id' => 'Organization hierarchy cycle detected.']);
        }

        $org = DB::transaction(function () use ($validated, $parentId, $user) {
            $org = Organization::query()->create([
                'name' => trim($validated['name']),
                'slug' => $validated['slug'],
                'parent_organization_id' => $parentId,
                'status' => Organization::STATUS_ACTIVE,
                'is_public_default' => false,
            ]);

            OrganizationMembership::query()->create([
                'organization_id' => $org->id,
                'user_id' => $user->id,
                'organization_role' => OrganizationMembership::ROLE_OWNER,
                'is_active' => true,
                'granted_by' => $user->id,
            ]);

            return $org;
        });

        $audit->record($org->id, 'org.created', 'organization', $org->id, ['slug' => $org->slug], $user->id, $request);

        return redirect()->route('admin.organizations.index')->with('status', "Created tenant organization \"{$org->name}\".");
    }

    public function updateOrganizationHierarchy(Request $request, Organization $organization, AccessControlService $access, AuditLogger $audit): RedirectResponse
    {
        $user = $request->user();
        if (! $access->isPlatformRootOwner($user)) {
            abort(403, 'Only principal root owners may adjust organization hierarchy.');
        }

        $validated = $request->validate([
            'parent_organization_id' => ['nullable', 'integer', 'exists:organizations,id'],
            'status' => ['required', Rule::in([Organization::STATUS_ACTIVE, Organization::STATUS_INACTIVE])],
        ]);

        $parentId = isset($validated['parent_organization_id']) ? (int) $validated['parent_organization_id'] : null;
        if ($access->wouldCreateOrganizationCycle($organization, $parentId)) {
            return back()->withErrors(['parent_organization_id' => 'Rejected: hierarchy update would create a parent-child cycle.']);
        }

        $organization->update([
            'parent_organization_id' => $parentId,
            'status' => $organization->is_public_default ? Organization::STATUS_ACTIVE : $validated['status'],
        ]);

        $audit->record($organization->id, 'org.updated', 'organization', $organization->id, [
            'parent_organization_id' => $parentId,
            'status' => $organization->status,
        ], $user->id, $request);

        return back()->with('status', "Updated hierarchy for \"{$organization->name}\".");
    }

    public function storeClient(Request $request, AuditLogger $audit): RedirectResponse
    {
        $user = $request->user();
        /** @var Organization $activeOrg */
        $activeOrg = $request->attributes->get('efios_active_org');

        $rawSlug = trim((string) $request->input('slug', ''));
        $normalizedSlug = Str::slug($rawSlug !== '' ? $rawSlug : (string) $request->input('name', ''));

        $validated = validator(array_merge($request->all(), ['slug' => $normalizedSlug]), [
            'name' => ['required', 'string', 'max:160'],
            'slug' => [
                'required',
                'string',
                'max:160',
                Rule::unique('clients', 'slug')->where('organization_id', $activeOrg->id),
            ],
            'contact_email' => ['nullable', 'email', 'max:190'],
            'country_code' => ['required', 'string', 'size:2'],
        ])->validate();

        $client = Client::query()->create([
            'organization_id' => $activeOrg->id,
            'name' => trim($validated['name']),
            'slug' => $validated['slug'],
            'contact_email' => $validated['contact_email'] ?? null,
            'country_code' => strtoupper($validated['country_code']),
            'status' => 'ACTIVE',
        ]);

        $audit->record($activeOrg->id, 'client.created', 'client', $client->id, ['slug' => $client->slug], $user->id, $request);

        return redirect()->route('admin.dashboard')->with('status', "Client \"{$client->name}\" added to {$activeOrg->name}.");
    }

    public function storeProject(Request $request, AuditLogger $audit): RedirectResponse
    {
        $user = $request->user();
        /** @var Organization $activeOrg */
        $activeOrg = $request->attributes->get('efios_active_org');

        $code = strtoupper(trim((string) $request->input('code', '')));

        $validated = validator(array_merge($request->all(), ['code' => $code]), [
            'client_id' => [
                'nullable',
                'integer',
                Rule::exists('clients', 'id')->where('organization_id', $activeOrg->id),
            ],
            'code' => [
                'required',
                'string',
                'max:64',
                Rule::unique('projects', 'code')->where('organization_id', $activeOrg->id),
            ],
            'name' => ['required', 'string', 'max:180'],
            'country_code' => ['required', 'string', 'size:2'],
            'location' => ['nullable', 'string', 'max:160'],
            'summary' => ['nullable', 'string', 'max:1000'],
        ])->validate();

        $project = Project::query()->create([
            'organization_id' => $activeOrg->id,
            'client_id' => $validated['client_id'] ?? null,
            'code' => $validated['code'],
            'name' => trim($validated['name']),
            'status' => 'ACTIVE',
            'country_code' => strtoupper($validated['country_code']),
            'location' => $validated['location'] ?? null,
            'summary' => $validated['summary'] ?? null,
        ]);

        $audit->record($activeOrg->id, 'project.created', 'project', $project->id, ['code' => $project->code], $user->id, $request);

        return redirect()->route('admin.dashboard')->with('status', "Project {$project->code} provisioned cleanly.");
    }

    public function users(Request $request): View
    {
        $user = $request->user();
        /** @var Organization $activeOrg */
        $activeOrg = $request->attributes->get('efios_active_org');

        $users = User::query()
            ->with([
                'organizationMemberships' => fn ($q) => $q->where('organization_id', $activeOrg->id),
                'projectMemberships' => fn ($q) => $q->whereHas('project', fn (Builder $pq) => $pq->where('organization_id', $activeOrg->id))->with('project'),
            ])
            ->where(function (Builder $q) use ($activeOrg) {
                $q->whereHas('organizationMemberships', fn (Builder $mq) => $mq->where('organization_id', $activeOrg->id))
                    ->orWhereHas('projectMemberships.project', fn (Builder $pq) => $pq->where('organization_id', $activeOrg->id));
            })
            ->orderBy('id')
            ->get();

        $orgProjects = Project::query()
            ->where('organization_id', $activeOrg->id)
            ->orderBy('code')
            ->get();

        return view('admin.users', [
            'title' => 'Users & Dual-Boundary RBAC · '.config('efios.site_name'),
            'currentAdmin' => $user,
            'activeOrg' => $activeOrg,
            'users' => $users,
            'orgProjects' => $orgProjects,
            'accountRoles' => User::ALL_ROLES,
            'orgRoles' => OrganizationMembership::ALL_ROLES,
            'projectRoles' => ProjectMembership::ALL_ROLES,
        ]);
    }

    public function storeUser(Request $request, AccessControlService $access, AuditLogger $audit): RedirectResponse
    {
        $admin = $request->user();
        /** @var Organization $activeOrg */
        $activeOrg = $request->attributes->get('efios_active_org');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'role' => ['required', Rule::in(User::ALL_ROLES)],
            'organization_role' => ['nullable', Rule::in(OrganizationMembership::ALL_ROLES)],
            'project_id' => [
                'nullable',
                'integer',
                Rule::exists('projects', 'id')->where('organization_id', $activeOrg->id),
            ],
            'project_role' => ['nullable', Rule::in(ProjectMembership::ALL_ROLES)],
            'password' => ['nullable', 'string', Password::min(10)->mixedCase()->numbers()],
        ]);

        $tempPassword = null;
        $rawPassword = $validated['password'] ?? null;
        if (! $rawPassword) {
            $tempPassword = 'Edv!'.Str::random(10).'9a';
            $rawPassword = $tempPassword;
        }

        $targetRole = $validated['role'];
        $defaultOrgRole = $access->compatibleOrgRoleForAccountRole($targetRole);
        $chosenOrgRole = $validated['organization_role'] ?? $defaultOrgRole;

        $created = DB::transaction(function () use ($validated, $rawPassword, $activeOrg, $chosenOrgRole, $admin, $targetRole) {
            $newUser = User::query()->create([
                'name' => trim($validated['name']),
                'email' => strtolower(trim($validated['email'])),
                'role' => $targetRole,
                'password' => Hash::make($rawPassword),
                'is_active' => true,
                'session_version' => 1,
                'failed_login_attempts' => 0,
            ]);

            if ($chosenOrgRole !== null) {
                OrganizationMembership::query()->create([
                    'organization_id' => $activeOrg->id,
                    'user_id' => $newUser->id,
                    'organization_role' => $chosenOrgRole,
                    'is_active' => true,
                    'granted_by' => $admin->id,
                ]);
            }

            if (! empty($validated['project_id'])) {
                ProjectMembership::query()->create([
                    'project_id' => (int) $validated['project_id'],
                    'user_id' => $newUser->id,
                    'project_role' => $validated['project_role'] ?? $targetRole,
                    'is_active' => true,
                    'granted_by' => $admin->id,
                ]);
            }

            return $newUser;
        });

        $audit->record($activeOrg->id, 'user.created', 'user', $created->id, [
            'role' => $created->role,
            'organization_role' => $chosenOrgRole,
        ], $admin->id, $request);

        $flash = redirect()->route('admin.users.index')->with('status', "Account {$created->email} provisioned inside {$activeOrg->name}.");
        if ($tempPassword !== null) {
            $flash->with('temporary_password', $tempPassword);
        }

        return $flash;
    }

    public function updateUser(Request $request, User $user, AccessControlService $access, AuditLogger $audit): RedirectResponse
    {
        $admin = $request->user();
        /** @var Organization $activeOrg */
        $activeOrg = $request->attributes->get('efios_active_org');

        $inScope = OrganizationMembership::query()
            ->where('organization_id', $activeOrg->id)
            ->where('user_id', $user->id)
            ->exists()
            || ProjectMembership::query()
                ->where('user_id', $user->id)
                ->whereHas('project', fn (Builder $pq) => $pq->where('organization_id', $activeOrg->id))
                ->exists();

        if (! $inScope) {
            abort(404, 'User not found in the selected organization.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'role' => ['required', Rule::in(User::ALL_ROLES)],
            'organization_role' => ['nullable', Rule::in(OrganizationMembership::ALL_ROLES)],
            'org_membership_active' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $wantsActive = $request->boolean('is_active');
        $wantsOrgActive = $request->boolean('org_membership_active', true);

        if ((int) $user->id === (int) $admin->id && ! $wantsActive) {
            return back()->withErrors(['user' => 'You cannot deactivate your own administrator account.']);
        }

        $accountWideChange = ($validated['role'] !== $user->role) || ($wantsActive !== $user->is_active);
        if ($accountWideChange && ! $access->isPlatformRootOwner($admin) && $access->hasOtherActiveOrganizationAccess($user, $activeOrg->id)) {
            return back()->withErrors(['user' => 'Cross-organization conflict (409): this user is active in another organization. Account-wide changes require a principal root owner.']);
        }

        DB::transaction(function () use ($user, $validated, $wantsActive, $wantsOrgActive, $activeOrg, $admin) {
            $newOrgRole = $validated['organization_role'] ?? null;
            $willLoseOrgAdmin = $user->role === User::ROLE_ADMIN && (
                $validated['role'] !== User::ROLE_ADMIN
                || ! $wantsActive
                || ! $wantsOrgActive
                || ! in_array($newOrgRole, [OrganizationMembership::ROLE_OWNER, OrganizationMembership::ROLE_ADMIN], true)
            );

            if ($willLoseOrgAdmin) {
                $otherActiveAdmins = OrganizationMembership::query()
                    ->where('organization_id', $activeOrg->id)
                    ->where('user_id', '!=', $user->id)
                    ->where('is_active', true)
                    ->whereIn('organization_role', [OrganizationMembership::ROLE_OWNER, OrganizationMembership::ROLE_ADMIN])
                    ->whereHas('user', fn (Builder $uq) => $uq->where('role', User::ROLE_ADMIN)->where('is_active', true))
                    ->count();

                if ($otherActiveAdmins < 1) {
                    throw ValidationException::withMessages([
                        'user' => 'Cannot demote or deactivate the last active administrator in this organization.',
                    ]);
                }
            }

            $revokeSession = ($validated['role'] !== $user->role) || ! $wantsActive || ! $wantsOrgActive;

            $user->forceFill([
                'name' => trim($validated['name']),
                'role' => $validated['role'],
                'is_active' => $wantsActive,
                'session_version' => $revokeSession ? ((int) $user->session_version + 1) : $user->session_version,
            ])->save();

            if ($revokeSession) {
                DB::table('sessions')->where('user_id', $user->id)->delete();
            }

            if ($newOrgRole !== null) {
                OrganizationMembership::query()->updateOrCreate(
                    [
                        'organization_id' => $activeOrg->id,
                        'user_id' => $user->id,
                    ],
                    [
                        'organization_role' => $newOrgRole,
                        'is_active' => $wantsOrgActive,
                        'granted_by' => $admin->id,
                    ]
                );
            }
        });

        $audit->record($activeOrg->id, 'user.updated', 'user', $user->id, [
            'role' => $validated['role'],
            'organization_role' => $validated['organization_role'] ?? null,
            'is_active' => $wantsActive,
        ], $admin->id, $request);

        return redirect()->route('admin.users.index')->with('status', "Updated boundaries for {$user->email}.");
    }

    public function resetUserPassword(Request $request, User $user, AccessControlService $access, AuditLogger $audit): RedirectResponse
    {
        $admin = $request->user();
        /** @var Organization $activeOrg */
        $activeOrg = $request->attributes->get('efios_active_org');

        $inScope = OrganizationMembership::query()
            ->where('organization_id', $activeOrg->id)
            ->where('user_id', $user->id)
            ->exists()
            || ProjectMembership::query()
                ->where('user_id', $user->id)
                ->whereHas('project', fn (Builder $pq) => $pq->where('organization_id', $activeOrg->id))
                ->exists();

        if (! $inScope) {
            abort(404, 'User not found in the selected organization.');
        }

        if (! $access->isPlatformRootOwner($admin) && $access->hasOtherActiveOrganizationAccess($user, $activeOrg->id)) {
            return back()->withErrors(['user' => 'Cross-organization conflict (409): password resets for multi-organization accounts must be performed by a principal root owner.']);
        }

        $tempPassword = 'Edv!'.Str::random(10).'9a';

        DB::transaction(function () use ($user, $tempPassword) {
            $user->forceFill([
                'password' => Hash::make($tempPassword),
                'session_version' => (int) $user->session_version + 1,
                'failed_login_attempts' => 0,
                'locked_until' => null,
            ])->save();

            DB::table('sessions')->where('user_id', $user->id)->delete();
        });

        $audit->record($activeOrg->id, 'user.password_reset', 'user', $user->id, [], $admin->id, $request);

        return redirect()->route('admin.users.index')
            ->with('status', "Temporary password generated for {$user->email} and all existing sessions revoked.")
            ->with('temporary_password', $tempPassword);
    }

    public function grantProjectMembership(Request $request, AuditLogger $audit): RedirectResponse
    {
        $admin = $request->user();
        /** @var Organization $activeOrg */
        $activeOrg = $request->attributes->get('efios_active_org');

        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'project_id' => [
                'required',
                'integer',
                Rule::exists('projects', 'id')->where('organization_id', $activeOrg->id),
            ],
            'project_role' => ['required', Rule::in(ProjectMembership::ALL_ROLES)],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $membership = ProjectMembership::query()->updateOrCreate(
            [
                'project_id' => (int) $validated['project_id'],
                'user_id' => (int) $validated['user_id'],
            ],
            [
                'project_role' => $validated['project_role'],
                'is_active' => $request->boolean('is_active', true),
                'granted_by' => $admin->id,
            ]
        );

        $audit->record($activeOrg->id, 'project_membership.updated', 'project_membership', $membership->id, [
            'project_id' => $membership->project_id,
            'user_id' => $membership->user_id,
            'project_role' => $membership->project_role,
            'is_active' => $membership->is_active,
        ], $admin->id, $request);

        return redirect()->route('admin.users.index')->with('status', 'Project membership grant saved.');
    }

    public function auditLogs(Request $request): View
    {
        $user = $request->user();
        /** @var Organization $activeOrg */
        $activeOrg = $request->attributes->get('efios_active_org');

        $logs = AuditLog::query()
            ->with('actor')
            ->where(function (Builder $q) use ($activeOrg) {
                $q->where('organization_id', $activeOrg->id)
                    ->orWhereNull('organization_id');
            })
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.audit-logs', [
            'title' => 'Cryptographic Audit Trail · '.config('efios.site_name'),
            'currentAdmin' => $user,
            'activeOrg' => $activeOrg,
            'logs' => $logs,
            'chainStatus' => AuditLogger::verifyChain(),
        ]);
    }
}
