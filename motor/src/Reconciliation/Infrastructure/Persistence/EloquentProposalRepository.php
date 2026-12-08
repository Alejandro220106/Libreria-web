<?php

namespace Src\Reconciliation\Infrastructure\Persistence;

use Illuminate\Support\Facades\DB;
use Src\Catalog\Infrastructure\Persistence\Models\Product;
use Src\Reconciliation\Domain\Contracts\ProposalRepository;

class EloquentProposalRepository implements ProposalRepository
{
    public function candidates(): array
    {
        // Without managed stock there is nothing to update (variable parents).
        return Product::query()->whereNotNull('stock')->orderBy('name')->get(['woo_id', 'sku', 'name'])
            ->map(fn (Product $p) => ['id' => (int) $p->woo_id, 'sku' => $p->sku, 'nombre' => $p->name])
            ->all();
    }

    public function find(int $id): ?array
    {
        return ReconciliationProposal::find($id)?->toArray();
    }

    public function findByItemCode(string $code): ?array
    {
        return ReconciliationProposal::where('item_code', $code)->first()?->toArray();
    }

    public function save(array $data): array
    {
        return ReconciliationProposal::updateOrCreate(['item_code' => $data['item_code']], $data)->toArray();
    }

    public function decide(int $id, string $action, ?int $userId, array $changes): array
    {
        return DB::transaction(function () use ($id, $action, $userId, $changes) {
            $proposal = ReconciliationProposal::findOrFail($id);
            $proposal->update([...$changes, 'decided_by' => $userId, 'decided_at' => now()]);

            DB::table('reconciliation_decisions')->insert([
                'proposal_id' => $id, 'action' => $action, 'user_id' => $userId, 'decided_at' => now(),
            ]);

            return $proposal->toArray();
        });
    }
}
