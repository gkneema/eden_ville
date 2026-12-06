<?php

namespace Tests\Feature;

use App\Support\ProductionSecurityValidator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use RuntimeException;
use Tests\TestCase;

class Step1SecurityBaselineTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_and_ready_succeed_when_schema_is_current(): void
    {
        $health = $this->getJson('/api/health');
        $health->assertStatus(200)
            ->assertExactJson(['status' => 'ok'])
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy', 'geolocation=(), microphone=(), camera=()')
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertHeader('Content-Security-Policy', "default-src 'none'; frame-ancestors 'none'");

        $ready = $this->getJson('/api/ready');
        $ready->assertStatus(200)
            ->assertJson([
                'status' => 'ready',
                'version' => config('efios.platform_version'),
            ]);
    }

    public function test_sensitive_feature_gates_default_to_disabled(): void
    {
        $this->assertFalse(config('efios.egiin_collection_enabled'));
        $this->assertFalse(config('efios.egmdi_live_match_enabled'));
        $this->assertFalse(config('efios.egmdi_live_match_privacy_approved'));
        $this->assertFalse(config('efios.ai_orchestration_enabled'));
        $this->assertFalse(config('efios.ai_privacy_approved'));
        $this->assertFalse(config('efios.egmdi_google_enabled'));
        $this->assertFalse(config('efios.egmdi_google_ads_enabled'));
        $this->assertTrue(config('session.http_only'));
        $this->assertTrue(config('session.encrypt'));
        $this->assertSame([], config('cors.allowed_origins'));
    }

    public function test_force_https_redirects_insecure_requests_and_adds_hsts(): void
    {
        config(['efios.force_https' => true]);

        $response = $this->get('/api/health');
        $response->assertStatus(308)
            ->assertHeader('Strict-Transport-Security', 'max-age=63072000; includeSubDomains');
        $this->assertStringStartsWith('https://', (string) $response->headers->get('Location'));
    }

    public function test_untrusted_forwarded_proto_headers_are_ignored_when_trust_proxy_is_disabled(): void
    {
        config(['efios.force_https' => true, 'efios.trust_proxy' => false, 'efios.trusted_proxies' => []]);
        TrustProxies::at([]);

        $response = $this->withHeaders([
            'X-Forwarded-Proto' => 'https',
            'X-Forwarded-For' => '198.51.100.10',
        ])->get('/api/health');

        // Spoofed X-Forwarded-Proto must not make Laravel treat the request as HTTPS.
        $response->assertStatus(308);
    }

    public function test_trusted_proxy_allows_valid_proxy_https_and_accepts_forwarded_for(): void
    {
        config(['efios.force_https' => true, 'efios.trust_proxy' => true, 'efios.trusted_proxies' => ['127.0.0.1']]);
        TrustProxies::at(['127.0.0.1']);
        TrustProxies::withHeaders(
            Request::HEADER_X_FORWARDED_FOR
            | Request::HEADER_X_FORWARDED_HOST
            | Request::HEADER_X_FORWARDED_PORT
            | Request::HEADER_X_FORWARDED_PROTO
        );

        $response = $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])->withHeaders([
            'X-Forwarded-Proto' => 'https',
            'X-Forwarded-For' => '203.0.113.45',
        ])->get('/api/health');

        $response->assertStatus(200)
            ->assertHeader('Strict-Transport-Security', 'max-age=63072000; includeSubDomains');
    }

    public function test_production_validator_passes_with_hardened_settings(): void
    {
        ProductionSecurityValidator::assertValid([
            'app_env' => 'production',
            'app_debug' => false,
            'app_key' => 'base64:'.base64_encode(str_repeat('a', 32)),
            'cookie_secure' => true,
            'cookie_http_only' => true,
            'force_https' => true,
            'require_malware_scan' => true,
            'trust_proxy' => true,
            'trusted_proxies' => ['127.0.0.1'],
            'enable_in_process_scheduler' => false,
            'cors_allowed_origins' => [],
            'max_upload_mb' => 10,
            'max_request_mb' => 30,
            'max_files' => 8,
            'retention_hours' => 36,
            'egmdi_live_match_enabled' => false,
            'ai_orchestration_enabled' => false,
        ], true);

        $this->assertTrue(true);
    }

    public function test_production_validator_fails_closed_on_insecure_settings(): void
    {
        $valid = [
            'app_env' => 'production',
            'app_debug' => false,
            'app_key' => 'base64:'.base64_encode(str_repeat('k', 32)),
            'cookie_secure' => true,
            'cookie_http_only' => true,
            'force_https' => true,
            'require_malware_scan' => true,
            'trust_proxy' => true,
            'trusted_proxies' => ['127.0.0.1'],
            'enable_in_process_scheduler' => false,
            'cors_allowed_origins' => [],
            'max_upload_mb' => 10,
            'max_request_mb' => 30,
            'max_files' => 8,
            'retention_hours' => 36,
            'egmdi_live_match_enabled' => false,
            'ai_orchestration_enabled' => false,
        ];

        $badCases = [
            'debug_enabled' => ['app_debug' => true],
            'placeholder_key' => ['app_key' => 'change-me-to-a-long-random-string-here'],
            'insecure_cookie' => ['cookie_secure' => false],
            'http_allowed' => ['force_https' => false],
            'malware_scan_disabled' => ['require_malware_scan' => false],
            'wildcard_proxy' => ['trusted_proxies' => ['*']],
            'wildcard_cors' => ['cors_allowed_origins' => ['*']],
            'scheduler_enabled' => ['enable_in_process_scheduler' => true],
            'live_match_without_privacy' => ['egmdi_live_match_enabled' => true, 'egmdi_live_match_privacy_approved' => false],
            'ai_without_privacy' => ['ai_orchestration_enabled' => true, 'ai_privacy_approved' => false],
        ];

        foreach ($badCases as $name => $override) {
            try {
                ProductionSecurityValidator::assertValid(array_merge($valid, $override), true);
                $this->fail("Expected RuntimeException for case: {$name}");
            } catch (RuntimeException) {
                $this->assertTrue(true);
            }
        }
    }
}
