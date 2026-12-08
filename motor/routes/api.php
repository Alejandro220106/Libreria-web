<?php

use Illuminate\Support\Facades\Route;

// Every route in this file is served under the /api prefix.
// Contract endpoints go inside the v1 group (brief 6.3); each module owns its routes.
Route::prefix('v1')->group(function () {
    // Public (brief 4.3): getting a token, and the webhook, which is protected by its HMAC signature.
    require base_path('src/Auth/Infrastructure/Http/routes.php');
    require base_path('src/Webhooks/Infrastructure/Http/routes.php');

    // Everything else needs a valid Sanctum token (401 without one) and has a per-token limit.
    Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {
        require base_path('src/Catalog/Infrastructure/Http/routes.php');
        require base_path('src/Orders/Infrastructure/Http/routes.php');
        require base_path('src/IntegrationLog/Infrastructure/Http/routes.php');
        require base_path('src/Reconciliation/Infrastructure/Http/routes.php');
    });
});
