# Informe de calidad

Apartado 4.7 del Proyecto Integrador.

## 1. ISO/IEC 25010

Datos de la bitácora (`integration_logs`, sin los datos de prueba del seeder) en el entorno local, entre el 16/11 y el 7/12 de 2026. La muestra es pequeña (47 intercambios), así que describe las pruebas de integración, no un uso real. Los datos del sistema desplegado están al final de esta sección.

Consulta usada:

```sql
SELECT system, count(*) AS total,
       count(*) FILTER (WHERE status = 'success') AS exitos,
       count(*) FILTER (WHERE status = 'failure') AS fallos,
       round(avg(duration_ms)) AS promedio_ms,
       percentile_cont(0.95) WITHIN GROUP (ORDER BY duration_ms) AS p95_ms
FROM integration_logs WHERE id < 900000 GROUP BY system;
```

| Sistema | Total | Éxitos | Fallos | Promedio | p95 |
| --- | --- | --- | --- | --- | --- |
| Tienda | 20 | 19 | 1 | 1391 ms | 8570 ms |
| Conector | 9 | 9 | 0 | 690 ms | 784 ms |
| Inteligencia artificial | 17 | 8 | 9 | 2543 ms | 7710 ms |
| Heredado | 1 | 1 | 0 | 35 ms | 35 ms |

### Fiabilidad

- **Métrica:** porcentaje de intercambios con éxito = éxitos / total.
- **Resultado:** tienda 95 %, conector 100 %, IA 47 %, heredado 100 % (una sola llamada).
- **Qué significa:** la tienda y el conector responden de forma estable. La IA es el punto débil: más de la mitad de las llamadas fallaron durante las pruebas. El motor lo tolera porque el pedido queda `pending_review` en vez de guardar un dato dudoso, pero cada fallo es trabajo manual.

### Eficiencia de desempeño

- **Métrica:** tiempo promedio y percentil 95 de respuesta por sistema.
- **Resultado:** tabla anterior. La API propia, medida con Newman sobre 50 000 registros, responde por debajo de 500 ms en las nueve peticiones ([calidad-final.md](calidad-final.md), apartado Motor).
- **Qué significa:** el tiempo lo ponen los sistemas externos. Por eso el pedido se procesa después de responder al webhook y cada llamada tiene tiempo de espera.

### En el sistema desplegado

Datos de la bitácora del motor en Railway el 8/12 de 2026 (50 intercambios, antes de cargar datos de prueba). El p95 es el valor del puesto 95 % de las duraciones ordenadas.

| Sistema | Total | Éxitos | Fallos | Promedio | p95 |
| --- | --- | --- | --- | --- | --- |
| Tienda | 30 | 30 | 0 | 346 ms | 972 ms |
| Conector | 3 | 3 | 0 | 308 ms | 631 ms |
| Inteligencia artificial | 16 | 12 | 4 | 4710 ms | 14566 ms |
| Heredado | 1 | 1 | 0 | 350 ms | 350 ms |

La tienda y el conector no fallaron. Una respuesta de la IA con poca confianza deja dos registros (la llamada con éxito y el rechazo), por eso sus fallos no son caídas del modelo. Su tiempo es el más alto porque el modelo corre en una computadora del equipo y se llega a él por un túnel.

## 2. Lighthouse

Puntajes móviles de inicio y producto, comparados con la base y con la explicación de cada cambio: [calidad-final.md](calidad-final.md) (base en [calidad-inicial.md](calidad-inicial.md)).

| Página | Medición | Rendimiento | Accesibilidad | Buenas prácticas | SEO |
| --- | --- | --- | --- | --- | --- |
| Inicio | Base | 98 | 96 | 100 | 92 |
| Inicio | Final | 88 | 100 | 100 | 92 |
| Producto | Base | 97 | 97 | 100 | 92 |
| Producto | Final | 97 | 100 | 100 | 92 |

## 3. WCAG 2.2

Revisión de la tienda desplegada (`https://wordpress-production-fb4e9cf4.up.railway.app`) el 8/12 de 2026, en inicio, tienda, producto de *Sapiens* y carrito.

| Criterio | Nivel | Cómo se comprobó | Resultado | Evidencia |
| --- | --- | --- | --- | --- |
| 1.1.1 Contenido no textual | A | Atributo `alt` de cada imagen, como visitante sin sesión | Cumple | Ninguna imagen sin `alt` ni con `alt` vacío en inicio y producto; las portadas dicen «Portada de …» |
| 1.4.3 Contraste mínimo | AA | Script en el navegador que calcula la razón entre color del texto y fondo (4,5:1; 3:1 en texto grande) | Cumple en lo medido | 0 textos por debajo del mínimo de 67 (inicio), 81 (tienda), 48 (producto) y 38 (carrito). El script omite texto sobre imágenes o degradados |
| 2.4.1 Evitar bloques | A | Primer elemento al usar Tab | Cumple | Enlace «Saltar al contenido» (`skip-link`) |
| 2.4.2 Titulado de páginas | A | Elemento `title` | Cumple | «Inicio - LibroLocura», «Tienda - LibroLocura», «Sapiens: de animales a dioses - LibroLocura», «Carrito - LibroLocura» |
| 2.4.7 Foco visible | AA | Recorrido con la tecla Tab en el inicio, leyendo el contorno de cada elemento enfocado | Cumple en lo recorrido | Contorno sólido en el enlace de salto, el logo, el menú, la búsqueda y la cuenta |
| 3.1.1 Idioma de la página | A | Atributo `lang` del documento | Cumple | `lang="es-CR"` en las cuatro páginas |

No se comprobó una compra completa solo con teclado (2.1.1), así que no se declara.

## 4. OWASP API Security Top 10 (2023)

| Riesgo | Estado | Evidencia |
| --- | --- | --- |
| API1 Autorización a nivel de objeto | Mitigado | Un operador solo revierte sus propias decisiones: Gate `revert-decision`; `tests/Feature/ReconciliationTest.php` |
| API2 Autenticación rota | Mitigado | Tokens de Sanctum y 5 intentos por minuto por IP: `tests/Feature/ApiAuthenticationTest.php`, `IssueTokenTest.php`, `RateLimitTest.php` |
| API4 Consumo de recursos sin restricción | Mitigado | Límites de tasa (`config/api.php`), `por_pagina` máximo 100 y tiempos de espera en cada llamada saliente: `RateLimitTest.php` |
| API5 Autorización a nivel de función | Mitigado | Solo el administrador ejecuta la reconciliación: `RolePermissionsTest.php`, `ReconciliationTest.php` |
| API8 Configuración de seguridad incorrecta | Mitigado | El motor desplegado usa HTTPS, `APP_ENV=production`, `APP_DEBUG=false` y cookie de sesión segura ([despliegue.md](despliegue.md)) |
| API10 Consumo inseguro de API | Mitigado | Firma HMAC del webhook (`WebhookSignatureTest.php`) y validación de las respuestas del modelo contra su esquema (`ReconciliationTest.php`, `tests/Auditoria/InteligenciaArtificial/InyeccionDireccionTest.php`) |
