<?php

return [
    // Shown in the top bar when no term exists in the database yet.
    'term_label' => env('ACADEMY_TERM_LABEL', 'AY 2026–2027 • Term 1'),

    // Students must register with an address on this domain.
    'school_email_domain' => env('ACADEMY_SCHOOL_EMAIL_DOMAIN', 'sic.edu.ph'),

    // The most defense panels one faculty member may sit on in a term (a coordinator setting).
    'panel_max_load' => (int) env('ACADEMY_PANEL_MAX_LOAD', 5),

    // Largest file a team may upload as one deliverable version, in kilobytes (PHP's upload_max_filesize must allow it).
    'upload_max_kb' => (int) env('ACADEMY_UPLOAD_MAX_KB', 20480),
];
