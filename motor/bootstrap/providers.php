<?php

use App\Providers\AppServiceProvider;
use Src\Auth\Infrastructure\AuthServiceProvider;
use Src\Catalog\Infrastructure\CatalogServiceProvider;
use Src\IntegrationLog\Infrastructure\IntegrationLogServiceProvider;
use Src\Legacy\Infrastructure\LegacyServiceProvider;
use Src\Orders\Infrastructure\OrdersServiceProvider;
use Src\Reconciliation\Infrastructure\ReconciliationServiceProvider;

return [
    AppServiceProvider::class,
    AuthServiceProvider::class,
    IntegrationLogServiceProvider::class,
    CatalogServiceProvider::class,
    OrdersServiceProvider::class,
    LegacyServiceProvider::class,
    ReconciliationServiceProvider::class,
];
