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

];
