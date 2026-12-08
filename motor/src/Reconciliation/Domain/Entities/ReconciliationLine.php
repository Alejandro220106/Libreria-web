<?php

namespace Src\Reconciliation\Domain\Entities;

use Src\Reconciliation\Domain\Enums\ReconciliationStatus;

/**
 * One row of the reconciliation report. The store side is null when only the legacy
 * system has the book, and the legacy side is empty when only the store has it.
 */
final readonly class ReconciliationLine
{
    /**
     * @param  list<string>  $legacyCodes  Legacy items paired with the product (several when the book is in more than one warehouse).
     * @param  list<string>  $candidateSkus  For an ambiguous item: every product it could be.
     */
    public function __construct(
        public ReconciliationStatus $status,
        public ?string $sku = null,
        public ?string $name = null,
        public ?int $storeStock = null,
        public array $legacyCodes = [],
        public ?string $legacyDescription = null,
        public ?int $legacyStock = null,
        public array $candidateSkus = [],
    ) {}
}
