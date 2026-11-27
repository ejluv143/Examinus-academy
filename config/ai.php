<?php

/**
 * Providers a teacher can connect their own key to. The endpoints are fixed here on purpose:
 * a teacher chooses a provider and a model, never a URL.
 */
return [
    'providers' => [
        'anthropic' => ['label' => 'Anthropic (Claude)', 'model' => 'claude-sonnet-5-5'],
        'openai' => ['label' => 'OpenAI', 'model' => 'gpt-4.1'],
        'gemini' => ['label' => 'Google Gemini', 'model' => 'gemini-2.5-flash'],
    ],

    // At most this many characters of a manuscript are sent in one request.
    'max_chars' => 60000,
    'timeout' => 60,
    'max_suggestions' => 8,
];
