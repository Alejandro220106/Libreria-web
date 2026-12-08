<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Src\Legacy\Domain\Exceptions\LegacyUnavailable;
use Src\Reconciliation\Application\UseCases\ReconcileInventory;
use Src\Reconciliation\Domain\Entities\ReconciliationLine;
use Src\Reconciliation\Domain\Enums\ReconciliationStatus;

class ReconcileInventoryCommand extends Command
{
    protected $signature = 'inventario:conciliar
        {--solo-diferencias : Hide the books that match in both systems}';

    protected $description = 'Compare the store catalog with the legacy inventory and report the differences';

    public function handle(ReconcileInventory $reconcile): int
    {
        try {
            $lines = $reconcile->handle();
        } catch (LegacyUnavailable) {
            // The failed call is already in the integration log as "heredado".
            $this->error('The legacy system is not available. No report was made.');

            return self::FAILURE;
        }

        $matched = count(array_filter($lines, fn (ReconciliationLine $line) => $line->status === ReconciliationStatus::Matched));
        $shown = $this->option('solo-diferencias')
            ? array_filter($lines, fn (ReconciliationLine $line) => $line->status !== ReconciliationStatus::Matched)
            : $lines;

        $this->table(
            ['Estado', 'SKU tienda', 'Producto', 'Existencias tienda', 'Código heredado', 'Descripción heredado', 'Existencias heredado'],
            array_map(fn (ReconciliationLine $line) => [
                $line->status->label(),
                $line->sku ?? ($line->candidateSkus === [] ? '-' : 'posibles: '.implode(', ', $line->candidateSkus)),
                $line->name ?? '-',
                $line->storeStock ?? '-',
                $line->legacyCodes === [] ? '-' : implode(', ', $line->legacyCodes),
                $line->legacyDescription ?? '-',
                $line->legacyStock ?? '-',
            ], array_values($shown)),
        );

        $this->info(sprintf('%d coinciden, %d con diferencias.', $matched, count($lines) - $matched));

        return self::SUCCESS;
    }
}
