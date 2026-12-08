<?php

namespace Src\Reconciliation\Domain\Contracts;

/** Port to keep the reconciliation proposals and their decisions. */
interface ProposalRepository
{
    /**
     * Products with managed stock that can be paired.
     *
     * @return list<array{id: int, sku: ?string, nombre: string}>
     */
    public function candidates(): array;

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array;

    /** @return array<string, mixed>|null */
    public function findByItemCode(string $code): ?array;

    /**
     * Creates or replaces the proposal of one legacy item.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function save(array $data): array;

    /**
     * Changes the status and records who decided and when.
     *
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed>
     */
    public function decide(int $id, string $action, ?int $userId, array $changes): array;
}
