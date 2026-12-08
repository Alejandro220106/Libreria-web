<?php

namespace Src\Reconciliation\Application\Contracts;

use Src\Legacy\Domain\Entities\LegacyItem;

/** Port to the AI model that proposes which store product a legacy item is. */
interface ProductMatcher
{
    /**
     * @param  list<array{id: int, nombre: string}>  $candidates
     * @return array{codigo_articulo: string, id_producto: ?int, confianza: float, justificacion: string}
     *
     * @throws \Throwable When the model fails or its reply is not valid; the reply is discarded and logged.
     */
    public function propose(LegacyItem $item, array $candidates): array;
}
