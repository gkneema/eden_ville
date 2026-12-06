<?php

namespace App\Support;

use RuntimeException;

class ProductionSecurityValidator
{
    private const PLACEHOLDER_FRAGMENTS = [
        'replace',
        'change-me',
        'changeme',
        'placeholder',
        'example',
        'development-secret',
    ];

    /**
     * Assert that security-critical configuration fails closed in production.
     *
     * @param  array<string, mixed>|null  $overrideConfig
     *
     * @throws RuntimeException
     */
    public static function assertValid(?array $overrideConfig = null, ?bool $forceProductionCheck = null): void
    {
        $appEnv = (string) ($overrideConfig['app_env'] ?? config('app.env'));
        $isProduction = $forceProductionCheck ?? ($appEnv === 'production');

        $maxUploadMb = (int) ($overrideConfig['max_upload_mb'] ?? config('efios.max_upload_mb'));
        $maxRequestMb = (int) ($overrideConfig['max_request_mb'] ?? config('efios.max_request_mb'));
        $maxFiles = (int) ($overrideConfig['max_files'] ?? config('efios.max_files'));

        if ($maxUploadMb < 1 || $maxRequestMb < $maxUploadMb || $maxFiles < 1) {
            throw new RuntimeException('Upload size and file limits are inconsistent.');
        }

        $retentionHours = (int) ($overrideConfig['retention_hours'] ?? config('efios.egmdi_live_match_retention_max_age_hours'));
        if ($retentionHours < 1 || $retentionHours > 72) {
            throw new RuntimeException('EGMDI_LIVE_MATCH_RETENTION_MAX_AGE_HOURS must be between 1 and 72 hours.');
        }

        $corsOrigins = $overrideConfig['cors_allowed_origins'] ?? config('cors.allowed_origins', []);
        if (is_array($corsOrigins) && in_array('*', $corsOrigins, true)) {
            throw new RuntimeException('Wildcard CORS origin (*) is forbidden when session credentials are enabled.');
        }

        if (! $isProduction) {
            return;
        }

        $debug = (bool) ($overrideConfig['app_debug'] ?? config('app.debug'));
        if ($debug) {
            throw new RuntimeException('Production requires APP_DEBUG=false.');
        }

        $appKey = (string) ($overrideConfig['app_key'] ?? config('app.key'));
        if (! self::isStrongAppKey($appKey)) {
            throw new RuntimeException('Production requires a strong 32-byte APP_KEY without placeholder fragments.');
        }

        $cookieSecure = (bool) ($overrideConfig['cookie_secure'] ?? config('session.secure'));
        $cookieHttpOnly = (bool) ($overrideConfig['cookie_http_only'] ?? config('session.http_only'));
        if (! $cookieSecure || ! $cookieHttpOnly) {
            throw new RuntimeException('Production requires SESSION_SECURE_COOKIE=true and SESSION_HTTP_ONLY=true.');
        }

        $forceHttps = (bool) ($overrideConfig['force_https'] ?? config('efios.force_https'));
        if (! $forceHttps) {
            throw new RuntimeException('Production requires FORCE_HTTPS=true.');
        }

        $requireMalwareScan = (bool) ($overrideConfig['require_malware_scan'] ?? config('efios.require_malware_scan'));
        if (! $requireMalwareScan) {
            throw new RuntimeException('Production requires REQUIRE_MALWARE_SCAN=true.');
        }

        $trustProxy = (bool) ($overrideConfig['trust_proxy'] ?? config('efios.trust_proxy'));
        $trustedProxies = $overrideConfig['trusted_proxies'] ?? config('efios.trusted_proxies', []);
        if (! $trustProxy || ! is_array($trustedProxies) || $trustedProxies === [] || in_array('*', $trustedProxies, true) || in_array('**', $trustedProxies, true)) {
            throw new RuntimeException('Production requires TRUST_PROXY=true and explicit non-wildcard TRUSTED_PROXIES.');
        }

        $inProcessScheduler = (bool) ($overrideConfig['enable_in_process_scheduler'] ?? config('efios.enable_in_process_scheduler'));
        if ($inProcessScheduler) {
            throw new RuntimeException('In-process scheduler must remain disabled in production.');
        }

        $liveMatchEnabled = (bool) ($overrideConfig['egmdi_live_match_enabled'] ?? config('efios.egmdi_live_match_enabled'));
        if ($liveMatchEnabled) {
            $privacyApproved = (bool) ($overrideConfig['egmdi_live_match_privacy_approved'] ?? config('efios.egmdi_live_match_privacy_approved'));
            $privacyVersion = trim((string) ($overrideConfig['privacy_version'] ?? config('efios.privacy_version')));
            $noticeUrl = trim((string) ($overrideConfig['egmdi_live_match_privacy_notice_url'] ?? config('efios.egmdi_live_match_privacy_notice_url')));
            $siteUrl = (string) ($overrideConfig['site_url'] ?? config('efios.site_url'));

            if (! $privacyApproved) {
                throw new RuntimeException('EGMDI live matching in production requires EGMDI_LIVE_MATCH_PRIVACY_APPROVED=true.');
            }
            if ($privacyVersion === '' || str_starts_with(strtolower($privacyVersion), 'draft')) {
                throw new RuntimeException('EGMDI live matching in production requires a non-draft PRIVACY_VERSION.');
            }
            if (! self::isValidSameSiteHttpsPrivacyNotice($noticeUrl, $siteUrl)) {
                throw new RuntimeException('EGMDI live matching in production requires a same-site HTTPS privacy notice at /privacy-terms.html.');
            }
        }

        $aiEnabled = (bool) ($overrideConfig['ai_orchestration_enabled'] ?? config('efios.ai_orchestration_enabled'));
        if ($aiEnabled) {
            $aiPrivacyApproved = (bool) ($overrideConfig['ai_privacy_approved'] ?? config('efios.ai_privacy_approved'));
            $anthropicKey = trim((string) ($overrideConfig['anthropic_api_key'] ?? config('efios.anthropic_api_key')));
            if (! $aiPrivacyApproved || $anthropicKey === '') {
                throw new RuntimeException('External AI orchestration requires AI_PRIVACY_APPROVED=true and a configured ANTHROPIC_API_KEY.');
            }
        }
    }

