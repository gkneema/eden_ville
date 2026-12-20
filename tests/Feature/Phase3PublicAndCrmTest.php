<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\EmailOutbox;
use App\Models\Lead;
use App\Models\NewsItem;
use App\Models\NewsSource;
use App\Models\Organization;
use App\Models\OrganizationMembership;
use App\Models\User;
use App\Services\NewsFeedService;
use Database\Seeders\EfiosFoundationSeeder;
use Database\Seeders\EfiosPublicNewsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use RuntimeException;
use Tests\TestCase;

class Phase3PublicAndCrmTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_public_routes_twelve_services_and_privacy_page_render_with_strict_csp(): void
    {
        $this->seed([EfiosFoundationSeeder::class, EfiosPublicNewsSeeder::class]);

        $routes = [
            '/',
            '/about',
            '/services',
            '/projects',
            '/library',
            '/insights',
            '/news',
            '/news?region=kenya',
            '/procurement',
            '/quality-safety-sustainability',
            '/careers',
            '/contact',
            '/shop',
            '/privacy-terms.html',
        ];

        foreach (array_keys(config('edenville.services', [])) as $slug) {
            $routes[] = "/services/{$slug}";
        }

        foreach ($routes as $path) {
            $response = $this->get($path);
            $response->assertStatus(200);
            $response->assertSee('Edenville', false);
            $response->assertDontSee('&amp;amp;', false);

            $csp = (string) $response->headers->get('Content-Security-Policy');
            $html = $response->getContent();
            $this->assertStringContainsString("default-src 'self'", $csp);
            $this->assertStringContainsString("script-src 'self' 'nonce-", $csp);
            $this->assertStringNotContainsString("'unsafe-inline'", $csp);
            $this->assertDoesNotMatchRegularExpression('/\sstyle\s*=/i', $html);
            $this->assertDoesNotMatchRegularExpression('/\bon[a-z]+\s*=/i', $html);
            $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*src=)[^>]*>/i', $html);
        }
    }

    public function test_library_pdf_downloads_valid_checklists_and_blocks_traversal(): void
    {
        $this->seed(EfiosFoundationSeeder::class);

        $download = $this->get('/library/pre-construction-document-checklist/download');
        $download->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $download->headers->get('Content-Type'));
        $this->assertSame('nosniff', $download->headers->get('X-Content-Type-Options'));

        $this->get('/library/nonexistent-doc/download')->assertStatus(404);
        $this->get('/library/..%2F.env/download')->assertStatus(404);
    }

    public function test_public_forms_enforce_consent_honeypot_outbox_and_catalog_whitelisting(): void
    {
        $this->seed(EfiosFoundationSeeder::class);
        RateLimiter::clear('127.0.0.1');

        // Missing consent must fail across all three intake endpoints
        $this->post('/contact/enquiry', [
            'category' => 'Private client',
            'name' => 'Jane Client',
            'email' => 'jane@example.ke',
            'project_type' => 'Residential',
            'stage' => 'Concept',
            'description' => 'Four bedroom house construction in Karen Nairobi.',
        ])->assertSessionHasErrors('consent');

        $this->post('/shop/quote', [
            'name' => 'Jane Client',
            'email' => 'jane@example.ke',
            'item_ids' => ['pkg-standard'],
        ])->assertSessionHasErrors('consent');

        $this->post('/careers/apply', [
            'name' => 'John Engineer',
            'email' => 'john@example.ke',
            'area' => 'Engineering',
            'cover_note' => 'Registered civil engineer with eight years site experience.',
        ])->assertSessionHasErrors('consent');

        $this->assertSame(0, Lead::count());
        $this->assertSame(0, Application::count());
        $this->assertSame(0, EmailOutbox::count());

        // Disallowed catalog item ID rejected cleanly
        $this->post('/shop/quote', [
            'name' => 'Jane Client',
            'email' => 'jane@example.ke',
            'item_ids' => ['tampered-free-house'],
            'consent' => '1',
        ])->assertSessionHasErrors('item_ids.0');

        // Honeypot filled by bot quietly redirects without DB writes
        $this->post('/contact/enquiry', [
            'website' => 'https://bot-spam.example',
            'name' => 'Bot Name',
        ])->assertRedirect();
        $this->assertSame(0, Lead::count());

        // Legitimate consented project enquiry creates Lead + EmailOutbox + AuditLog
        $this->post('/contact/enquiry', [
            'category' => 'Developer',
            'name' => 'Grace Wanjiku',
            'company' => 'Westlands Realty Ltd',
            'email' => 'grace@westlands.example.ke',
            'phone' => '+254712345678',
            'location' => 'Kilimani, Nairobi',
            'project_type' => 'Commercial',
            'stage' => 'Ready to tender',
            'services' => ['Design & Build', 'Structural Engineering'],
            'description' => 'Six-storey mixed-use development seeking design-build tender proposal.',
            'consent' => '1',
        ])->assertRedirect(route('contact'))->assertSessionHas('status');

        $lead = Lead::firstOrFail();
        $this->assertStringStartsWith('ENQ-', $lead->ref);
        $this->assertSame('NEW', $lead->status);
        $this->assertNotNull($lead->consent_at);
        $this->assertNotSame('127.0.0.1', $lead->ip_hash);
        $this->assertSame(1, EmailOutbox::count());

        // Legitimate consented shop quote & career application
        $this->post('/shop/quote', [
            'name' => 'Grace Wanjiku',
            'email' => 'grace@westlands.example.ke',
            'item_ids' => ['pkg-executive', 'mat-rebar-y12'],
            'consent' => '1',
        ])->assertRedirect(route('shop'))->assertSessionHas('status');

        $this->post('/careers/apply', [
            'name' => 'Peter Kamau',
            'email' => 'peter.kamau@example.ke',
            'area' => 'Quantity surveying',
            'cover_note' => 'Quantity surveyor experienced in BOQ preparation and tender reconciliation.',
            'consent' => '1',
        ])->assertRedirect(route('careers'))->assertSessionHas('status');

        $this->assertSame(2, Lead::count());
        $this->assertSame(1, Application::count());
        $this->assertSame(3, EmailOutbox::count());
    }

    public function test_admin_crm_and_news_moderation_enforce_role_and_tenant_boundaries(): void
    {
        $this->seed([EfiosFoundationSeeder::class, EfiosPublicNewsSeeder::class]);

        $orgA = Organization::where('slug', 'edenville-constructions')->firstOrFail();
        $orgB = Organization::create([
            'name' => 'External Org B',
            'slug' => 'external-org-b',
            'status' => Organization::STATUS_ACTIVE,
        ]);

        $staffUser = User::factory()->create([
            'role' => User::ROLE_STAFF,
            'email' => 'staff@edenville.co.ke',
            'is_active' => true,
        ]);
        OrganizationMembership::create([
            'organization_id' => $orgA->id,
            'user_id' => $staffUser->id,
            'organization_role' => OrganizationMembership::ROLE_STAFF,
            'is_active' => true,
        ]);

        $clientUser = User::factory()->create([
            'role' => User::ROLE_CLIENT,
            'email' => 'client.outside@example.ke',
            'is_active' => true,
        ]);

        $leadA = Lead::create([
            'organization_id' => $orgA->id,
            'ref' => 'ENQ-A0001',
            'source' => 'website',
            'category' => 'Private client',
            'name' => 'Org A Lead',
            'email' => 'leada@example.ke',
            'description' => 'Site visit request in Westlands Nairobi.',
            'status' => 'NEW',
            'consent_at' => now(),
        ]);

        $leadB = Lead::create([
            'organization_id' => $orgB->id,
            'ref' => 'ENQ-B0001',
            'source' => 'website',
            'category' => 'Private client',
            'name' => 'Org B Lead',
            'email' => 'leadb@example.ke',
            'description' => 'Confidential tender lead in Org B.',
            'status' => 'NEW',
            'consent_at' => now(),
        ]);

        // External client blocked from CRM and news admin
        $this->actingAs($clientUser)
            ->withSession(['efios_session_version' => 1])
            ->get('/admin/leads')
            ->assertStatus(403);

        // Staff can view/manage leads & publish editorial items, but CANNOT manage external news sources
        $this->actingAs($staffUser)
            ->withSession(['efios_session_version' => 1])
            ->get('/admin/leads')
            ->assertStatus(200)
            ->assertSee('ENQ-A0001', false)
            ->assertDontSee('ENQ-B0001', false);

        // Cannot assign a lead to a CLIENT user
        $this->actingAs($staffUser)
            ->withSession(['efios_session_version' => 1])
            ->patch(route('admin.leads.update', $leadA), [
                'status' => 'QUALIFIED',
                'assigned_to' => $clientUser->id,
            ])
            ->assertSessionHasErrors('assigned_to');

        // Valid assignment to self succeeds
        $this->actingAs($staffUser)
            ->withSession(['efios_session_version' => 1])
            ->patch(route('admin.leads.update', $leadA), [
                'status' => 'QUALIFIED',
                'assigned_to' => $staffUser->id,
            ])
            ->assertSessionHasNoErrors();
        $this->assertSame('QUALIFIED', $leadA->fresh()->status);

        // Cross-org lead update fails closed with 404
        $this->actingAs($staffUser)
            ->withSession(['efios_session_version' => 1])
            ->patch(route('admin.leads.update', $leadB), [
                'status' => 'WON',
            ])
            ->assertStatus(404);

        // Staff cannot add external RSS sources (Admin only)
        $this->actingAs($staffUser)
            ->withSession(['efios_session_version' => 1])
            ->post('/admin/news/sources', [
                'name' => 'Blocked Source',
                'url' => 'https://example.org/rss.xml',
                'default_region' => 'kenya',
            ])
            ->assertStatus(403);
    }

    public function test_news_feed_ssrf_guard_blocks_internal_urls_and_only_approved_items_go_public(): void
    {
        $this->seed([EfiosFoundationSeeder::class, EfiosPublicNewsSeeder::class]);

        $admin = User::where('email', 'admin@edenville.co.ke')->firstOrFail();
        $feeds = app(NewsFeedService::class);

        $unsafeUrls = [
            'http://127.0.0.1/feed.xml',
            'https://169.254.169.254/latest/meta-data',
            'http://10.0.0.5/internal.rss',
            'http://localhost/rss.xml',
            'https://user:pass@example.org/feed.xml',
            'https://example.org:8443/feed.xml',
            'ftp://example.org/feed.xml',
        ];

        foreach ($unsafeUrls as $badUrl) {
            $threw = false;
            try {
                $feeds->assertPublicUrl($badUrl);
            } catch (RuntimeException) {
                $threw = true;
            }
            $this->assertTrue($threw, "Failed to block unsafe feed URL: {$badUrl}");

            $this->actingAs($admin)
                ->withSession(['efios_session_version' => 1])
                ->post('/admin/news/sources', [
                    'name' => 'Unsafe Feed',
                    'url' => $badUrl,
                    'default_region' => 'global',
                ])
                ->assertSessionHasErrors('url');
        }

        $this->assertSame(0, NewsSource::count());

        // Pending / maliciously formatted RSS parsing strips HTML & rejects javascript URLs
        $source = new NewsSource([
            'id' => 99,
            'name' => 'East Africa Infrastructure Journal',
            'url' => 'https://example.org/rss.xml',
            'default_region' => 'kenya',
        ]);

        $rssXml = '<?xml version="1.0" encoding="UTF-8"?>
            <rss version="2.0"><channel>
                <item>
                    <title><![CDATA[Nairobi <b>Expressway</b> Drainage Upgrade]]></title>
                    <link>https://example.org/articles/1</link>
                    <description><![CDATA[<script>alert(1)</script>New stormwater box culverts approved.]]></description>
                </item>
                <item>
                    <title>XSS Link Article</title>
                    <link>javascript:alert(1)</link>
                    <description>Should drop javascript link safely.</description>
                </item>
            </channel></rss>';

        $parsed = $feeds->parseXmlFeed($rssXml, $source);
        $this->assertCount(2, $parsed);
        $this->assertSame('Nairobi Expressway Drainage Upgrade', $parsed[0]['title']);
        $this->assertSame('https://example.org/articles/1', $parsed[0]['url']);
        $this->assertStringNotContainsString('<script>', $parsed[0]['excerpt']);
        $this->assertNull($parsed[1]['url']);

        // Pending item must not appear on /news or /api/news until approved
        NewsItem::create([
            'source_name' => 'Pending Source',
            'url_hash' => hash('sha256', 'pending-secret-draft'),
            'title_hash' => hash('sha256', 'pending internal headline'),
            'title' => 'Pending Unmoderated Headline',
            'excerpt' => 'Should remain hidden from public visitors.',
            'region' => 'kenya',
            'fetched_at' => now(),
            'status' => NewsItem::STATUS_PENDING,
            'origin' => 'feed',
        ]);

        $this->get('/news')->assertStatus(200)->assertDontSee('Pending Unmoderated Headline', false);
        $this->getJson('/api/news')->assertStatus(200)->assertDontSee('Pending Unmoderated Headline', false);
    }
}
