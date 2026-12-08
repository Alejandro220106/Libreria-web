# Calidad final: comparación con la medición base

Segunda medición de la tienda con Lighthouse y tercera del motor con Newman, comparadas con las mediciones base. Corresponde al issue #66 y al apartado 5.5.3 del enunciado. Las bases están en [calidad-inicial.md](calidad-inicial.md) (tienda, #24) y [rendimiento.md](rendimiento.md) (motor, #81).

## Tienda

### Cómo se midió

- **Fecha:** 7 de diciembre de 2026.
- **Herramienta:** Lighthouse desde las herramientas de desarrollador de Microsoft Edge (basado en Chromium, el mismo Lighthouse que trae Brave).
- **Modo:** móvil (*Mobile*), navegación, las cuatro categorías.
- **Páginas:** las mismas dos de la base, inicio y `/producto/breve-historia-del-tiempo/`.
- **Entorno:** sitio local en Local (`https://libreria.local`).

**Diferencias con la medición base.** La base se hizo en otra computadora (`https://librera-avance2.local`, con Brave). Antes de medir hubo que corregir dos cosas del sitio local, porque si no la medición habría evaluado problemas de instalación y no la tienda:

1. **El tema hijo estaba incompleto.** La copia instalada en Local no tenía 12 archivos del repositorio (fuentes, partes, patrones y plantillas), y el navegador mostraba tres errores 404 al pedir las fuentes. Se copiaron los archivos de `tienda/themes/libreria-child/` sin sobrescribir nada; después de eso la copia quedó idéntica al repositorio y los errores desaparecieron.
2. **Xdebug estaba activo.** El depurador de PHP vigila cada línea que se ejecuta. Con él encendido el servidor tardaba de 3,7 a 6,1 s en empezar a responder el inicio; al apagarlo bajó a entre 0,6 y 1,2 s.

### Resultados

| Página | Medición | Rendimiento | Accesibilidad | Buenas prácticas | SEO |
| --- | --- | --- | --- | --- | --- |
| Inicio | Base (26 oct) | 98 | 96 | 100 | 92 |
| Inicio | Final (7 dic) | **88** ▼ | **100** ▲ | 100 | 92 |
| Producto | Base (26 oct) | 97 | 97 | 100 | 92 |
| Producto | Final (7 dic) | 97 | **100** ▲ | 100 | 92 |

Métricas del inicio en la medición final:

| FCP | LCP | TBT | CLS | Speed Index |
| --- | --- | --- | --- | --- |
| 1,7 s | 2,0 s | 80 ms | 0 | **14,2 s** |

