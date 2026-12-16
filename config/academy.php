<?php

return [
    // Shown in the top bar when no term exists in the database yet.
    'term_label' => env('ACADEMY_TERM_LABEL', 'AY 2026–2027 • Term 1'),

    // Times on consultations and exports are shown in this time zone (they are stored in UTC).
    'timezone' => env('ACADEMY_TIMEZONE', 'Asia/Manila'),

    // Research Compass: free searches per student per day, for topic searches and for claim checks each. Students see a percentage, never this number.
    'compass_limit' => (int) env('COMPASS_DAILY_LIMIT', 10),

    // Students must register with an address on this domain.
    'school_email_domain' => env('ACADEMY_SCHOOL_EMAIL_DOMAIN', 'sic.edu.ph'),

    // Email confirmation after sign-up. Temporarily OFF while the Gmail sender is being fixed: nobody has to open a confirmation
    // link and every account counts as confirmed. Turn it back on with ACADEMY_REQUIRE_EMAIL_VERIFICATION=true (mail must work).
    'require_email_verification' => (bool) env('ACADEMY_REQUIRE_EMAIL_VERIFICATION', false),

    // Largest file a team may upload as one deliverable version, in kilobytes (PHP's upload_max_filesize must allow it).
    'upload_max_kb' => (int) env('ACADEMY_UPLOAD_MAX_KB', 20480),

    // Chapters 1 to 3 stay closed until the signed client letter and the needs assessment are uploaded. Turn off with ACADEMY_REQUIRE_PREREQUISITES=false.
    'require_prerequisites' => (bool) env('ACADEMY_REQUIRE_PREREQUISITES', true),

    // The Claude / Gemini CLI / Codex connector is a local program that runs next to the app (php artisan mcp:start).
    // It is for development machines; on a hosted site teachers cannot start it, so hide it there with ACADEMY_MCP_ENABLED=false.
    'mcp_enabled' => (bool) env('ACADEMY_MCP_ENABLED', true),

    /*
    | What the database plan allows, shown on the super admin System Health page. The defaults are TiDB Cloud's free
    | plan; set these if the plan changes. Request Units are only measured by the provider, so the page links to its
    | console instead of guessing a figure.
    */
    'database' => [
        'storage_quota_mb' => (int) env('DB_STORAGE_QUOTA_MB', 5120),
        'request_units_quota' => (int) env('DB_REQUEST_UNITS_QUOTA', 250000),
        'console_url' => env('DB_CONSOLE_URL'),
    ],

    // The Logs page file (storage/logs/live.log) is started afresh once it passes this size, in kilobytes.
    'live_log' => [
        'max_kb' => (int) env('LIVE_LOG_MAX_KB', 5120),
    ],
];
