<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Src\Reconciliation\Application\UseCases\RunReconciliation;

class RunReconciliationCommand extends Command
{
    protected $signature = 'heredado:reconciliar';

    protected $description = 'Reconcile the legacy inventory with the store (same process as the API endpoint)';

    public function handle(RunReconciliation $reconciliation): int
    {
        $summary = $reconciliation->handle();

        if (! $summary['heredado_disponible']) {
            $this->error('The legacy system is not available. The failure is in the integration log.');

            return self::FAILURE;
        }

        $this->info(sprintf(
            '%d aplicadas, %d pendientes, %d descartadas, %d ya decididas.',
            $summary['aplicadas'], $summary['pendientes'], $summary['descartadas'], $summary['omitidas'],
        ));

        return self::SUCCESS;
    }
}