- **Accesibilidad sube a 100 en las dos páginas.** Lighthouse ya no encuentra ningún problema de accesibilidad en ellas.
- **El rendimiento del inicio baja a 88 por el Speed Index.** En esa corrida Lighthouse midió una latencia del documento de 9,2 s: el servidor local tardó 9 segundos en entregar el HTML. FCP y LCP salen bien porque Lighthouse los calcula con un modelo de red simulada, mientras que la latencia del documento es real. La causa es el servidor local de esta computadora, no el código de la página: con el sitio ya en marcha, `curl` midió entre 0,6 y 1,2 s para la misma página, y la de producto, más liviana, se quedó en 97. Se debe repetir en la tienda desplegada (#64), que no comparte la computadora con el navegador.
- **SEO se queda en 92 en las dos páginas** por la misma razón que en la base: la página no tiene metadescripción. Yoast SEO está instalado, pero falta escribirla.

### Estado de las tres mejoras de la medición base

| Mejora | Inicio (base → final) | Producto (base → final) | Estado |
| --- | --- | --- | --- |
| 1. Tiempos de caché para archivos estáticos | 285 → 229 KiB | 92 → 60 KiB | Mejoró, sigue pendiente |
| 2. Recursos que bloquean el renderizado | 450 → 480 ms | 450 → 150 ms | Resuelta en producto, pendiente en el inicio |
| 3. Optimizar las imágenes | 211 → 152 KiB | aprobada | Mejoró, sigue pendiente en el inicio |

En el repositorio no hay registro de qué se cambió en la tienda para estas mejoras (#74). El estado de la tabla sale de lo que mide Lighthouse, no de una lista de cambios.

Lo que falta para cerrarlas:

1. **Caché:** cabeceras `Cache-Control` para imágenes, CSS y JS en el servidor del hosting, o un plugin de caché justificado en `docs/tienda.md`. En Local no se puede probar bien, porque el servidor es el de Local y no el del hosting.
2. **Bloqueo del renderizado en el inicio:** el inicio carga más hojas de estilo que el producto (los bloques de colección de productos de WooCommerce). Se puede revisar qué plugins agregan CSS en todas las páginas; en el sitio hay plugins como Elementor y WPForms Lite que no aparecen en `docs/tienda.md`.
3. **Imágenes del inicio:** las portadas del catálogo se sirven más grandes de lo que se muestran. Se resuelve subiéndolas al tamaño de la cuadrícula y en WebP.

### Hallazgos nuevos

- **Metadescripción** ausente en las dos páginas (afecta SEO).
- **Imágenes sin `width` y `height`** en la página del producto: el navegador no reserva su espacio y la página puede saltar al cargar. En el inicio esta auditoría pasa.
- **CSS sin usar:** 11 KiB en la página del producto.

## Motor

### Cómo se midió

El mismo método de [rendimiento.md](rendimiento.md): los mismos volúmenes (20 014 productos, 10 003 pedidos, 50 024 entradas de bitácora) cargados con `PerformanceSeeder` en `libreria_motor_testing`, Newman con `postman/motor-rendimiento.postman_collection.json` y 20 iteraciones (180 peticiones), `APP_DEBUG=false`, Windows 11 y PostgreSQL 18. El servidor es el de desarrollo de PHP, el mismo que arranca `php artisan serve`, con PHP 8.5.

### Resultados

Tiempos en milisegundos. La columna «Base» es la medición con PostgreSQL del 23 de noviembre.

| Petición | Promedio base | Promedio final | p95 base | p95 final | Máximo final |
| --- | --- | --- | --- | --- | --- |
| `GET /productos` (primera página) | 145 | 116 | 200 | 195 | 216 |
| `GET /productos?por_pagina=100` | 163 | 148 | 225 | 260 | 306 |
| `GET /productos?pagina=1300` | 150 | 129 | 196 | 214 | 222 |
| `GET /productos?sku=PERF-015000` | 143 | 128 | 203 | 210 | 213 |
| `GET /pedidos/205000` | 137 | 137 | 176 | 217 | 227 |
| `GET /pedidos/999999` (404) | 137 | 101 | 187 | 128 | 189 |
| `GET /bitacora` (primera página) | 144 | 122 | 183 | 205 | 214 |
| `GET /bitacora?sistema=tienda&estado=fallo` | 145 | 118 | 184 | 128 | 266 |
| `GET /bitacora?pagina=3000` | 219 | 159 | 328 | 233 | 259 |

- **0 fallos** en 180 peticiones y todas bajo la meta de 500 ms; el máximo fue 306 ms.
- **El promedio bajó en ocho de las nueve peticiones** y quedó igual en la otra. La mayor mejora es la página profunda de la bitácora: de 219 a 159 ms.
- **El p95 sube en algunas peticiones.** Con 20 muestras, el p95 es prácticamente el segundo valor más alto, así que lo mueve una sola petición lenta. El promedio es la cifra estable para comparar.
- Las conclusiones de `rendimiento.md` siguen en pie: la mayor parte del tiempo es el arranque de Laravel y la conexión a PostgreSQL, no las consultas.

## Conclusión

- **Motor:** cumple la meta con margen y no empeoró con los cambios del Proyecto Integrador.
- **Tienda:** la accesibilidad mejoró a 100, la página de producto mantiene su rendimiento y resolvió dos de las tres mejoras. El inicio todavía tiene pendientes de caché, bloqueo de renderizado e imágenes, y su puntaje de rendimiento está afectado por el servidor local.
- **Para la próxima medición:** repetirla en la tienda desplegada, escribir la metadescripción y agregar `width` y `height` a las imágenes del producto.

## Medición en el sistema desplegado (8 de diciembre de 2026)

### Lighthouse (PageSpeed Insights)

| Página | Modo | Rendimiento | Accesibilidad | Buenas prácticas | SEO |
| --- | --- | --- | --- | --- | --- |
| Inicio | Móvil | 99 | 100 | 100 | 92 |
| Producto | Móvil | 99 | 100 | 100 | 92 |
| Producto | Escritorio | 99 | 100 | 100 | 92 |

Producto en móvil: FCP 1,5 s, LCP 1,9 s, TBT 0 ms, CLS 0, Speed Index 2,8 s. Las cuatro categorías igualan o superan la medición base.

### Carga

45 peticiones por página y nivel de concurrencia, desde una computadora del equipo. Es una prueba corta y moderada: no busca el límite del servidor. Tiempos en milisegundos (descarga del documento, sin recursos).

| Destino | 1 a la vez: promedio / p95 | 5 a la vez: promedio / p95 | 15 a la vez: promedio / p95 |
| --- | --- | --- | --- |
| Tienda, inicio | 837 / 954 | 837 / 992 | 1523 / 2864 |
| Tienda, catálogo | 833 / 899 | 810 / 862 | 972 / 1034 |
| Tienda, producto | 772 / 831 | 780 / 857 | 833 / 878 |
| Motor, `/up` | 281 / 299 | 288 / 354 | 315 / 392 |
| Motor, `/api/v1/productos` sin token (401) | 277 / 294 | 281 / 315 | 283 / 300 |
| Heredado, WSDL | 287 / 314 | 284 / 350 | 330 / 403 |

Las 810 peticiones recibieron la respuesta esperada, sin errores del servidor. Solo el inicio se degrada con 15 a la vez.

La colección del docente pasó contra el motor desplegado: 12 peticiones, 64 aserciones, 0 fallos, promedio de 258 ms.

### Vista móvil

A 375 px de ancho, inicio, catálogo, categoría, producto, carrito, finalizar compra, mi cuenta y búsqueda muestran encabezado y pie, sin desplazamiento horizontal ni imágenes rotas.
