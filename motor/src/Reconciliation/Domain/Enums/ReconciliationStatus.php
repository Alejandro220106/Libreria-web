<?php

namespace Src\Reconciliation\Domain\Enums;

/** What the reconciliation found for one book. */
enum ReconciliationStatus: string
{
    case Matched = 'matched';
    case StockMismatch = 'stock_mismatch';
    case OnlyInStore = 'only_in_store';
    case OnlyInLegacy = 'only_in_legacy';
    case Ambiguous = 'ambiguous';

    /** Text shown to the store administrator. */
    public function label(): string
    {
        return match ($this) {
            self::Matched => 'coincide',
            self::StockMismatch => 'existencias distintas',
            self::OnlyInStore => 'solo en la tienda',
            self::OnlyInLegacy => 'solo en el heredado',
            self::Ambiguous => 'ambiguo',
        };
    }
}
