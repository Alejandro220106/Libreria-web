# Despliegue en Railway

Apartado 4.8 del Proyecto Integrador (#64). Ningún secreto se escribe en el repositorio: las claves van en las variables de Railway.

Antes de empezar, `main` debe tener todos los cambios.

## 1. Sistema heredado

1. *New project* → *Deploy from GitHub repo* → `Libreria-web`.
2. En el servicio, *Settings* → *Root Directory*: `/heredado`.
3. *Variables*: `RAILPACK_PHP_EXTENSIONS=soap`.
4. *Settings* → *Networking* → *Generate Domain*.
5. Comprobar: `https://<dominio-heredado>/index.php?wsdl` muestra el WSDL con `location="https://…"`.

## 2. Base de datos

En el mismo proyecto: *Create* → *Database* → *PostgreSQL*.

## 3. Motor

Otro servicio desde el mismo repositorio, con *Root Directory* `/motor`, dominio generado y estas variables:

| Variable | Valor |
| --- | --- |
| `RAILPACK_PHP_EXTENSIONS` | `soap,pdo_pgsql` |
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` |
| `APP_KEY` | salida de `php artisan key:generate --show` en la computadora |
| `APP_URL` | `https://<dominio-motor>` |
| `LOG_CHANNEL` | `stderr` |
| `DB_CONNECTION` | `pgsql` |
| `DB_HOST` | `${{Postgres.PGHOST}}` |
| `DB_PORT` | `${{Postgres.PGPORT}}` |
| `DB_DATABASE` | `${{Postgres.PGDATABASE}}` |
| `DB_USERNAME` | `${{Postgres.PGUSER}}` |
| `DB_PASSWORD` | `${{Postgres.PGPASSWORD}}` |
| `SESSION_DRIVER`, `CACHE_STORE`, `QUEUE_CONNECTION` | `database` |
| `SESSION_SECURE_COOKIE` | `true` |
| `HEREDADO_WSDL` | `https://<dominio-heredado>/index.php?wsdl` |
| `WOOCOMMERCE_URL`, `WOOCOMMERCE_KEY`, `WOOCOMMERCE_SECRET`, `WOOCOMMERCE_WEBHOOK_SECRET` | los de la tienda desplegada |
| `CONECTOR_PROVEEDOR`, `CONECTOR_TELEGRAM_TOKEN`, `CONECTOR_TELEGRAM_CHAT_ID` | los del `.env` local |
| `OLLAMA_URL` | la dirección del túnel (paso 5) |
| `AI_MODEL` | `qwen2.5:7b` |
| `API_ADMIN_EMAIL`, `API_ADMIN_PASSWORD`, `API_OPERATOR_EMAIL`, `API_OPERATOR_PASSWORD` | credenciales nuevas y fuertes |

*Settings* → *Deploy* → *Pre-deploy Command*: `php artisan migrate --force`

Una sola vez, desde la consola del servicio:

```bash
php artisan db:seed --class=UserSeeder --force
php artisan tienda:sincronizar-productos
```

`db:seed` sin `--class` carga además datos de prueba (productos con identificadores 41 a 54) que chocan con productos reales de la tienda.

Para la sincronización periódica y la limpieza de la bitácora: un tercer servicio igual al motor con *Start Command* `php artisan schedule:work`.

## 4. Tienda

WordPress con MySQL y un volumen para `wp-content`. Se migran la base de datos y `wp-content` de Local, se crean claves de API nuevas y los webhooks apuntan a `https://<dominio-motor>/api/v1/webhooks/woocommerce`.

## 5. Ollama en la computadora del equipo

El modelo corre en la computadora y el motor desplegado lo usa por un túnel:

```powershell
cloudflared tunnel --url http://127.0.0.1:11434 --http-host-header="localhost:11434"
```

La dirección `https://….trycloudflare.com` que muestra va en `OLLAMA_URL`. Cambia cada vez que se abre el túnel.

- Ollama no pide contraseña: quien conozca la dirección puede usar el modelo. No compartirla y cerrar el túnel al terminar.
- Sin el túnel abierto, las direcciones quedan `pending_review` y la reconciliación descarta los artículos que necesitan IA; el resto del motor sigue funcionando.

## 6. Recorrido de comprobación

1. Un pedido creado en la tienda aparece en `/panel`, pasa por el conector y su dirección se normaliza.
2. `POST /api/v1/reconciliaciones/ejecutar` con token de administrador actualiza existencias en la tienda.
3. Newman (colección del docente y del equipo) contra el motor desplegado.