    private static function isStrongAppKey(string $key): bool
    {
        $trimmed = trim($key);
        if ($trimmed === '') {
            return false;
        }

        $lower = strtolower($trimmed);
        foreach (self::PLACEHOLDER_FRAGMENTS as $fragment) {
            if (str_contains($lower, $fragment)) {
                return false;
            }
        }

        if (str_starts_with($trimmed, 'base64:')) {
            $decoded = base64_decode(substr($trimmed, 7), true);

            return $decoded !== false && strlen($decoded) >= 32;
        }

        return strlen($trimmed) >= 32;
    }

    private static function isValidSameSiteHttpsPrivacyNotice(string $noticeUrl, string $siteUrl): bool
    {
        $notice = parse_url($noticeUrl);
        $site = parse_url($siteUrl);
        if (! is_array($notice) || ! is_array($site)) {
            return false;
        }

        $noticeScheme = strtolower((string) ($notice['scheme'] ?? ''));
        $siteScheme = strtolower((string) ($site['scheme'] ?? ''));
        if ($noticeScheme !== 'https' || $siteScheme !== 'https') {
            return false;
        }

        if (isset($notice['user']) || isset($notice['pass']) || isset($notice['query']) || isset($notice['fragment'])) {
            return false;
        }

        $noticeHost = strtolower((string) ($notice['host'] ?? ''));
        $siteHost = strtolower((string) ($site['host'] ?? ''));
        if ($noticeHost === '' || $noticeHost !== $siteHost) {
            return false;
        }

        if (($notice['port'] ?? null) !== ($site['port'] ?? null)) {
            return false;
        }

        return ($notice['path'] ?? '') === '/privacy-terms.html';
    }
}
