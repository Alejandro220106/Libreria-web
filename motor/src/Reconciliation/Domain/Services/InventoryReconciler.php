<?php

namespace Src\Reconciliation\Domain\Services;

use Src\Legacy\Domain\Entities\LegacyItem;
use Src\Reconciliation\Domain\Entities\ReconciliationLine;
use Src\Reconciliation\Domain\Entities\StoreProduct;
use Src\Reconciliation\Domain\Enums\ReconciliationStatus;

/**
 * Compares the engine's copy of the store catalog with the legacy inventory (#61).
 *
 * It only reports: it never changes either side, because deciding which system is
 * right is a person's call. Plain PHP, so the rules are tested without a database.
 */
final class InventoryReconciler
{
    public function __construct(private readonly TitleMatcher $matcher) {}

    /**
     * @param  list<StoreProduct>  $products
     * @param  list<LegacyItem>  $items
     * @return list<ReconciliationLine> One line per product, then the legacy items no product took.
     */
    public function reconcile(array $products, array $items): array
    {
        $pairedItems = array_fill(0, count($products), []);
        $unpaired = [];

        // 1. Pair each legacy item with the product it describes.
        foreach ($items as $item) {
            $candidates = array_keys(array_filter(
                $products,
                fn (StoreProduct $product) => $this->matcher->matches($product->name, $item->description),
            ));

            if (count($candidates) === 1) {
                $pairedItems[$candidates[0]][] = $item;
            } else {
                // No product, or more than one: never guess, report it.
                $unpaired[] = $this->unpairedLine($item, array_map(fn (int $i) => $products[$i]->sku ?? $products[$i]->name, $candidates));
            }
        }

        // 2. One line per product, with the stock of all its legacy items added up
        //    (the same book can be in more than one warehouse).
        $lines = [];
        foreach ($products as $index => $product) {
            $lines[] = $this->productLine($product, $pairedItems[$index]);
        }

        return [...$lines, ...$unpaired];
    }

    /** @param  list<LegacyItem>  $items */
    private function productLine(StoreProduct $product, array $items): ReconciliationLine
    {
        if ($items === []) {
            return new ReconciliationLine(ReconciliationStatus::OnlyInStore, $product->sku, $product->name, $product->stock);
        }

        $legacyStock = array_sum(array_map(fn (LegacyItem $item) => $item->stock, $items));

        // When the store does not manage the stock, only the title can be compared.
        $status = $product->stock === null || $product->stock === $legacyStock
            ? ReconciliationStatus::Matched
            : ReconciliationStatus::StockMismatch;

        return new ReconciliationLine(
            status: $status,
            sku: $product->sku,
            name: $product->name,
            storeStock: $product->stock,
            legacyCodes: array_map(fn (LegacyItem $item) => $item->code, $items),
            legacyDescription: $items[0]->description,
            legacyStock: $legacyStock,
        );
    }

    /** @param  list<string>  $candidateSkus */
    private function unpairedLine(LegacyItem $item, array $candidateSkus): ReconciliationLine
    {
        return new ReconciliationLine(
            status: $candidateSkus === [] ? ReconciliationStatus::OnlyInLegacy : ReconciliationStatus::Ambiguous,
            legacyCodes: [$item->code],
            legacyDescription: $item->description,
            legacyStock: $item->stock,
            candidateSkus: $candidateSkus,
        );
    }
}
