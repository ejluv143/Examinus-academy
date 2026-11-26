<?php

return [
    // Shown in the top bar when no term exists in the database yet.
    'term_label' => env('ACADEMY_TERM_LABEL', 'AY 2026–2027 • Term 1'),

    // Students must register with an address on this domain.
    'school_email_domain' => env('ACADEMY_SCHOOL_EMAIL_DOMAIN', 'sic.edu.ph'),
];
