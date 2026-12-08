# Auditoría recibida

Pull requests que el equipo auditor envió en la Investigación aplicada 2 y la respuesta a cada uno (apartado 4.5 del Proyecto Integrador).

| Pull request | Hallazgo | Decisión | Corrección o argumento |
| --- | --- | --- | --- |
| [#166](https://github.com/Alejandro220106/Libreria-web/pull/166) | La IA puede cambiar la dirección del pedido si el texto del cliente trae instrucciones inyectadas (con confianza alta se guardaba) | **Aceptado** | Prueba integrada; corrección en [#177](https://github.com/Alejandro220106/Libreria-web/pull/177) y [#174](https://github.com/Alejandro220106/Libreria-web/pull/174). `tests/Auditoria/InteligenciaArtificial/InyeccionDireccionTest.php` pasa |
| [#171](https://github.com/Alejandro220106/Libreria-web/pull/171) | Siete pruebas de casos que ya se cumplían ("pruebas que pasan") | **Rechazado** (no se integra) | [Comentario técnico](https://github.com/Alejandro220106/Libreria-web/pull/171#issuecomment-7322338137): chocan con la configuración de `tests/Pest.php` y usan espacios de nombres que ya no existen |

## Otros hallazgos

| Reporte | Hallazgo | Decisión | Corrección |
| --- | --- | --- | --- |
| [Issue #165](https://github.com/Alejandro220106/Libreria-web/issues/165) | `php artisan migrate --seed` fallaba si la base de datos no existía | **Aceptado** | [#175](https://github.com/Alejandro220106/Libreria-web/pull/175) |
