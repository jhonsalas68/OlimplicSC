# Arquitectura

## Stack

| Capa | Tecnología |
| --- | --- |
| Backend | Laravel 12, PHP 8.2 |
| Vistas | Blade, Tailwind CSS 4 (vía `@tailwindcss/vite`), Alpine.js, Hotwired Turbo |
| Build frontend | Vite 7 (`resources/css/app.css`, `resources/js/app.js`) |
| Base de datos | PostgreSQL (producción). SQLite en memoria para pruebas |
| Archivos | Cloudflare R2 (driver S3, disco `r2`) |
| Roles/permisos | `spatie/laravel-permission` |
| PDF | `barryvdh/laravel-dompdf` |
| Excel | `maatwebsite/excel` |
| Servidor | Docker: nginx + php-fpm + scheduler gestionados por supervisord |
| Hosting | Railway |

## Estructura del código

```
app/
  Console/Commands/     Comandos artisan (backup, recálculo de categorías, limpieza de fotos)
  Exports/              Exportaciones Excel (atletas, pagos, usuarios, reportes, respaldo completo)
  Imports/              Importación de atletas desde Excel/CSV
  Http/Controllers/
    Admin/              Controladores de cada módulo (atletas, cobros, pagos, reportes, etc.)
    Auth/               Login / logout por nombre de usuario
  Http/Middleware/      EnsureUserIsActive, PreventBackHistory, RedirectIfAuthenticated
  Mail/                 DatabaseBackupMail
  Models/               Athlete, Category, Payment, Training, User, ActivityLog
  Notifications/        TrainingUploaded (canal database)
  Services/             ActivityLogger (bitácora)
  Traits/               FileStorageHelper (subida/optimización de imágenes a R2)
bootstrap/app.php       Rutas, alias de middleware, proxies de confianza y manejo de excepciones
database/migrations/    Esquema
database/seeders/       Roles, categorías y SuperAdmin inicial
docker/                 nginx.conf, entrypoint.sh, supervisord.conf, php-upload.ini
resources/views/        Vistas Blade (admin/, coach/, auth/, layouts/, pdf/, emails/)
routes/web.php          Todas las rutas HTTP
routes/console.php      Tareas programadas
```

## Flujo de una petición

1. nginx aplica límite de peticiones (15 req/s por IP, ráfaga 30) y cabeceras de seguridad, y pasa a php-fpm.
2. Laravel aplica el grupo de middleware de la ruta:
   - `auth`: sesión iniciada.
   - `active`: si el usuario fue desactivado, se cierra su sesión inmediatamente.
   - `prevent-back-history`: evita ver páginas protegidas con el botón "atrás" tras cerrar sesión.
   - `role:...`: control por rol (Spatie). Si falla, se redirige al dashboard del rol con un mensaje.
3. El controlador valida la entrada, opera sobre los modelos y registra la acción en la bitácora (`ActivityLogger`).

## Autenticación

- Login por **nombre de usuario** (no email) en `LoginController`.
- Límite: 5 intentos fallidos por usuario+IP (bloqueo 60 s) y 15 peticiones/min a `POST /login`.
- Solo usuarios con `is_active = true` pueden ingresar.
- Tras el login, Coach va a `/admin/coach/dashboard`; Admin y SuperAdmin a `/admin/dashboard`.

## Almacenamiento de archivos

`App\Traits\FileStorageHelper` sube imágenes al disco `r2`. Las redimensiona, corrige la orientación EXIF y las convierte a WebP cuando GD lo permite. Se guarda la URL pública en la base de datos. Los PDF de planificaciones se suben tal cual a `trainings/`.

## Tareas programadas

Definidas en `routes/console.php` y ejecutadas por el bucle `schedule:run` de supervisord (cada 60 s):

| Comando | Horario | Función |
| --- | --- | --- |
| `atletas:recalcular-categorias` | Diario 00:05 | Reasigna la categoría de cada atleta según su edad actual. |
| `db:backup` | Diario 03:00 | Ejecuta `pg_dump` y envía el respaldo por correo a `BACKUP_EMAIL_TO`. |

Comando manual (no programado): `app:cleanup-inactive-photos`, que quita la foto de atletas inhabilitados hace más de un año.

## Notificaciones

Al crear una planificación se envía `TrainingUploaded` (canal `database`) a todos los usuarios. La campana del navbar las consulta vía AJAX (`/admin/notifications`), y se pueden marcar como leídas o descartar.
