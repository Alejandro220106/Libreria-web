<?php

namespace Src\Reconciliation\Application\Contracts;

/** Port to read and write the stock of one product in the store. */
interface StoreStock
{
    public function get(int $productId): int;

    public function set(int $productId, int $quantity): void;
}
