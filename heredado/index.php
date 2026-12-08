<?php

declare(strict_types=1);

/*
 * Legacy inventory system (SOAP).
 *
 * GET  index.php?wsdl  -> publishes the WSDL with this service's real URL.
 * POST index.php       -> handles the SOAP call ListarInventario.
 *
 * It is independent from the engine: its only data is inventario.json.
 */

const WSDL_FILE = __DIR__.'/inventario.wsdl';
const DATA_FILE = __DIR__.'/inventario.json';

// Never print PHP errors as HTML: a SOAP client only understands XML.
ini_set('display_errors', '0');
ini_set('soap.wsdl_cache_enabled', '0');

// Turn warnings and notices into exceptions so they end as a SOAP Fault.
set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
    throw new ErrorException($message, 0, $severity, $file, $line);
});

function serviceUrl(): string
{
    // Behind a proxy (tunnel or hosting) the original scheme comes in this header.
    $https = ($_SERVER['HTTPS'] ?? '') === 'on'
        || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    $scheme = $https ? 'https' : 'http';
    $path = strtok($_SERVER['REQUEST_URI'] ?? '/', '?');

    return $scheme.'://'.($_SERVER['HTTP_HOST'] ?? 'localhost').$path;
}

final class InventarioService
{
    /**
     * The only operation. With document/literal, PHP receives the empty
     * request element and returns the response element's content.
     */
    public function ListarInventario(): array
    {
        try {
            $articulos = json_decode(
                file_get_contents(DATA_FILE),
                true,
                flags: JSON_THROW_ON_ERROR,
            );
        } catch (Throwable) {
            // The detail stays on the server; the client gets a clear, safe message.
            throw new SoapFault('Server', 'The inventory could not be read.');
        }

        return ['articulo' => $articulos];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['wsdl'])) {
    header('Content-Type: text/xml; charset=utf-8');
    echo str_replace('__SERVICE_URL__', htmlspecialchars(serviceUrl(), ENT_XML1), file_get_contents(WSDL_FILE));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    header('Content-Type: text/plain; charset=utf-8');
    echo "SOAP service. The WSDL is at ?wsdl\n";
    exit;
}

$server = new SoapServer(WSDL_FILE, ['cache_wsdl' => WSDL_CACHE_NONE]);
$server->setObject(new InventarioService());

try {
    $server->handle();
} catch (Throwable) {
    // Anything unexpected still answers as a SOAP Fault, never as an error page.
    $server->fault('Server', 'Internal error in the inventory service.');
}
