# Despliegue y configuración

## Variables de entorno

Parte de `.env.example`. Estas son las variables que el proyecto usa o que conviene revisar:

| Variable | Uso |
| --- | --- |
| `APP_KEY` | Obligatoria en producción. Si falta, el contenedor no arranca. |
| `APP_ENV`, `APP_DEBUG` | En producción, `production` y `false`. Con `APP_DEBUG=true` los errores 500 muestran la traza completa. |
| `APP_URL` | URL pública. |
| `DB_CONNECTION=pgsql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Conexión a PostgreSQL. `DATABASE_URL` o `PGHOST`/`PGPORT` también sirven para que el contenedor espere a la base de datos al arrancar. |
| `FILESYSTEM_DISK=r2` | Disco de archivos por defecto. |
| `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_BUCKET`, `AWS_ENDPOINT`, `AWS_URL`, `AWS_DEFAULT_REGION=auto` | Bucket de Cloudflare R2. `AWS_URL` es la URL pública del bucket. |
| `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS` | SMTP, necesario para enviar los respaldos. |
| `BACKUP_EMAIL_TO` | Destinatario del respaldo diario. Si no se define, se usa `MAIL_FROM_ADDRESS`. |
| `PG_DUMP_PATH` | Ruta a `pg_dump`, si no está en el PATH. |
| `INITIAL_SUPERADMIN_PASSWORD`, `INITIAL_SUPERADMIN_EMAIL`, `INITIAL_SUPERADMIN_USERNAME` | Datos del SuperAdmin inicial. |
| `TRUSTED_PROXIES` | Proxies de confianza (por defecto `*`). |

## Docker

El `Dockerfile` construye la imagen en tres etapas:

1. `composer:2`: instala las dependencias PHP de producción.
2. `node:20-alpine`: compila los assets con `npm run build`.
3. `php:8.2-fpm-alpine`: imagen final con nginx, supervisor, `postgresql-client` y las extensiones `gd`, `pdo_pgsql`, `intl`, `zip`, `bcmath`, `exif`, `opcache` y `pcntl`. Expone el puerto `8080`.

En cada arranque, `docker/entrypoint.sh`:

1. Comprueba que exista `APP_KEY`.
2. Espera hasta unos 40 s a que la base de datos acepte conexiones.
3. Cachea configuración, rutas y vistas.
4. Ejecuta `migrate --force` y `db:seed --force`. El seed se puede repetir sin duplicar datos.
5. Crea el enlace `storage:link` y ajusta permisos.
6. Arranca supervisord, que levanta php-fpm, nginx y el scheduler (`schedule:run` cada 60 s).

Límites de subida: 5 MB por archivo y 6 MB por petición (`docker/php-upload.ini` y `docker/nginx.conf`).

```bash
docker build -t olimpicsc .
docker run --env-file .env -p 8080:8080 olimpicsc
```

## Railway

`railway.json` hace que Railway construya con el `Dockerfile` y despliegue una réplica en `us-east4`. Reinicia ante fallos (hasta 10 reintentos) y tiene `sleepApplication: true`.

Mientras la app está dormida, el scheduler no corre. Por eso el respaldo de las 03:00 y el recálculo de categorías de las 00:05 solo se ejecutan si el contenedor está despierto a esa hora.

Pasos para desplegar:

1. Crear un servicio PostgreSQL y enlazar sus variables (`DB_*` o `DATABASE_URL`).
2. Configurar el resto de variables de la tabla anterior.
3. Hacer push a la rama conectada. Railway construye y despliega solo.
4. Comprobar el estado en `/up`.

`Procfile` (Heroku/Apache) es heredado. Railway no lo usa.

## Respaldos

| Tipo | Cómo |
| --- | --- |
| Automático diario | `db:backup` a las 03:00: ejecuta `pg_dump` y envía el resultado por correo a `BACKUP_EMAIL_TO`. |
| Manual SQL | Panel SuperAdmin: descargar o enviar por correo. |
| Manual Excel | Panel SuperAdmin: respaldo Excel completo. |
| Restauración | Panel SuperAdmin: restaurar SQL. El archivo se ejecuta dentro de una transacción. |

## Comandos útiles

```bash
php artisan atletas:recalcular-categorias   # reasignar categorías por edad
php artisan db:backup                        # respaldo y envío por correo
php artisan app:cleanup-inactive-photos      # quitar fotos de atletas inhabilitados hace más de 1 año
php artisan schedule:list                    # ver tareas programadas
```
