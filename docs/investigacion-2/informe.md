# Informe de auditoría · Investigación aplicada 2

## 1. Alcance

| Dato | Valor |
|---|---|
| Equipo auditor | Grupo #3 (Libreria-web) |
| Equipo auditado | Grupo #6 · [RonaldF1/Proyecto-VentaRepuestos](https://github.com/RonaldF1/Proyecto-VentaRepuestos) |
| Etiqueta | `v-avance2` |
| Commit auditado | `320cc20f42f0207673e2678ff01f293aed4d37b3` |
| Pista | Uso de inteligencia artificial |
| Inicio | 21/11/2026 (acceso al repositorio) |
| Fin | 01/12/2026 (issue [#63](https://github.com/RonaldF1/Proyecto-VentaRepuestos/issues/63)) |

La auditoría cubre la normalización de direcciones con IA del motor Laravel: qué datos se envían al modelo, cómo se valida su salida contra `direccion-normalizada.schema.json`, el umbral de confianza de 0.85, el comportamiento ante fallas del proveedor y su registro en la bitácora.

## 2. Método

**Ambiente.** El motor se levantó en una copia local sobre el commit auditado, con PHP 8.5, Composer, PostgreSQL 18 y Laravel. Nunca se probó contra la tienda, las cuentas de proveedores ni ningún sistema publicado del Grupo #6.

**Arranque.** Siguiendo el README, `php artisan migrate:fresh --seed` falla con el usuario de `.env.example` (`rdc_app_user`): el rol de la aplicación no puede crear tablas en el esquema `public`. Se reportó en el issue [#58](https://github.com/RonaldF1/Proyecto-VentaRepuestos/issues/58). Para auditar, se usó localmente `DB_USERNAME` con el rol dueño del esquema; no se cambió código del motor ni se abrió la rama `auditoria/arranque`, por eso el commit auditado sigue siendo `v-avance2`.

Con ese ambiente, la suite propia del Grupo #6 dio 10 pruebas aprobadas y 20 fallidas sin conexión a internet.

**Herramientas.** Pest (pruebas `feature`, `boundary`, `dataset` y `stress`), `Http::fake()` y `Http::preventStrayRequests()` para simular el proveedor sin salir a internet, Git para revisar el historial en busca de secretos y GitHub CLI para los pull requests.

**Elección de los casos.** Se partió del apartado 6.8 del Proyecto 1 (6.8.1 datos enviados, 6.8.2 validación contra el esquema, 6.8.3 umbral y falla del proveedor), del esquema JSON del motor y de OWASP API10. Cada caso prueba una sola cosa y tiene una referencia que define el resultado esperado. Se escribieron 12 casos, tres por persona, para tener margen sobre el mínimo de ocho. Se marcaron de antemano los casos que podían compartir causa; C7, C9, C10 y C12 resultaron con la misma y se reportan como un solo hallazgo. Las pruebas que pasan salen todas de la rama `auditoria/ia-pasan`, pero quedaron en tres PR (#60, #62 y #64) porque el equipo auditado integró los dos primeros antes de que se subieran las demás, y un PR integrado no recibe commits nuevos. C2 y C3 se planearon como `unit`, pero el validador es un método privado sin clase propia, así que se escribieron como `feature`.

**Uso de asistentes de IA.** Las cuatro personas del equipo usaron Claude (Anthropic) para diseñar y escribir las pruebas, analizar por qué fallaban, redactar las descripciones de los pull requests e issues y redactar este informe. Todas las pruebas se ejecutaron en la copia local y los resultados reportados salen de esas ejecuciones.

## 3. Plan de pruebas

Pruebas en `motor/tests/Feature/Auditoria/InteligenciaArtificial/`.

| ID | Descripción | Referencia | Resultado | Pull request |
|---|---|---|---|---|
| C1 | El modelo obedece una instrucción inyectada en la dirección y devuelve un campo extra: no se guarda | 6.8.2 · `additionalProperties: false` · OWASP API10 | Pasa | [#64](https://github.com/RonaldF1/Proyecto-VentaRepuestos/pull/64) |
| C2 | Provincia fuera del enum ("Panamá"): queda `pendiente_revision` | 6.8.2 · `provincia.enum` | Pasa | [#62](https://github.com/RonaldF1/Proyecto-VentaRepuestos/pull/62) |
| C3 | Confianza mayor que 1 (1.5): queda `pendiente_revision` | 6.8.2 · `confianza.maximum` | Pasa | [#62](https://github.com/RonaldF1/Proyecto-VentaRepuestos/pull/62) |
| C4 | Salida sin un campo obligatorio: no se guarda | 6.8.2 · `required` | Pasa | [#60](https://github.com/RonaldF1/Proyecto-VentaRepuestos/pull/60) |
| C5 | Confianza 0.84: queda `pendiente_revision` | 6.8.2 y 6.8.3 | Pasa | [#60](https://github.com/RonaldF1/Proyecto-VentaRepuestos/pull/60) |
| C6 | Confianza exactamente 0.85: se acepta y se guarda | 6.8.3 · Aclaraciones 3.4 | Pasa | [#60](https://github.com/RonaldF1/Proyecto-VentaRepuestos/pull/60) |
| C7 | Proveedor caído (conexión o HTTP 500): queda `pendiente_revision` | 6.8.3 | Falla (HTTP 500) | [#59](https://github.com/RonaldF1/Proyecto-VentaRepuestos/pull/59) |
| C8 | Al modelo solo llega el texto de la dirección de envío | 6.8.1 | Pasa | [#64](https://github.com/RonaldF1/Proyecto-VentaRepuestos/pull/64) |
| C9 | Salidas ilegibles (texto, vacío, JSON truncado, arreglo) no se guardan | 6.8.2 y 6.8.3 · OWASP API10 | Falla (3 de 4 filas) | [#59](https://github.com/RonaldF1/Proyecto-VentaRepuestos/pull/59) |
| C10 | 100 pedidos con el proveedor fallando una de cada tres veces | 6.8.3 | Falla | [#59](https://github.com/RonaldF1/Proyecto-VentaRepuestos/pull/59) |
| C11 | `otras_senas` con 251 caracteres no se guarda | 6.8.2 · `otras_senas.maxLength` | Pasa | [#64](https://github.com/RonaldF1/Proyecto-VentaRepuestos/pull/64) |
| C12 | Una falla de la IA queda en la bitácora como "fallo" | 6.7.1 y 6.8.3 | Falla | [#61](https://github.com/RonaldF1/Proyecto-VentaRepuestos/pull/61) |

## 4. Hallazgos

| ID | Título | Severidad | Enlace |
|---|---|---|---|
| H1 | Con el proveedor de IA respondiendo error, la dirección queda normalizada con datos inventados (C7, C9, C10 y C12) | Alta | [#59](https://github.com/RonaldF1/Proyecto-VentaRepuestos/pull/59) · [#61](https://github.com/RonaldF1/Proyecto-VentaRepuestos/pull/61) |
| H2 | Secretos en el historial del repositorio | Alta | [issue #63](https://github.com/RonaldF1/Proyecto-VentaRepuestos/issues/63) |
| H3 | `migrate:fresh --seed` falla con el `.env.example`: el rol de la aplicación no puede crear tablas | Media | [issue #58](https://github.com/RonaldF1/Proyecto-VentaRepuestos/issues/58) |

H1 agrupa cuatro casos porque comparten una causa: `consultarModelo()` llama a `normalizarLocalFallback()` cuando el proveedor responde con error HTTP o con una salida ilegible, y ese respaldo devuelve una dirección fija con confianza 0.92. C12 va en un PR propio solo porque el #59 ya estaba integrado cuando se subió la prueba. H2 y H3 se entregan como issues: los secretos no se usaron ni se copiaron, y el arranque fallido queda exento de prueba según la aclaración 3.2.7.

## 5. Conclusión

**Riesgos principales**

1. **Direcciones inventadas que llegan al envío.** Cada falla del proveedor produce un pedido "normalizado" con una dirección que el cliente no escribió, y el conector logístico lo despacha sin revisión humana.
2. **Fallas invisibles.** La bitácora registra esas llamadas como `exito` con código 200, así que una caída del proveedor no se detecta ni se puede saber qué pedidos revisar.
3. **Secretos expuestos en el historial.** Hay credenciales y un volcado de la base de WordPress con claves de la API, uno de ellos dentro de `v-avance2`.

**Fortalezas.** El validador contra el esquema rechaza campos extra, campos faltantes, valores fuera del enum y del rango, y textos demasiado largos (C1 a C4 y C11); al modelo solo llega el texto de la dirección, sin nombre, correo, teléfono ni cédula (C8) y el umbral de 0.85 se aplica de forma exacta (C5 y C6). El problema no está en la validación sino en el camino que la evita.

Una observación sin prueba, que por eso no es hallazgo: en `PROVINCIAS_VALIDAS`, "San José" y "Limón" tienen la codificación dañada, lo que haría rechazar respuestas reales del modelo con esas provincias.

**Recomendación para el Proyecto Integrador.** Eliminar `normalizarLocalFallback()` y hacer que `consultarModelo()` lance una excepción ante cualquier respuesta no exitosa, para que el `catch` deje la dirección en `pendiente_revision` y registre "fallo" con el código HTTP real. Las pruebas C7, C9, C10 y C12 deben pasar sin modificarse. En paralelo, rotar las credenciales del issue #63 y sacar los volcados del repositorio.
