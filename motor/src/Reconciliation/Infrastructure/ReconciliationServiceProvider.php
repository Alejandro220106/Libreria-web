<?php

namespace Src\Reconciliation\Infrastructure;

use Illuminate\Support\ServiceProvider;
use Src\Reconciliation\Application\Contracts\ProductMatcher;
use Src\Reconciliation\Application\Contracts\StoreStock;
use Src\Reconciliation\Domain\Contracts\ProposalRepository;
use Src\Reconciliation\Infrastructure\Ai\OllamaProductMatcher;
use Src\Reconciliation\Infrastructure\Persistence\EloquentProposalRepository;
use Src\Reconciliation\Infrastructure\Store\WooCommerceStock;

/** Connects each Reconciliation port to its adapter. */
class ReconciliationServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ProductMatcher::class, OllamaProductMatcher::class);
        $this->app->bind(StoreStock::class, WooCommerceStock::class);
        $this->app->bind(ProposalRepository::class, EloquentProposalRepository::class);
    }
}
