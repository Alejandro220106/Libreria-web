# Informe de calidad

Apartado 4.7 del Proyecto Integrador.

## 1. ISO/IEC 25010

Datos de la bitácora (`integration_logs`, sin los datos de prueba del seeder) en el entorno local, entre el 16/11 y el 7/12 de 2026. La muestra es pequeña (47 intercambios), así que describe las pruebas de integración, no un uso real. Hay que repetirla en el sistema desplegado.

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

## 2. Lighthouse

Puntajes móviles de inicio y producto, comparados con la base y con la explicación de cada cambio: [calidad-final.md](calidad-final.md) (base en [calidad-inicial.md](calidad-inicial.md)).

| Página | Medición | Rendimiento | Accesibilidad | Buenas prácticas | SEO |
| --- | --- | --- | --- | --- | --- |
| Inicio | Base | 98 | 96 | 100 | 92 |
| Inicio | Final | 88 | 100 | 100 | 92 |
| Producto | Base | 97 | 97 | 100 | 92 |
| Producto | Final | 97 | 100 | 100 | 92 |

## 3. WCAG 2.2

**PENDIENTE.** Falta revisar al menos cinco criterios en la tienda encendida y guardar la evidencia de cada uno. Criterios propuestos:

| Criterio | Nivel | Cómo comprobarlo | Resultado | Evidencia |
| --- | --- | --- | --- | --- |
| 1.1.1 Contenido no textual | A | Cada portada tiene texto alternativo | | |
| 1.4.3 Contraste mínimo | AA | Contraste de texto y botones, 4,5:1 | | |
| 2.1.1 Teclado | A | Comprar un libro solo con el teclado | | |
| 2.4.7 Foco visible | AA | Se ve dónde está el foco al usar Tab | | |
| 3.1.1 Idioma de la página | A | `<html lang="es">` en el código fuente | | |

## 4. OWASP API Security Top 10 (2023)

| Riesgo | Estado | Evidencia |
| --- | --- | --- |
| API1 Autorización a nivel de objeto | Mitigado | Un operador solo revierte sus propias decisiones: Gate `revert-decision`; `tests/Feature/ReconciliationTest.php` |
| API2 Autenticación rota | Mitigado | Tokens de Sanctum y 5 intentos por minuto por IP: `tests/Feature/ApiAuthenticationTest.php`, `IssueTokenTest.php`, `RateLimitTest.php` |
| API4 Consumo de recursos sin restricción | Mitigado | Límites de tasa (`config/api.php`), `por_pagina` máximo 100 y tiempos de espera en cada llamada saliente: `RateLimitTest.php` |
| API5 Autorización a nivel de función | Mitigado | Solo el administrador ejecuta la reconciliación: `RolePermissionsTest.php`, `ReconciliationTest.php` |
| API8 Configuración de seguridad incorrecta | **Pendiente** | En el despliegue deben quedar `APP_ENV=production` y `APP_DEBUG=false` con HTTPS (#64) |
| API10 Consumo inseguro de API | Mitigado | Firma HMAC del webhook (`WebhookSignatureTest.php`) y validación de las respuestas del modelo contra su esquema (`ReconciliationTest.php`, `tests/Auditoria/InteligenciaArtificial/InyeccionDireccionTest.php`) |
