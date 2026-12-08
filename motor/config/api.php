<?php

return [

    // Contract pagination (C2).
    'pagination' => [
        'default_per_page' => (int) env('API_DEFAULT_PER_PAGE', 15),

        // Fixed by the contract: por_pagina goes from 1 to 100.
        'max_per_page' => 100,
    ],

    // Users created by db:seed (brief 4.3: no public signup). Passwords only come from .env.
    'seed_users' => [
        'administrador' => [
            'email' => env('API_ADMIN_EMAIL'),
            'password' => env('API_ADMIN_PASSWORD'),
        ],
        'operador' => [
            'email' => env('API_OPERATOR_EMAIL'),
            'password' => env('API_OPERATOR_PASSWORD'),
        ],
    ],

    // Requests per minute (brief 4.3). Above the limit the answer is 429 with Retry-After.
    'rate_limits' => [
        'api' => (int) env('API_RATE_LIMIT_PER_MINUTE', 60),       // per token
        'tokens' => (int) env('API_TOKENS_RATE_LIMIT_PER_MINUTE', 5), // per IP
        'webhooks' => (int) env('API_WEBHOOKS_RATE_LIMIT_PER_MINUTE', 120),
    ],

    // Longest wait the engine accepts from a Retry-After of the store, connector or AI model.
    'outbound_max_retry_after_seconds' => (int) env('OUTBOUND_MAX_RETRY_AFTER_SECONDS', 60),

];
