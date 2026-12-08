<?php

use Src\Legacy\Domain\Entities\LegacyItem;
use Src\Reconciliation\Domain\Entities\ReconciliationLine;
use Src\Reconciliation\Domain\Entities\StoreProduct;
use Src\Reconciliation\Domain\Enums\ReconciliationStatus;
use Src\Reconciliation\Domain\Services\InventoryReconciler;
use Src\Reconciliation\Domain\Services\TitleMatcher;

function reconcilerLegacyItem(string $code, string $description, int $stock, string $warehouse = 'CENTRAL'): LegacyItem
{
    return new LegacyItem(code: $code, description: $description, category: 'NOV', stock: $stock, warehouse: $warehouse);
}

/**
 * @param  list<StoreProduct>  $products
 * @param  list<LegacyItem>  $items
 * @return list<ReconciliationLine>
 */
function reconcile(array $products, array $items): array
{
    return (new InventoryReconciler(new TitleMatcher))->reconcile($products, $items);
}

it('marks a book with the same stock in both systems as matched', function () {
    $lines = reconcile(
        [new StoreProduct('LIB-MAM-01', 'Mamita Yunai', 17)],
        [reconcilerLegacyItem('LIB-00005', 'MAMITA YUNAI - FALLAS', 17)],
    );

    expect($lines)->toHaveCount(1)
        ->and($lines[0]->status)->toBe(ReconciliationStatus::Matched)
        ->and($lines[0]->sku)->toBe('LIB-MAM-01')
        ->and($lines[0]->legacyCodes)->toBe(['LIB-00005']);
});

it('reports a stock difference', function () {
    $lines = reconcile(
        [new StoreProduct('LIB-CIE-01', 'Cien años de soledad', 6)],
        [reconcilerLegacyItem('LIB-00001-TB', 'CIEN ANOS SOLEDAD T/BLDA', 14)],
    );

    expect($lines[0]->status)->toBe(ReconciliationStatus::StockMismatch)
        ->and($lines[0]->storeStock)->toBe(6)
        ->and($lines[0]->legacyStock)->toBe(14);
});

it('adds up the stock of every legacy item of the same book', function () {
    $lines = reconcile(
        [new StoreProduct('LIB-PRI-01', 'El principito', 7)],
        [
            reconcilerLegacyItem('LIB-00008-TD', 'PRINCIPITO T/DURA', 4, 'CENTRAL'),
            reconcilerLegacyItem('LIB-00009', 'EL PRINCIPITO', 3, 'SUC-SC'),
        ],
    );

    expect($lines)->toHaveCount(1)
        ->and($lines[0]->status)->toBe(ReconciliationStatus::Matched)
        ->and($lines[0]->legacyStock)->toBe(7)
        ->and($lines[0]->legacyCodes)->toBe(['LIB-00008-TD', 'LIB-00009']);
});

it('reports books that only one system has', function () {
    $lines = reconcile(
        [new StoreProduct('LIB-CEN-01', 'Cenizas', 15)],
        [reconcilerLegacyItem('INV-0202', 'SEPARADOR CUERO CAFE', 60)],
    );

    $byStatus = collect($lines)->keyBy(fn (ReconciliationLine $line) => $line->status->value);

    expect($lines)->toHaveCount(2)
        ->and($byStatus['only_in_store']->sku)->toBe('LIB-CEN-01')
        ->and($byStatus['only_in_store']->legacyStock)->toBeNull()
        ->and($byStatus['only_in_legacy']->legacyCodes)->toBe(['INV-0202'])
        ->and($byStatus['only_in_legacy']->sku)->toBeNull();
});

it('flags a legacy item that fits more than one product instead of guessing', function () {
    $lines = reconcile(
        [new StoreProduct('LIB-COS-01', 'Cosmos', 3), new StoreProduct('LIB-COS-02', 'Cosmos', 2)],
        [reconcilerLegacyItem('LIB-00030', 'COSMOS - SAGAN', 3)],
    );

    $ambiguous = collect($lines)->first(fn (ReconciliationLine $line) => $line->status === ReconciliationStatus::Ambiguous);

    expect($ambiguous->legacyCodes)->toBe(['LIB-00030'])
        ->and($ambiguous->candidateSkus)->toBe(['LIB-COS-01', 'LIB-COS-02'])
        // The two candidates are not paired with anything, so each one is reported on its own too.
        ->and(collect($lines)->where('status', ReconciliationStatus::OnlyInStore)->count())->toBe(2);
});

it('compares only the title when the store does not manage the stock', function () {
    $lines = reconcile(
        [new StoreProduct('LIB-AGE-VAR', 'Agenda anual', null)],
        [reconcilerLegacyItem('INV-0301', 'AGENDA ANUAL 2027', 40)],
    );

    expect($lines[0]->status)->toBe(ReconciliationStatus::Matched)
        ->and($lines[0]->storeStock)->toBeNull();
});
