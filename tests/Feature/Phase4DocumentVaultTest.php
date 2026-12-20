<?php

namespace Tests\Feature;

use App\Models\Attachment;
use App\Models\Document;
use App\Models\DocumentApprovalEvent;
use App\Models\Organization;
use App\Models\OrganizationMembership;
use App\Models\Project;
use App\Models\ProjectMembership;
use App\Models\User;
use App\Services\MalwareScannerService;
use Database\Seeders\EfiosFoundationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\RateLimiter;
use RuntimeException;
use Tests\TestCase;
use ZipArchive;

class Phase4DocumentVaultTest extends TestCase
{
    use RefreshDatabase;

    private string $tempVault;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tempVault = sys_get_temp_dir().DIRECTORY_SEPARATOR.'efios_test_vault_'.bin2hex(random_bytes(6));
        File::makeDirectory($this->tempVault, 0755, true);
        config(['efios.vault_dir' => $this->tempVault]);
        MalwareScannerService::$customScanner = null;
    }

    protected function tearDown(): void
    {
        MalwareScannerService::$customScanner = null;
        if (is_dir($this->tempVault)) {
            File::deleteDirectory($this->tempVault);
        }

        parent::tearDown();
    }

    private function setCleanScanner(): void
    {
        MalwareScannerService::$customScanner = fn () => ['status' => 'CLEAN', 'checked_at' => now()];
    }

    private function validPdfUpload(string $name = 'drawing.pdf'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF\n");
    }

    public function test_vault_rejects_disguised_files_zip_slip_infected_uploads_and_strict_missing_scanner(): void
    {
        $this->seed(EfiosFoundationSeeder::class);
        $admin = User::where('email', 'admin@edenville.co.ke')->firstOrFail();

        $this->setCleanScanner();

        // 1. Disguised HTML/PHP script masquerading as .pdf must fail magic-byte verification
        $disguisedPdf = UploadedFile::fake()->createWithContent('evil.pdf', '<html><script>alert(1)</script></html>');
        $this->actingAs($admin)
            ->withSession(['efios_session_version' => 1])
            ->post('/admin/documents', [
                'title' => 'Disguised Spec',
                'doc_number' => 'EDV-SEC-01',
                'revision' => 'P01',
                'document_type' => 'GENERAL',
                'access_level' => 'internal',
                'classification' => 'INTERNAL',
                'file' => $disguisedPdf,
            ])
            ->assertSessionHasErrors('file');

        $this->assertSame(0, Document::count());
        $this->assertEmpty(File::files($this->tempVault));

        // 2. Malicious ZIP containing ../ traversal inside .docx must fail container verification
        if (class_exists(ZipArchive::class)) {
            $zipPath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'bad_docx_'.bin2hex(random_bytes(4)).'.zip';
            $zip = new ZipArchive();
            $zip->open($zipPath, ZipArchive::CREATE);
            $zip->addFromString('[Content_Types].xml', '<Types/>');
            $zip->addFromString('word/document.xml', '<doc/>');
            $zip->addFromString('../../etc/passwd', 'pwned');
            $zip->close();

            try {
                $badDocx = new UploadedFile($zipPath, 'bad.docx', null, null, true);
                $this->actingAs($admin)
                    ->withSession(['efios_session_version' => 1])
                    ->post('/admin/documents', [
                        'title' => 'Traversal Docx',
                        'doc_number' => 'EDV-SEC-02',
                        'revision' => 'P01',
                        'document_type' => 'GENERAL',
                        'access_level' => 'internal',
                        'classification' => 'INTERNAL',
                        'file' => $badDocx,
                    ])
                    ->assertSessionHasErrors('file');
            } finally {
                @unlink($zipPath);
            }

            $this->assertSame(0, Document::count());
        }

        // 3. Infected scan rejects file immediately and deletes stored binary
        MalwareScannerService::$customScanner = fn () => ['status' => 'INFECTED', 'checked_at' => now()];
        $this->actingAs($admin)
            ->withSession(['efios_session_version' => 1])
            ->post('/admin/documents', [
                'title' => 'Infected Payload',
                'doc_number' => 'EDV-SEC-03',
                'revision' => 'P01',
                'document_type' => 'GENERAL',
                'access_level' => 'internal',
                'classification' => 'INTERNAL',
                'file' => $this->validPdfUpload('infected.pdf'),
            ])
            ->assertSessionHasErrors('file');

        $this->assertSame(0, Document::count());
        $this->assertEmpty(File::files($this->tempVault));

        // 4. Fail closed (503) when REQUIRE_MALWARE_SCAN=true and scanner returns PENDING
        config(['efios.require_malware_scan' => true]);
        MalwareScannerService::$customScanner = fn () => ['status' => 'PENDING', 'checked_at' => null];
        $this->actingAs($admin)
            ->withSession(['efios_session_version' => 1])
            ->post('/admin/documents', [
                'title' => 'Scanner Offline Test',
                'doc_number' => 'EDV-SEC-04',
                'revision' => 'P01',
                'document_type' => 'GENERAL',
                'access_level' => 'internal',
                'classification' => 'INTERNAL',
                'file' => $this->validPdfUpload('strict.pdf'),
            ])
            ->assertStatus(503);

        $this->assertSame(0, Document::count());
        $this->assertEmpty(File::files($this->tempVault));
    }

    public function test_four_eyes_workflow_enforces_three_distinct_humans_and_immutable_sha256_events(): void
    {
        $this->seed(EfiosFoundationSeeder::class);
        $org = Organization::where('slug', 'edenville-constructions')->firstOrFail();
        $project = Project::where('organization_id', $org->id)->firstOrFail();

        $uploaderA = User::where('email', 'admin@edenville.co.ke')->firstOrFail();

        $reviewerB = User::factory()->create([
            'role' => User::ROLE_CONSULTANT,
            'email' => 'consultant.b@example.ke',
            'is_active' => true,
        ]);
        ProjectMembership::create([
            'project_id' => $project->id,
            'user_id' => $reviewerB->id,
            'project_role' => ProjectMembership::ROLE_ENGINEER,
            'is_active' => true,
        ]);

        $releaserC = User::factory()->create([
            'role' => User::ROLE_STAFF,
            'email' => 'releaser.c@edenville.co.ke',
            'is_active' => true,
        ]);
        OrganizationMembership::create([
            'organization_id' => $org->id,
            'user_id' => $releaserC->id,
            'organization_role' => OrganizationMembership::ROLE_STAFF,
            'is_active' => true,
        ]);

        // Upload initially with PENDING scanner (REQUIRE_MALWARE_SCAN=false)
        MalwareScannerService::$customScanner = fn () => ['status' => 'PENDING', 'checked_at' => null];
        $this->actingAs($uploaderA)
            ->withSession(['efios_session_version' => 1])
            ->post('/admin/documents', [
                'title' => 'Structural Foundation Drawing',
                'doc_number' => 'EDV-STR-101',
                'revision' => 'P01',
                'document_type' => 'STRUCTURAL',
                'access_level' => 'client',
                'classification' => 'CLIENT_CONFIDENTIAL',
                'project_id' => $project->id,
                'file' => $this->validPdfUpload('foundation.pdf'),
            ])
            ->assertRedirect();

        $doc = Document::where('doc_number', 'EDV-STR-101')->firstOrFail();
        $this->assertSame('PENDING', $doc->scan_status);
        $this->assertSame('DRAFT', $doc->approval_state);

        // Cannot submit while scan is PENDING
        $this->actingAs($uploaderA)
            ->withSession(['efios_session_version' => 1])
            ->post(route('admin.documents.submit', $doc))
            ->assertSessionHasErrors('workflow');

        // Clean rescan -> submit -> metadata locks
        $this->setCleanScanner();
        $this->actingAs($uploaderA)
            ->withSession(['efios_session_version' => 1])
            ->post(route('admin.documents.scan', $doc))
            ->assertSessionHasNoErrors();
        $this->assertSame('CLEAN', $doc->fresh()->scan_status);

        $this->actingAs($uploaderA)
            ->withSession(['efios_session_version' => 1])
            ->post(route('admin.documents.submit', $doc))
            ->assertSessionHasNoErrors();
        $this->assertSame('SUBMITTED', $doc->fresh()->approval_state);

        $this->actingAs($uploaderA)
            ->withSession(['efios_session_version' => 1])
            ->patch(route('admin.documents.update', $doc), [
                'description' => 'Attempted post-submit tamper',
                'access_level' => 'public',
                'classification' => 'PUBLIC',
            ])
            ->assertSessionHasErrors('document');

        // Four-eyes rule: uploader cannot be assigned reviewer or start self-review
        $this->actingAs($uploaderA)
            ->withSession(['efios_session_version' => 1])
            ->post(route('admin.documents.assign-reviewer', $doc), ['reviewer_user_id' => $uploaderA->id])
            ->assertSessionHasErrors('reviewer_user_id');

        $this->actingAs($uploaderA)
            ->withSession(['efios_session_version' => 1])
            ->post(route('vault.documents.start-review', $doc))
            ->assertStatus(403);

        // Assign external Consultant B -> review download -> approve
        $this->actingAs($uploaderA)
            ->withSession(['efios_session_version' => 1])
            ->post(route('admin.documents.assign-reviewer', $doc), ['reviewer_user_id' => $reviewerB->id])
            ->assertSessionHasNoErrors();

        $this->actingAs($reviewerB)
            ->withSession(['efios_session_version' => 1])
            ->get(route('vault.documents.review-download', $doc))
            ->assertStatus(200)
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->actingAs($reviewerB)
            ->withSession(['efios_session_version' => 1])
            ->post(route('vault.documents.start-review', $doc))
            ->assertSessionHasNoErrors();

        $this->actingAs($reviewerB)
            ->withSession(['efios_session_version' => 1])
            ->post(route('vault.documents.decision', $doc), [
                'decision' => 'APPROVE',
                'comments' => 'Verified dimensions and steel details.',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame('APPROVED', $doc->fresh()->approval_state);

        // Neither uploaderA nor approver reviewerB can self-release!
        $this->actingAs($uploaderA)
            ->withSession(['efios_session_version' => 1])
            ->post(route('vault.documents.release', $doc), ['issue_status' => 'FOR CONSTRUCTION'])
            ->assertStatus(403);

        $this->actingAs($reviewerB)
            ->withSession(['efios_session_version' => 1])
            ->post(route('vault.documents.release', $doc), ['issue_status' => 'FOR CONSTRUCTION'])
            ->assertStatus(403);

        // Independent Releaser C succeeds cleanly
        $this->actingAs($releaserC)
            ->withSession(['efios_session_version' => 1])
            ->post(route('vault.documents.release', $doc), [
                'issue_status' => 'FOR CONSTRUCTION',
                'comments' => 'Issued to site contractor.',
            ])
            ->assertSessionHasNoErrors();

        $doc->refresh();
        $this->assertSame('RELEASED', $doc->approval_state);
        $this->assertSame('FOR CONSTRUCTION', $doc->status);
        $this->assertSame($releaserC->id, $doc->released_user_id);

        // Verify SHA-256 event hash chain and append-only immutability
        $this->assertTrue(DocumentApprovalEvent::verifyChainForDocument($doc->id));

        $firstEvent = DocumentApprovalEvent::where('document_id', $doc->id)->firstOrFail();
        $caughtUpdate = false;
        try {
            $firstEvent->update(['action' => 'RECALLED']);
        } catch (RuntimeException) {
            $caughtUpdate = true;
        }
        $this->assertTrue($caughtUpdate);
    }

    public function test_document_access_boundaries_block_cross_tenant_finance_unreleased_and_tampered_binaries(): void
    {
        $this->seed(EfiosFoundationSeeder::class);
        $this->setCleanScanner();

        $orgA = Organization::where('slug', 'edenville-constructions')->firstOrFail();
        $projA = Project::where('organization_id', $orgA->id)->firstOrFail();
        $orgB = Organization::create(['name' => 'Org B', 'slug' => 'org-b', 'status' => Organization::STATUS_ACTIVE]);
        $projB = Project::create(['organization_id' => $orgB->id, 'code' => 'PRJ-B', 'name' => 'Proj B', 'status' => 'ACTIVE', 'country_code' => 'KE']);

        $adminA = User::where('email', 'admin@edenville.co.ke')->firstOrFail();
        $clientA = User::factory()->create(['role' => User::ROLE_CLIENT, 'email' => 'clienta@example.ke', 'is_active' => true]);
        ProjectMembership::create(['project_id' => $projA->id, 'user_id' => $clientA->id, 'project_role' => ProjectMembership::ROLE_CLIENT, 'is_active' => true]);

        $clientB = User::factory()->create(['role' => User::ROLE_CLIENT, 'email' => 'clientb@example.ke', 'is_active' => true]);
        ProjectMembership::create(['project_id' => $projB->id, 'user_id' => $clientB->id, 'project_role' => ProjectMembership::ROLE_CLIENT, 'is_active' => true]);

        $financeA = User::factory()->create(['role' => User::ROLE_FINANCE, 'email' => 'finance@edenville.co.ke', 'is_active' => true]);
        OrganizationMembership::create(['organization_id' => $orgA->id, 'user_id' => $financeA->id, 'organization_role' => OrganizationMembership::ROLE_FINANCE, 'is_active' => true]);

        // Create released CLIENT_CONFIDENTIAL doc on Proj A
        $this->actingAs($adminA)->withSession(['efios_session_version' => 1])->post('/admin/documents', [
            'title' => 'Client Handover Spec',
            'doc_number' => 'EDV-CLI-01',
            'revision' => 'P01',
            'document_type' => 'ARCHITECTURAL',
            'access_level' => 'client',
            'classification' => 'CLIENT_CONFIDENTIAL',
            'project_id' => $projA->id,
            'file' => $this->validPdfUpload('client_spec.pdf'),
        ]);
        $clientDoc = Document::where('doc_number', 'EDV-CLI-01')->firstOrFail();
        $clientDoc->update([
            'status' => 'FOR CONSTRUCTION',
            'approval_state' => 'RELEASED',
            'scan_status' => 'CLEAN',
        ]);

        // Create released INTERNAL doc + PUBLIC doc
        $this->actingAs($adminA)->withSession(['efios_session_version' => 1])->post('/admin/documents', [
            'title' => 'Public Safety Spec',
            'doc_number' => 'EDV-PUB-01',
            'revision' => 'P01',
            'document_type' => 'HSE',
            'access_level' => 'public',
            'classification' => 'PUBLIC',
            'file' => $this->validPdfUpload('public_hse.pdf'),
        ]);
        $publicDoc = Document::where('doc_number', 'EDV-PUB-01')->firstOrFail();
        $publicDoc->update(['status' => 'FOR CONSTRUCTION', 'approval_state' => 'RELEASED', 'scan_status' => 'CLEAN']);

        // Client A accesses Proj A doc, blocked from cross-project/internal
        $this->actingAs($clientA)->withSession(['efios_session_version' => 1])
            ->get(route('vault.documents.download', $clientDoc))
            ->assertStatus(200);

        // Unrelated Client B gets 404
        $this->actingAs($clientB)->withSession(['efios_session_version' => 1])
            ->get(route('vault.documents.download', $clientDoc))
            ->assertStatus(404);

        // Finance user excluded from project document downloads cleanly (404)
        $this->actingAs($financeA)->withSession(['efios_session_version' => 1])
            ->get(route('vault.documents.download', $clientDoc))
            ->assertStatus(404);

        // Public API lists ONLY public FOR CONSTRUCTION doc, NEVER client confidential doc
        $this->getJson('/api/documents')
            ->assertStatus(200)
            ->assertSee('EDV-PUB-01', false)
            ->assertDontSee('EDV-CLI-01', false);

        $this->get(route('library.released.download', $publicDoc))->assertStatus(200);
        $this->get(route('library.released.download', $clientDoc))->assertStatus(404);

        // Tampered binary on disk blocks download cleanly with 409
        $storedPath = $this->tempVault.DIRECTORY_SEPARATOR.$clientDoc->stored_name;
        file_put_contents($storedPath, "%PDF-1.4\nTAMPERED_BYTES");
        $this->actingAs($clientA)->withSession(['efios_session_version' => 1])
            ->get(route('vault.documents.download', $clientDoc))
            ->assertStatus(409);
    }

    public function test_enquiry_attachments_and_strict_csp_checks_across_phase4_views(): void
    {
        $this->seed(EfiosFoundationSeeder::class);
        RateLimiter::clear('127.0.0.1');

        $admin = User::where('email', 'admin@edenville.co.ke')->firstOrFail();
        $project = Project::firstOrFail();

        // Pending scanner during public enquiry upload saves attachment as PENDING
        MalwareScannerService::$customScanner = fn () => ['status' => 'PENDING', 'checked_at' => null];
        $this->post('/contact/enquiry', [
            'category' => 'Developer',
            'name' => 'Faith Mutua',
            'email' => 'faith@example.ke',
            'project_type' => 'Commercial',
            'stage' => 'Design',
            'description' => 'Need structural design review with PDF attached.',
            'attachments' => [$this->validPdfUpload('site_plan.pdf')],
            'consent' => '1',
        ])->assertRedirect(route('contact'));

        $att = Attachment::firstOrFail();
        $this->assertSame('PENDING', $att->scan_status);

        // Cannot download PENDING attachment (409)
        $this->actingAs($admin)->withSession(['efios_session_version' => 1])
            ->get(route('admin.attachments.download', $att))
            ->assertStatus(409);

        // Rescan clean unlocks admin download (200)
        $this->setCleanScanner();
        $this->actingAs($admin)->withSession(['efios_session_version' => 1])
            ->post(route('admin.attachments.scan', $att))
            ->assertSessionHasNoErrors();

        $this->actingAs($admin)->withSession(['efios_session_version' => 1])
            ->get(route('admin.attachments.download', $att))
            ->assertStatus(200);

        // Create clean doc for CSP verification on vault detail page
        $this->actingAs($admin)->withSession(['efios_session_version' => 1])->post('/admin/documents', [
            'title' => 'CSP Inspection Spec',
            'doc_number' => 'EDV-CSP-01',
            'revision' => 'P01',
            'document_type' => 'GENERAL',
            'access_level' => 'internal',
            'classification' => 'INTERNAL',
            'file' => $this->validPdfUpload('csp.pdf'),
        ]);
        $doc = Document::where('doc_number', 'EDV-CSP-01')->firstOrFail();

        $routes = [
            '/admin/documents',
            route('vault.documents.show', $doc),
            '/admin/leads',
            '/portal',
            route('portal.projects.show', $project),
            '/library',
        ];

        foreach ($routes as $url) {
            $res = $this->actingAs($admin)->withSession(['efios_session_version' => 1])->get($url);
            $res->assertStatus(200);
            $csp = (string) $res->headers->get('Content-Security-Policy');
            $html = $res->getContent();
            $this->assertStringContainsString("default-src 'self'", $csp);
            $this->assertStringContainsString("script-src 'self' 'nonce-", $csp);
            $this->assertDoesNotMatchRegularExpression('/\sstyle\s*=/i', $html);
            $this->assertDoesNotMatchRegularExpression('/\bon[a-z]+\s*=/i', $html);
            $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*src=)[^>]*>/i', $html);
        }
    }
}
