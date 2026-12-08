<?php

namespace Src\Reconciliation\Application\UseCases;

use Src\Legacy\Application\Contracts\LegacyInventory;
use Src\Legacy\Domain\Entities\LegacyItem;
use Src\Legacy\Domain\Exceptions\LegacyUnavailable;
use Src\Reconciliation\Application\Contracts\ProductMatcher;
use Src\Reconciliation\Domain\Contracts\ProposalRepository;
use Throwable;

/**
 * Brief 4.2: pair equal SKUs without AI, ask the model only about the rest,
 * apply what is certain enough and queue the doubtful pairs for a person.
 */
class RunReconciliation
{
    public function __construct(
        private readonly LegacyInventory $legacy,
        private readonly ProposalRepository $proposals,
        private readonly ProductMatcher $matcher,
        private readonly DecideProposal $decide,
    ) {}

    /** @return array{heredado_disponible: bool, aplicadas: int, pendientes: int, descartadas: int, omitidas: int} */
    public function handle(?int $userId = null): array
    {
        $summary = ['heredado_disponible' => true, 'aplicadas' => 0, 'pendientes' => 0, 'descartadas' => 0, 'omitidas' => 0];

        try {
            $items = $this->legacy->listInventory();
        } catch (LegacyUnavailable) {
            // Already logged as "heredado": the engine goes on without crashing.
            return [...$summary, 'heredado_disponible' => false];
        }

        $products = $this->proposals->candidates();
        $bySku = array_column(array_filter($products, fn (array $p) => $p['sku'] !== null), null, 'sku');

        $taken = [];
        $unpaired = [];

        // First pass, without AI: the code is the SKU.
        foreach ($items as $item) {
            $product = $bySku[$item->code] ?? null;

            if ($product === null) {
                $unpaired[] = $item;

                continue;
            }

            $taken[] = $product['id'];

            if ($this->isDecided($item->code)) {
                $summary['omitidas']++;

                continue;
            }

            $this->process($item, $product, 'sku', 1.0, 'El código es igual al SKU del producto.', $userId, $summary);
        }

        // The model only chooses among products that no SKU already claimed.
        $free = array_values(array_filter($products, fn (array $p) => ! in_array($p['id'], $taken, true)));
        $candidates = array_map(fn (array $p) => ['id' => $p['id'], 'nombre' => $p['nombre']], $free);
        $byId = array_column($free, null, 'id');

        foreach ($unpaired as $item) {
            if ($this->isDecided($item->code)) {
                $summary['omitidas']++;

                continue;
            }

            try {
                $reply = $this->matcher->propose($item, $candidates);
            } catch (Throwable) {
                $summary['descartadas']++;

                continue;
            }

            $product = $reply['id_producto'] === null ? null : ($byId[$reply['id_producto']] ?? null);
            $this->process($item, $product, 'ai', $reply['confianza'], $reply['justificacion'], $userId, $summary);
        }

        return $summary;
    }

    private function isDecided(string $code): bool
    {
        $existing = $this->proposals->findByItemCode($code);

        return $existing !== null && $existing['status'] !== 'pendiente';
    }

    /**
     * @param  array{id: int, sku: ?string, nombre: string}|null  $product
     * @param  array<string, mixed>  $summary
     */
    private function process(LegacyItem $item, ?array $product, string $method, float $confidence, string $justification, ?int $userId, array &$summary): void
    {
        $proposal = $this->proposals->save([
            'item_code' => $item->code,
            'item_description' => $item->description,
            'item_category' => $item->category,
            'legacy_stock' => $item->stock,
            'product_woo_id' => $product['id'] ?? null,
            'product_name' => $product['nombre'] ?? null,
            'method' => $method,
            'confidence' => $confidence,
            'justification' => $justification,
            'status' => 'pendiente',
        ]);

        if ($product === null || $confidence < (float) config('reconciliation.min_confidence')) {
            $summary['pendientes']++;

            return;
        }

        try {
            $this->decide->approve($proposal['id'], $userId);
            $summary['aplicadas']++;
        } catch (Throwable) {
            // The store failed (already logged): it stays pending for a person.
            $summary['pendientes']++;
        }
    }
}
