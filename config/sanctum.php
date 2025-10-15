<?php

return [
    // Number of minutes until tokens expire (null = never). We'll default to 60.
    'expiration' => env('SANCTUM_EXPIRATION', 60),

    // Not needed for token-based APIs, but kept for completeness.
    'middleware' => [
        'verify_csrf_token' => App\Http\Middleware\VerifyCsrfToken::class,
        'encrypt_cookies' => App\Http\Middleware\EncryptCookies::class,
    ],
];
