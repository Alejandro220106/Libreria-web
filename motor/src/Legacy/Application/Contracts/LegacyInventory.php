<?php

namespace Src\Legacy\Application\Contracts;

use Src\Legacy\Domain\Entities\LegacyItem;
use Src\Legacy\Domain\Exceptions\LegacyUnavailable;

/**
 * Port to read the legacy inventory. Business code (the reconciliation) only
 * knows this interface; the SOAP adapter lives in Infrastructure, so tests can
 * replace it without a real SOAP service.
 */
interface LegacyInventory
{
    /**
     * Calls the ListarInventario operation.
     *
     * @return list<LegacyItem>
     *
     * @throws LegacyUnavailable When the service fails, times out or answers with a SOAP Fault.
     */
    public function listInventory(): array;
}
