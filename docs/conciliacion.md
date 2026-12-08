# Conciliación de datos

Compara el catálogo de la tienda con el inventario del sistema heredado y reporta las diferencias. Corresponde al issue #61 y usa el servicio SOAP del sistema heredado (#60).

> **Alcance por confirmar.** Este diseño se hizo sin el apartado de conciliación del enunciado del Proyecto Integrador. Es una versión mínima: compara y reporta. Si el enunciado pide más (corregir datos, un endpoint, mostrarlo en el panel), se agrega sobre estas mismas piezas.

## Cómo se usa

Desde `motor/`:

```powershell
php artisan inventario:conciliar
php artisan inventario:conciliar --solo-diferencias
```

Muestra una tabla con un renglón por libro y un resumen («12 coinciden, 4 con diferencias»). Si el sistema heredado no responde, termina con error y no muestra ningún reporte: un reporte con un lado vacío mostraría todos los libros como diferencias. La llamada fallida queda en la bitácora como `heredado`.

## Qué compara

| Tienda (copia en el motor) | Sistema heredado |
| --- | --- |
| `LIB-MAM-01` · «Mamita Yunai» · 8 unidades | `LIB-00005` · `MAMITA YUNAI - FALLAS` · 17 unidades en `SUC-SC` |

Los dos sistemas no comparten códigos, así que el único vínculo es el **título**. El motor compara contra su copia del catálogo (tabla `products`), que se mantiene al día con `tienda:sincronizar-productos`.

## Cómo empareja

`TitleMatcher` (`src/Reconciliation/Domain/Services/`) limpia los dos textos y luego compara palabra por palabra:

1. **Limpia:** mayúsculas, sin tildes ni puntuación, sin palabras vacías (EL, LA, DE, DEL…). Del heredado quita además el autor después de « - » y el tipo de tapa (`T/BLDA`, `T/DURA`).
2. **Compara:** cada palabra del título de la tienda debe aparecer en la descripción del heredado, completa o abreviada con **al menos tres letras**.

| Tienda | Heredado | ¿Empareja? |
| --- | --- | --- |
| Breve **historia** del tiempo | BREVE **HIST.** DEL TIEMPO | Sí: `HIST` abrevia `HISTORIA` |
| Cien **años** de soledad | CIEN **ANOS** SOLEDAD T/BLDA | Sí: sin tildes, la tapa se ignora |
| Arquitectura limpia | ARQ. LIMPIA R.MARTIN | Sí: el autor sobra, no estorba |
| Rayuela | R. CORTAZAR | No: `R` tiene menos de tres letras |

Es una regla fija a propósito: el resultado es predecible, se prueba sin internet y se puede explicar línea por línea. Su límite es que no reconoce sinónimos ni títulos traducidos; esos casos aparecen en el reporte para que una persona los revise.

## Estados

| Estado | Significa |
| --- | --- |
| coincide | Está en los dos sistemas con las mismas existencias. |
| existencias distintas | Está en los dos, pero las unidades no cuadran. |
| solo en la tienda | La tienda lo vende y el heredado no lo registra. |
| solo en el heredado | El heredado lo tiene y la tienda no. |
| ambiguo | Un artículo del heredado se parece a más de un producto. No se adivina: se muestran los posibles. |

Reglas de existencias:

- Las existencias del heredado **se suman entre bodegas** (`CENTRAL` y `SUC-SC`): el mismo libro puede estar en las dos.
- Si la tienda no controla las existencias de un producto (productos variables o agrupados), solo se compara el título.
- Las categorías no se comparan: cada sistema usa sus propios códigos (`NOV` frente a «Novela»).

## Solo reporta

La conciliación **no modifica** ni la tienda ni el heredado. Decidir cuál de los dos tiene la cifra correcta es trabajo de una persona: cambiar existencias por un emparejamiento equivocado sería peor que no cambiarlas.

## Piezas

| Pieza | Dónde | Qué hace |
| --- | --- | --- |
| `TitleMatcher` | `src/Reconciliation/Domain/Services/` | Decide si un artículo y un producto son el mismo libro. PHP puro. |
| `InventoryReconciler` | `src/Reconciliation/Domain/Services/` | Asigna un estado a cada libro. PHP puro. |
| `ReconcileInventory` | `src/Reconciliation/Application/UseCases/` | Lee los dos lados por sus puertos y llama a la regla. |
| `listForReconciliation()` | puerto `ProductRepository` (Catalog) | Devuelve SKU, nombre y existencias de cada producto. |
| `inventario:conciliar` | `app/Console/Commands/` | Muestra el reporte. |

Pruebas: `tests/Unit/TitleMatcherTest.php` (con descripciones reales de `heredado/inventario.json`), `tests/Unit/InventoryReconcilerTest.php` (los cinco estados) y `tests/Feature/ReconcileInventoryCommandTest.php` (el comando con un inventario falso, sin red).

## Mejoras posibles

- **Tabla de equivalencias:** guardar los pares `código heredado ↔ SKU` que una persona confirme, para no depender del título en los casos difíciles.
- **Endpoint** `GET /api/v1/conciliacion` y una tarjeta en el panel de observabilidad.
- **Comparar la tienda en vivo** con la copia del motor, para detectar una sincronización atrasada.
