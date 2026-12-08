<?php

return [

    // WSDL of the legacy SOAP service (heredado/), for example https://<host>/index.php?wsdl
    'wsdl' => env('HEREDADO_WSDL'),

    // Brief 4.1.6: the call waits at most 10 seconds.
    'timeout' => (int) env('HEREDADO_TIMEOUT', 10),

];
