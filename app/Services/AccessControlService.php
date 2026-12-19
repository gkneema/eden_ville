<?php

namespace App\Services;

use App\Models\Organization;
use App\Models\OrganizationMembership;
use App\Models\Project;
use App\Models\ProjectMembership;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class AccessControlService
{
    /**
     * Global account role must pair with a compatible explicit active organisation grant.
     *
     * @var array<string, list<string>>
     */
    public const ORG_ROLE_COMPATIBILITY = [
        User::ROLE_ADMIN => [OrganizationMembership::ROLE_OWNER, OrganizationMembership::ROLE_ADMIN],
        User::ROLE_STAFF => [OrganizationMembership::ROLE_STAFF],
        User::ROLE_FINANCE => [OrganizationMembership::ROLE_FINANCE],
        User::ROLE_PROCUREMENT => [OrganizationMembership::ROLE_PROCUREMENT],
    ];

    public function organizationMembership(User $user, int $organizationId): ?OrganizationMembership
    {
        if (! $user->is_active || $organizationId < 1) {
            return null;
        }

        return OrganizationMembership::query()
            ->where('organization_id', $organizationId)
            ->where('user_id', $user->id)
            ->where('is_active', true)
            ->whereHas('organization', fn (Builder $q) => $q->where('status', Organization::STATUS_ACTIVE))
            ->first();
    }

    public function canAccessOrganization(User $user, int $organizationId): bool
    {
        if (! $user->is_active) {
            return false;
        }

        $membership = $this->organizationMembership($user, $organizationId);
        if (! $membership) {
            return false;
        }

        $compatible = self::ORG_ROLE_COMPATIBILITY[$user->role] ?? [];

        return in_array($membership->organization_role, $compatible, true);
    }

    public function isOrganizationAdmin(User $user, int $organizationId): bool
    {
        if (! $user->is_active || $user->role !== User::ROLE_ADMIN) {
            return false;
        }

        $membership = $this->organizationMembership($user, $organizationId);

        return $membership !== null
            && in_array($membership->organization_role, [
                OrganizationMembership::ROLE_OWNER,
                OrganizationMembership::ROLE_ADMIN,
            ], true);
    }

    public function isOrganizationStaffOrAdmin(User $user, int $organizationId): bool
    {
        if (! $user->is_active || ! in_array($user->role, User::INTERNAL_ROLES, true)) {
            return false;
        }

        return $this->canAccessOrganization($user, $organizationId);
    }

    public function isPlatformRootOwner(User $user): bool
    {
        if (! $user->is_active || $user->role !== User::ROLE_ADMIN) {
            return false;
        }

        return OrganizationMembership::query()
            ->where('user_id', $user->id)
            ->where('is_active', true)
            ->where('organization_role', OrganizationMembership::ROLE_OWNER)
            ->whereHas('organization', fn (Builder $q) => $q
                ->where('status', Organization::STATUS_ACTIVE)
                ->where('is_public_default', true))
            ->exists();
    }

    public function resolveActiveOrganization(User $user, ?Request $request = null): ?Organization
    {
        if (! $user->is_active) {
            return null;
        }

        $requestedHeader = $request?->header('X-Organization-ID');
        $requestedSession = $request?->session()?->get('efios_active_organization_id');
        $requested = $requestedHeader !== null && $requestedHeader !== ''
            ? $requestedHeader
            : $requestedSession;

        if ($requested !== null && $requested !== '') {
            if (! ctype_digit((string) $requested) || (int) $requested < 1) {
                return null;
            }

            $orgId = (int) $requested;

            return $this->canAccessOrganization($user, $orgId)
                ? Organization::query()->where('id', $orgId)->active()->first()
                : null;
        }

        $compatible = self::ORG_ROLE_COMPATIBILITY[$user->role] ?? [];
        if ($compatible === []) {
            return null;
        }

        $defaultSlug = (string) config('efios.public_organization_slug', 'edenville-constructions');

        $preferred = Organization::query()
            ->active()
            ->where('slug', $defaultSlug)
            ->whereHas('memberships', fn (Builder $q) => $q
                ->where('user_id', $user->id)
                ->where('is_active', true)
                ->whereIn('organization_role', $compatible))
            ->first();

        if ($preferred) {
            return $preferred;
        }

        return Organization::query()
            ->active()
            ->whereHas('memberships', fn (Builder $q) => $q
                ->where('user_id', $user->id)
                ->where('is_active', true)
                ->whereIn('organization_role', $compatible))
            ->orderBy('id')
            ->first();
    }

    public function canAccessProject(User $user, Project $project): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($user->isInternalOrgRole()) {
            return $this->canAccessOrganization($user, $project->organization_id);
        }

        return ProjectMembership::query()
            ->where('project_id', $project->id)
            ->where('user_id', $user->id)
            ->where('is_active', true)
            ->whereHas('project.organization', fn (Builder $q) => $q->where('status', Organization::STATUS_ACTIVE))
            ->exists();
    }

    public function accessibleProjectsQuery(User $user, ?int $organizationId = null): Builder
    {
        $query = Project::query()->with(['organization', 'client']);

        if (! $user->is_active) {
            return $query->whereRaw('1 = 0');
        }

        if ($user->isInternalOrgRole()) {
            $compatible = self::ORG_ROLE_COMPATIBILITY[$user->role] ?? [];
            $query->whereIn('organization_id', function ($sub) use ($user, $compatible) {
                $sub->select('om.organization_id')
                    ->from('organization_memberships as om')
                    ->join('organizations as o', 'o.id', '=', 'om.organization_id')
                    ->where('om.user_id', $user->id)
                    ->where('om.is_active', true)
                    ->whereIn('om.organization_role', $compatible)
                    ->where('o.status', Organization::STATUS_ACTIVE);
            });

            if ($organizationId !== null) {
                $query->where('organization_id', $organizationId);
            }

            return $query;
        }

        return $query->whereIn('id', function ($sub) use ($user) {
            $sub->select('project_id')
                ->from('project_memberships')
                ->where('user_id', $user->id)
                ->where('is_active', true);
        })->whereHas('organization', fn (Builder $q) => $q->where('status', Organization::STATUS_ACTIVE));
    }

    public function hasOtherActiveOrganizationAccess(User $targetUser, int $currentOrgId): bool
    {
        $otherOrgGrant = OrganizationMembership::query()
            ->where('user_id', $targetUser->id)
            ->where('organization_id', '!=', $currentOrgId)
            ->where('is_active', true)
            ->exists();

        if ($otherOrgGrant) {
            return true;
        }

        return ProjectMembership::query()
            ->where('user_id', $targetUser->id)
            ->where('is_active', true)
            ->whereHas('project', fn (Builder $q) => $q->where('organization_id', '!=', $currentOrgId))
            ->exists();
    }

    public function wouldCreateOrganizationCycle(?Organization $org, ?int $proposedParentId): bool
    {
        if ($proposedParentId === null) {
            return false;
        }

        if ($org && (int) $org->id === $proposedParentId) {
            return true;
        }

        $visited = $org ? [(int) $org->id => true] : [];
        $currentId = $proposedParentId;

        while ($currentId !== null) {
            if (isset($visited[$currentId])) {
                return true;
            }
            $visited[$currentId] = true;
            $parent = Organization::query()->select(['id', 'parent_organization_id'])->find($currentId);
            $currentId = $parent?->parent_organization_id;
        }

        return false;
    }

    public function compatibleOrgRoleForAccountRole(string $accountRole): ?string
    {
        return match ($accountRole) {
            User::ROLE_ADMIN => OrganizationMembership::ROLE_ADMIN,
            User::ROLE_STAFF => OrganizationMembership::ROLE_STAFF,
            User::ROLE_FINANCE => OrganizationMembership::ROLE_FINANCE,
            User::ROLE_PROCUREMENT => OrganizationMembership::ROLE_PROCUREMENT,
            default => null,
        };
    }
}
