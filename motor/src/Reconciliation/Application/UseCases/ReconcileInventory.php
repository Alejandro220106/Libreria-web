<?php

namespace Src\Reconciliation\Application\UseCases;

use Src\Catalog\Domain\Contracts\ProductRepository;
use Src\Legacy\Application\Contracts\LegacyInventory;
use Src\Legacy\Domain\Exceptions\LegacyUnavailable;
use Src\Reconciliation\Domain\Entities\ReconciliationLine;
use Src\Reconciliation\Domain\Entities\StoreProduct;
use Src\Reconciliation\Domain\Services\InventoryReconciler;

/**
 * Compares the engine's copy of the store catalog with the legacy inventory (#61).
 *
 * It reads both sides through their ports, so a test can replace the SOAP service and the
 * database. It only reports differences; it never writes to the store or the legacy system.
 */
class ReconcileInventory
{
    public function __construct(
        private readonly ProductRepository $products,
        private readonly LegacyInventory $legacy,
        private readonly InventoryReconciler $reconciler,
    ) {}

    /**
     * @return list<ReconciliationLine>
     *
     * @throws LegacyUnavailable When the legacy system does not answer: a report with
     *                           one side missing would show every book as a difference.
     */
    public function handle(): array
    {
        $items = $this->legacy->listInventory();

        $products = array_map(
            fn (array $product) => new StoreProduct($product['sku'], $product['name'], $product['stock']),
            $this->products->listForReconciliation(),
        );

        return $this->reconciler->reconcile($products, $items);
    }
}
