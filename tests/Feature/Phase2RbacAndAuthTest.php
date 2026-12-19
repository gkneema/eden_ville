<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Organization;
use App\Models\OrganizationMembership;
use App\Models\Project;
use App\Models\ProjectMembership;
use App\Models\User;
use App\Services\AccessControlService;
use App\Services\AuditLogger;
use Database\Seeders\EfiosFoundationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use RuntimeException;
use Tests\TestCase;

class Phase2RbacAndAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeded_foundation_creates_root_organization_owner_and_starter_project(): void
    {
        $this->seed(EfiosFoundationSeeder::class);

        $org = Organization::where('slug', 'edenville-constructions')->firstOrFail();
        $owner = User::where('email', 'admin@edenville.co.ke')->firstOrFail();

        $this->assertSame('ACTIVE', $org->status);
        $this->assertTrue($org->is_public_default);
        $this->assertSame(User::ROLE_ADMIN, $owner->role);
        $this->assertDatabaseHas('organization_memberships', [
            'organization_id' => $org->id,
            'user_id' => $owner->id,
            'organization_role' => OrganizationMembership::ROLE_OWNER,
            'is_active' => true,
        ]);
        $this->assertDatabaseHas('projects', [
            'organization_id' => $org->id,
            'code' => 'EDV-2026-001',
        ]);
    }

    public function test_dual_boundary_rbac_blocks_incompatible_org_role_and_stale_project_grants(): void
    {
        $this->seed(EfiosFoundationSeeder::class);

        $org = Organization::where('slug', 'edenville-constructions')->firstOrFail();
        $project = Project::where('organization_id', $org->id)->firstOrFail();

        $viewerAdmin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'email' => 'viewer.admin@edenville.co.ke',
            'is_active' => true,
        ]);

        // Global ADMIN with only VIEWER org role must NOT gain org admin or project access.
        OrganizationMembership::create([
            'organization_id' => $org->id,
            'user_id' => $viewerAdmin->id,
            'organization_role' => OrganizationMembership::ROLE_VIEWER,
            'is_active' => true,
        ]);

        // Even an active stale project membership must NOT bypass org boundary for internal roles.
        ProjectMembership::create([
            'project_id' => $project->id,
            'user_id' => $viewerAdmin->id,
            'project_role' => ProjectMembership::ROLE_PROJECT_MANAGER,
            'is_active' => true,
        ]);

        $access = app(AccessControlService::class);
        $this->assertFalse($access->canAccessOrganization($viewerAdmin, $org->id));
        $this->assertFalse($access->isOrganizationAdmin($viewerAdmin, $org->id));
        $this->assertFalse($access->canAccessProject($viewerAdmin, $project));

        $this->actingAs($viewerAdmin)
            ->withSession(['efios_session_version' => 1])
            ->get('/admin')
            ->assertStatus(403);

        $this->actingAs($viewerAdmin)
            ->withSession(['efios_session_version' => 1])
            ->getJson('/api/admin/context')
            ->assertStatus(404);
    }

    public function test_external_project_isolation_blocks_cross_tenant_and_cross_project_idor(): void
    {
        $this->seed(EfiosFoundationSeeder::class);

        $orgA = Organization::where('slug', 'edenville-constructions')->firstOrFail();
        $orgB = Organization::create([
            'name' => 'Coast Subsidiary',
            'slug' => 'coast-subsidiary',
            'status' => Organization::STATUS_ACTIVE,
        ]);

        $projectA = Project::where('organization_id', $orgA->id)->firstOrFail();
        $projectB = Project::create([
            'organization_id' => $orgB->id,
            'code' => 'CST-2026-009',
            'name' => 'Mombasa Port Warehouse',
            'status' => 'ACTIVE',
            'country_code' => 'KE',
        ]);

        $clientUser = User::factory()->create([
            'role' => User::ROLE_CLIENT,
            'email' => 'client.a@example.ke',
            'is_active' => true,
        ]);

        ProjectMembership::create([
            'project_id' => $projectA->id,
            'user_id' => $clientUser->id,
            'project_role' => ProjectMembership::ROLE_CLIENT,
            'is_active' => true,
        ]);

        $this->actingAs($clientUser)
            ->withSession(['efios_session_version' => 1])
            ->get('/portal')
            ->assertStatus(200)
            ->assertSee($projectA->code, false)
            ->assertDontSee($projectB->code, false);

        $this->actingAs($clientUser)
            ->withSession(['efios_session_version' => 1])
            ->get(route('portal.projects.show', $projectA))
            ->assertStatus(200);

        $this->actingAs($clientUser)
            ->withSession(['efios_session_version' => 1])
            ->get(route('portal.projects.show', $projectB))
            ->assertStatus(404);
    }

    public function test_login_lockout_session_version_revocation_and_password_rotation(): void
    {
        $this->seed(EfiosFoundationSeeder::class);
        RateLimiter::clear('login');

        $user = User::factory()->create([
            'role' => User::ROLE_CLIENT,
            'email' => 'lock.test@edenville.co.ke',
            'password' => Hash::make('StrongPass123!'),
            'is_active' => true,
        ]);

        for ($i = 0; $i < 5; $i++) {
            RateLimiter::clear('127.0.0.1');
            RateLimiter::clear('127.0.0.1|lock.test@edenville.co.ke');
            $this->post('/login', [
                'email' => 'lock.test@edenville.co.ke',
                'password' => 'WrongPassword1!',
            ])->assertSessionHasErrors('email');
        }

        $user->refresh();
        $this->assertSame(5, $user->failed_login_attempts);
        $this->assertNotNull($user->locked_until);

        // Even valid password must be blocked while locked
        RateLimiter::clear('127.0.0.1');
        RateLimiter::clear('127.0.0.1|lock.test@edenville.co.ke');
        $this->post('/login', [
            'email' => 'lock.test@edenville.co.ke',
            'password' => 'StrongPass123!',
        ])->assertSessionHasErrors('email');

        // Unlock cleanly and sign in via POST
        $user->forceFill(['failed_login_attempts' => 0, 'locked_until' => null])->save();
        RateLimiter::clear('127.0.0.1');
        RateLimiter::clear('127.0.0.1|lock.test@edenville.co.ke');

        $this->post('/login', [
            'email' => 'lock.test@edenville.co.ke',
            'password' => 'StrongPass123!',
        ])->assertRedirect(route('portal.index'));

        // Password change rotates session_version and revokes session
        $this->post('/account/change-password', [
            'current_password' => 'StrongPass123!',
            'password' => 'BetterPass456!',
            'password_confirmation' => 'BetterPass456!',
        ])->assertRedirect(route('login'));

        $this->assertSame(2, $user->fresh()->session_version);

        // Stale session_version is immediately invalidated
        $this->actingAs($user->fresh())
            ->withSession(['efios_session_version' => 1])
            ->get('/portal')
            ->assertRedirect(route('login'));
    }

    public function test_cross_org_admin_isolation_last_admin_guard_and_org_cycle_prevention(): void
    {
        $this->seed(EfiosFoundationSeeder::class);

        $orgA = Organization::where('slug', 'edenville-constructions')->firstOrFail();
        $rootOwner = User::where('email', 'admin@edenville.co.ke')->firstOrFail();

        $orgB = Organization::create([
            'name' => 'Rift Valley Civils',
            'slug' => 'rift-valley-civils',
            'status' => Organization::STATUS_ACTIVE,
        ]);

        // Scoped admin ONLY in Org B (not root owner)
        $scopedAdminB = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'email' => 'admin.b@edenville.co.ke',
            'is_active' => true,
        ]);
        OrganizationMembership::create([
            'organization_id' => $orgB->id,
            'user_id' => $scopedAdminB->id,
            'organization_role' => OrganizationMembership::ROLE_ADMIN,
            'is_active' => true,
        ]);

        // Shared user present in BOTH Org A and Org B
        $sharedUser = User::factory()->create([
            'role' => User::ROLE_STAFF,
            'email' => 'shared.eng@edenville.co.ke',
            'is_active' => true,
        ]);
        OrganizationMembership::create([
            'organization_id' => $orgA->id,
            'user_id' => $sharedUser->id,
            'organization_role' => OrganizationMembership::ROLE_STAFF,
            'is_active' => true,
        ]);
        OrganizationMembership::create([
            'organization_id' => $orgB->id,
            'user_id' => $sharedUser->id,
            'organization_role' => OrganizationMembership::ROLE_STAFF,
            'is_active' => true,
        ]);

        // Non-root Org B admin cannot alter account-wide role or reset password of multi-org user
        $this->actingAs($scopedAdminB)
            ->withSession(['efios_session_version' => 1, 'efios_active_organization_id' => $orgB->id])
            ->patch(route('admin.users.update', $sharedUser), [
                'name' => $sharedUser->name,
                'role' => User::ROLE_CLIENT,
                'is_active' => '1',
                'org_membership_active' => '1',
            ])
            ->assertSessionHasErrors('user');

        $this->actingAs($scopedAdminB)
            ->withSession(['efios_session_version' => 1, 'efios_active_organization_id' => $orgB->id])
            ->post(route('admin.users.reset-password', $sharedUser))
            ->assertSessionHasErrors('user');

        // Cannot demote the last active admin of Org B
        $this->actingAs($scopedAdminB)
            ->withSession(['efios_session_version' => 1, 'efios_active_organization_id' => $orgB->id])
            ->patch(route('admin.users.update', $scopedAdminB), [
                'name' => $scopedAdminB->name,
                'role' => User::ROLE_STAFF,
                'organization_role' => OrganizationMembership::ROLE_STAFF,
                'is_active' => '1',
                'org_membership_active' => '1',
            ])
            ->assertSessionHasErrors('user');

        // Organization cycle check blocks setting Org A parent to Org B if Org B parent is Org A
        $this->actingAs($rootOwner)
            ->withSession(['efios_session_version' => 1, 'efios_active_organization_id' => $orgA->id])
            ->patch(route('admin.organizations.update', $orgB), [
                'parent_organization_id' => $orgA->id,
                'status' => 'ACTIVE',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame($orgA->id, $orgB->fresh()->parent_organization_id);

        $this->actingAs($rootOwner)
            ->withSession(['efios_session_version' => 1, 'efios_active_organization_id' => $orgA->id])
            ->patch(route('admin.organizations.update', $orgA), [
                'parent_organization_id' => $orgB->id,
                'status' => 'ACTIVE',
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('parent_organization_id');
    }

    public function test_audit_trail_redacts_secrets_is_immutable_and_views_enforce_strict_csp(): void
    {
        $this->seed(EfiosFoundationSeeder::class);

        $org = Organization::where('slug', 'edenville-constructions')->firstOrFail();
        $owner = User::where('email', 'admin@edenville.co.ke')->firstOrFail();

        $entry = app(AuditLogger::class)->record(
            $org->id,
            'security.test_event',
            'user',
            $owner->id,
            ['password' => 'SuperSecret123!', 'token' => 'bearer_abc', 'label' => 'safe'],
            $owner->id
        );

        $this->assertStringNotContainsString('SuperSecret123!', (string) $entry->detail_json);
        $this->assertStringNotContainsString('bearer_abc', (string) $entry->detail_json);
        $this->assertStringContainsString('[REDACTED]', (string) $entry->detail_json);

        $chain = AuditLogger::verifyChain();
        $this->assertTrue($chain['valid']);

        // Append-only enforcement
        $caughtUpdate = false;
        try {
            $entry->update(['action' => 'tampered']);
        } catch (RuntimeException) {
            $caughtUpdate = true;
        }
        $this->assertTrue($caughtUpdate);

        $caughtDelete = false;
        try {
            $entry->delete();
        } catch (RuntimeException) {
            $caughtDelete = true;
        }
        $this->assertTrue($caughtDelete);

        // Strict CSP & zero inline HTML attributes on all Phase 2 pages
        foreach (['/login'] as $guestRoute) {
            $res = $this->get($guestRoute);
            $res->assertStatus(200);
            $this->assertStrictWebCsp($res->headers->get('Content-Security-Policy'), $res->getContent());
        }

        foreach (['/portal', '/admin', '/admin/organizations', '/admin/users', '/admin/audit-logs'] as $authRoute) {
            $res = $this->actingAs($owner)
                ->withSession(['efios_session_version' => 1])
                ->get($authRoute);
            $res->assertStatus(200);
            $this->assertStrictWebCsp($res->headers->get('Content-Security-Policy'), $res->getContent());
        }
    }

    private function assertStrictWebCsp(?string $csp, string $html): void
    {
        $this->assertNotNull($csp);
        $this->assertStringContainsString("default-src 'self'", $csp);
        $this->assertStringContainsString("script-src 'self' 'nonce-", $csp);
        $this->assertStringNotContainsString("'unsafe-inline'", $csp);
        $this->assertStringNotContainsString("'unsafe-eval'", $csp);
        $this->assertDoesNotMatchRegularExpression('/\sstyle\s*=/i', $html);
        $this->assertDoesNotMatchRegularExpression('/\bon[a-z]+\s*=/i', $html);
        $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*src=)[^>]*>/i', $html);
    }
}
