<?php

namespace Src\Legacy\Infrastructure\Soap;

use SoapClient;

/**
 * Builds the PHP SoapClient. It is a class of its own only so tests can bind a
 * fake client here: no test ever opens a real connection to the legacy system.
 */
class SoapClientFactory
{
    public function make(string $wsdl, int $timeout): SoapClient
    {
        return new SoapClient($wsdl, [
            'connection_timeout' => $timeout,
            'cache_wsdl' => WSDL_CACHE_MEMORY,
            'exceptions' => true,
            'trace' => true, // keeps the response headers, to log the HTTP code of a fault
        ]);
    }
}
