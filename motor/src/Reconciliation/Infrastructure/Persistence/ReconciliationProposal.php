<?php

namespace Src\Reconciliation\Infrastructure\Persistence;

use Illuminate\Database\Eloquent\Model;

class ReconciliationProposal extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'confidence' => 'float',
            'legacy_stock' => 'integer',
            'previous_stock' => 'integer',
            'product_woo_id' => 'integer',
            'decided_by' => 'integer',
            'decided_at' => 'datetime',
        ];
    }

    /** @return array<string, mixed> Shape of the API response. */
    public function toContract(): array
    {
        return [
            'id' => $this->id,
            'codigo_articulo' => $this->item_code,
            'descripcion' => $this->item_description,
            'categoria' => $this->item_category,
            'existencias_heredado' => $this->legacy_stock,
            'id_producto' => $this->product_woo_id,
            'producto' => $this->product_name,
            'metodo' => $this->method,
            'confianza' => $this->confidence,
            'justificacion' => $this->justification,
            'estado' => $this->status,
            'existencias_anteriores' => $this->previous_stock,
            'decidido_por' => $this->decided_by,
            'decidido_en' => $this->decided_at?->toIso8601String(),
        ];
    }
}
