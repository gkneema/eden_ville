<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Platform Identity & Public Organisation
    |--------------------------------------------------------------------------
    */

    'platform_version' => '1.3.0-laravel-step1',

    'site_name' => env('SITE_NAME', 'Edenville Constructions Limited'),

    'site_url' => rtrim((string) env('APP_URL', 'http://localhost'), '/'),

    'public_organization_slug' => env('PUBLIC_ORGANIZATION_SLUG', 'edenville-constructions'),

    /*
    |--------------------------------------------------------------------------
    | Transport, Reverse Proxy & Upload Security Controls
    |--------------------------------------------------------------------------
    */

    'force_https' => filter_var(
        env('FORCE_HTTPS', env('APP_ENV', 'production') === 'production'),
        FILTER_VALIDATE_BOOLEAN
    ),

    'trust_proxy' => filter_var(env('TRUST_PROXY', false), FILTER_VALIDATE_BOOLEAN),

    'trusted_proxies' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('TRUSTED_PROXIES', ''))
    ))),

    'require_malware_scan' => filter_var(
        env('REQUIRE_MALWARE_SCAN', env('APP_ENV', 'production') === 'production'),
        FILTER_VALIDATE_BOOLEAN
    ),

    'clamscan_path' => (string) env('CLAMSCAN_PATH', 'clamscan'),

    'vault_dir' => (string) env('EF_VAULT_DIR', storage_path('app/vault')),

    'enable_in_process_scheduler' => filter_var(env('ENABLE_SCHEDULER', false), FILTER_VALIDATE_BOOLEAN),

    'cors_allowed_origins' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('CORS_ALLOWED_ORIGINS', ''))
    ))),

    'max_upload_mb' => (int) env('MAX_UPLOAD_MB', 10),

    'max_request_mb' => (int) env('MAX_REQUEST_MB', 30),

    'max_files' => (int) env('MAX_FILES', 8),

    /*
    |--------------------------------------------------------------------------
    | Fail-Closed Feature & Compliance Gates (All Disabled By Default)
    |--------------------------------------------------------------------------
    */

    'egiin_collection_enabled' => filter_var(env('EGIIN_COLLECTION_ENABLED', false), FILTER_VALIDATE_BOOLEAN),

    'egmdi_live_match_enabled' => filter_var(env('EGMDI_LIVE_MATCH_ENABLED', false), FILTER_VALIDATE_BOOLEAN),

    'egmdi_live_match_privacy_approved' => filter_var(env('EGMDI_LIVE_MATCH_PRIVACY_APPROVED', false), FILTER_VALIDATE_BOOLEAN),

    'egmdi_live_match_privacy_notice_url' => (string) env('EGMDI_LIVE_MATCH_PRIVACY_NOTICE_URL', ''),

    'egmdi_live_match_retention_max_age_hours' => (int) env('EGMDI_LIVE_MATCH_RETENTION_MAX_AGE_HOURS', 36),

    'privacy_version' => (string) env('PRIVACY_VERSION', 'draft-2026-12'),

    'ai_orchestration_enabled' => filter_var(env('AI_ORCHESTRATION_ENABLED', false), FILTER_VALIDATE_BOOLEAN),

    'ai_privacy_approved' => filter_var(env('AI_PRIVACY_APPROVED', false), FILTER_VALIDATE_BOOLEAN),

    'anthropic_api_key' => (string) env('ANTHROPIC_API_KEY', ''),

    'ai_max_tokens' => (int) env('AI_MAX_TOKENS', 600),

    'ai_daily_limit' => (int) env('AI_DAILY_LIMIT', 300),

    'egmdi_google_enabled' => filter_var(env('EGMDI_GOOGLE_ENABLED', false), FILTER_VALIDATE_BOOLEAN),

    'egmdi_google_ads_enabled' => filter_var(env('EGMDI_GOOGLE_ADS_ENABLED', false), FILTER_VALIDATE_BOOLEAN),

];
