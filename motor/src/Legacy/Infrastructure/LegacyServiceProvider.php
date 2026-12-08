<?php

namespace Src\Legacy\Infrastructure;

use Illuminate\Support\ServiceProvider;
use Src\Legacy\Application\Contracts\LegacyInventory;
use Src\Legacy\Infrastructure\Soap\SoapLegacyInventory;

/** Connects the Legacy port to its SOAP adapter. */
class LegacyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(LegacyInventory::class, SoapLegacyInventory::class);
    }
}
