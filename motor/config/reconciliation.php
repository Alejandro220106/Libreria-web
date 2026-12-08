<?php

return [

    // Brief 4.2.5: from this confidence a pair is applied without asking a person.
    'min_confidence' => (float) env('RECONCILIATION_MIN_CONFIDENCE', 0.85),

    // Published schema every model reply must match (brief 4.2.4).
    'schema_path' => resource_path('esquemas/reconciliacion.json'),

];
