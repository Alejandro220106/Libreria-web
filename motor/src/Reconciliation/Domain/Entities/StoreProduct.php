<?php

namespace Src\Reconciliation\Domain\Entities;

/**
 * A product of the engine's copy of the store catalog, with only what the
 * reconciliation compares. A null stock means the store does not manage it.
 */
final readonly class StoreProduct
{
    public function __construct(
        public ?string $sku,
        public string $name,
        public ?int $stock,
    ) {}
}
