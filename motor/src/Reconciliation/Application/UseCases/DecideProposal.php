<?php

namespace Src\Reconciliation\Application\UseCases;

use Src\Reconciliation\Application\Contracts\StoreStock;
use Src\Reconciliation\Domain\Contracts\ProposalRepository;
use Src\Reconciliation\Domain\Exceptions\InvalidProposalAction;

/** Approve, reject and revert a proposal (brief 4.2.6 and 4.2.7). */
class DecideProposal
{
    public function __construct(
        private readonly ProposalRepository $proposals,
        private readonly StoreStock $store,
    ) {}

    /** @return array<string, mixed> */
    public function approve(int $id, ?int $userId): array
    {
        $proposal = $this->proposalIn($id, ['pendiente']);

        if ($proposal['product_woo_id'] === null) {
            throw new InvalidProposalAction('The proposal has no product to apply.');
        }

        // Read before writing, so a revert can restore it.
        $previous = $this->store->get($proposal['product_woo_id']);
        $this->store->set($proposal['product_woo_id'], $proposal['legacy_stock']);

        return $this->proposals->decide($id, 'aprobar', $userId, ['status' => 'aplicada', 'previous_stock' => $previous]);
    }

    /** @return array<string, mixed> */
    public function reject(int $id, ?int $userId): array
    {
        $this->proposalIn($id, ['pendiente']);

        return $this->proposals->decide($id, 'rechazar', $userId, ['status' => 'rechazada']);
    }

    /** @return array<string, mixed> */
    public function revert(int $id, ?int $userId): array
    {
        $proposal = $this->proposalIn($id, ['aplicada', 'rechazada']);

        if ($proposal['status'] === 'aplicada' && $proposal['previous_stock'] !== null) {
            $this->store->set($proposal['product_woo_id'], $proposal['previous_stock']);
        }

        return $this->proposals->decide($id, 'revertir', $userId, ['status' => 'pendiente', 'previous_stock' => null]);
    }

    /**
     * @param  list<string>  $allowed
     * @return array<string, mixed>
     */
    private function proposalIn(int $id, array $allowed): array
    {
        $proposal = $this->proposals->find($id);

        if ($proposal === null || ! in_array($proposal['status'], $allowed, true)) {
            throw new InvalidProposalAction('The proposal does not allow this action.');
        }

        return $proposal;
    }
}
