<?php

use App\Enums\Role;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Src\Catalog\Infrastructure\Persistence\Models\Product;
use Src\IntegrationLog\Infrastructure\Persistence\Models\IntegrationLog;
use Src\Legacy\Application\Contracts\LegacyInventory;
use Src\Legacy\Domain\Entities\LegacyItem;
use Src\Legacy\Infrastructure\Soap\SoapClientFactory;
use Src\Reconciliation\Infrastructure\Persistence\ReconciliationProposal;
use Tests\Support\RefreshDatabaseAsOwner;

uses(RefreshDatabaseAsOwner::class);

beforeEach(function () {
    config(['store.url' => 'https://tienda.test', 'store.backoff_ms' => 0, 'ai.ollama_url' => 'http://ia.test']);
    Product::factory()->create(['woo_id' => 10, 'sku' => 'LIB-00010', 'name' => 'Cocorí', 'stock' => 25]);
    Product::factory()->create(['woo_id' => 27, 'sku' => 'LIB-00027', 'name' => 'Marcos Ramírez', 'stock' => 16]);
});

function legacyHas(LegacyItem ...$items): void
{
    app()->instance(LegacyInventory::class, new class($items) implements LegacyInventory
    {
        public function __construct(private array $items) {}

        public function listInventory(): array
        {
            return $this->items;
        }
    });
}

function fakeStoreAndModel(array $reply = []): void
{
    Http::fake([
        'tienda.test/*' => Http::response(['stock_quantity' => 25]),
        'ia.test/*' => Http::response(['message' => ['content' => json_encode($reply)]]),
    ]);
}

function sameSkuItem(): LegacyItem
{
    return new LegacyItem('LIB-00010', 'COCORI', 'AUT-CR', 30, 'CENTRAL');
}

function otherCodeItem(): LegacyItem
{
    return new LegacyItem('INV-0101', 'MARCOS RAMIREZ', 'AUT-CR', 19, 'CENTRAL');
}

function doubtfulReply(): array
{
    return ['codigo_articulo' => 'INV-0101', 'id_producto' => 27, 'confianza' => 0.6, 'justificacion' => 'Parecido.'];
}

it('survives a SOAP Fault and logs it', function () {
    app()->instance(SoapClientFactory::class, new class extends SoapClientFactory
    {
        public function make(string $wsdl, int $timeout): SoapClient
        {
            throw new SoapFault('Server', 'boom');
        }
    });

    $this->artisan('heredado:reconciliar')->assertFailed();

    expect(IntegrationLog::sole()->system->contract())->toBe('heredado');
});

it('pairs an equal SKU without calling the model', function () {
    legacyHas(sameSkuItem());
    fakeStoreAndModel();

    $this->artisan('heredado:reconciliar')->assertSuccessful();

    Http::assertNotSent(fn (Request $r) => str_contains($r->url(), 'ia.test'));
    Http::assertSent(fn (Request $r) => $r->method() === 'PUT' && $r['stock_quantity'] === 30);
    expect(ReconciliationProposal::sole())->status->toBe('aplicada')->previous_stock->toBe(25);
});

it('keeps a low confidence proposal pending and leaves the stock alone', function () {
    legacyHas(otherCodeItem());
    fakeStoreAndModel(doubtfulReply());

    $this->artisan('heredado:reconciliar')->assertSuccessful();

    Http::assertNotSent(fn (Request $r) => $r->method() === 'PUT');
    expect(ReconciliationProposal::sole()->status)->toBe('pendiente');
});

it('discards a model reply that does not match the schema and logs it', function () {
    legacyHas(otherCodeItem());
    fakeStoreAndModel(['codigo_articulo' => 'INV-0101', 'id_producto' => 27, 'confianza' => 7]);

    $this->artisan('heredado:reconciliar')->assertSuccessful();

    expect(ReconciliationProposal::count())->toBe(0)
        ->and(IntegrationLog::where('operation', 'match_product')->sole()->status->contract())->toBe('fallo');
});

it('answers 403 when an operator runs the reconciliation', function () {
    actingAsRole(Role::Operator);

    $this->postJson('/api/v1/reconciliaciones/ejecutar')->assertForbidden();
});

it('lets an operator approve and revert their own decision, restoring the stock', function () {
    legacyHas(otherCodeItem());
    fakeStoreAndModel(doubtfulReply());
    $this->artisan('heredado:reconciliar');
    $user = actingAsRole(Role::Operator);
    $id = $this->getJson('/api/v1/reconciliaciones?estado=pendiente')->assertOk()->json('datos.0.id');

    $this->postJson("/api/v1/reconciliaciones/{$id}/aprobar")->assertOk()
        ->assertJsonPath('estado', 'aplicada')->assertJsonPath('decidido_por', $user->id);
    $this->postJson("/api/v1/reconciliaciones/{$id}/aprobar")->assertStatus(409);
    $this->postJson("/api/v1/reconciliaciones/{$id}/revertir")->assertOk()->assertJsonPath('estado', 'pendiente');

    Http::assertSent(fn (Request $r) => $r->method() === 'PUT' && $r['stock_quantity'] === 25);
});

it('forbids an operator to revert a decision of someone else', function () {
    legacyHas(sameSkuItem());
    fakeStoreAndModel();
    $this->artisan('heredado:reconciliar');
    actingAsRole(Role::Operator);

    $this->postJson('/api/v1/reconciliaciones/'.ReconciliationProposal::sole()->id.'/revertir')->assertForbidden();
});
