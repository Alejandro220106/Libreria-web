<?php

use Illuminate\Support\Facades\Artisan;
use Src\Catalog\Infrastructure\Persistence\Models\Product;
use Src\Legacy\Application\Contracts\LegacyInventory;
use Src\Legacy\Domain\Entities\LegacyItem;
use Src\Legacy\Domain\Exceptions\LegacyUnavailable;
use Tests\Support\RefreshDatabaseAsOwner;

uses(RefreshDatabaseAsOwner::class);

/** Replaces the SOAP adapter with a fixed inventory, or with a failure. */
function useLegacyInventory(array|Throwable $answer): void
{
    app()->instance(LegacyInventory::class, new class($answer) implements LegacyInventory
    {
        public function __construct(private array|Throwable $answer) {}

        public function listInventory(): array
        {
            if ($this->answer instanceof Throwable) {
                throw $this->answer;
            }

            return $this->answer;
        }
    });
}

function reconciliationProduct(int $wooId, string $sku, string $name, ?int $stock): void
{
    Product::create([
        'woo_id' => $wooId,
        'sku' => $sku,
        'name' => $name,
        'type' => 'simple',
        'price' => 5000,
        'stock' => $stock,
        'categories' => [],
        'synced_at' => now(),
    ]);
}

beforeEach(function () {
    reconciliationProduct(1, 'LIB-MAM-01', 'Mamita Yunai', 17);
    reconciliationProduct(2, 'LIB-CIE-01', 'Cien años de soledad', 6);
    reconciliationProduct(3, 'LIB-CEN-01', 'Cenizas', 15);
});

it('prints the differences between the store and the legacy inventory', function () {
    useLegacyInventory([
        new LegacyItem('LIB-00005', 'MAMITA YUNAI - FALLAS', 'AUT-CR', 17, 'SUC-SC'),
        new LegacyItem('LIB-00001-TB', 'CIEN ANOS SOLEDAD T/BLDA', 'NOV', 14, 'CENTRAL'),
        new LegacyItem('INV-0202', 'SEPARADOR CUERO CAFE', 'PAP', 60, 'SUC-SC'),
    ]);

    // The whole table is one write, so read the full output instead of line expectations.
    $exitCode = Artisan::call('inventario:conciliar');
    $output = Artisan::output();

    expect($exitCode)->toBe(0)
        ->and($output)->toContain('existencias distintas')
        ->and($output)->toContain('LIB-00001-TB')
        ->and($output)->toContain('solo en la tienda')
        ->and($output)->toContain('solo en el heredado')
        ->and($output)->toContain('1 coinciden, 3 con diferencias');
});

it('can hide the books that match', function () {
    useLegacyInventory([new LegacyItem('LIB-00005', 'MAMITA YUNAI - FALLAS', 'AUT-CR', 17, 'SUC-SC')]);

    $this->artisan('inventario:conciliar', ['--solo-diferencias' => true])
        ->doesntExpectOutputToContain('LIB-MAM-01')
        ->expectsOutputToContain('LIB-CEN-01')
        ->assertSuccessful();
});

it('fails without inventing a report when the legacy system is down', function () {
    useLegacyInventory(new LegacyUnavailable('The legacy inventory is not available.'));

    $this->artisan('inventario:conciliar')
        ->expectsOutputToContain('The legacy system is not available')
        ->doesntExpectOutputToContain('solo en la tienda')
        ->assertFailed();
});
