# OlimpicSC

Sistema web de gestión para el club deportivo **Olimpic SC**: registro de atletas, cobro de mensualidades y otros conceptos, planificaciones de entrenamiento por categoría, reportes financieros y administración de usuarios con roles.

Construido con **Laravel 12** (PHP 8.2), **Blade + Tailwind CSS 4 + Alpine.js + Turbo**, **PostgreSQL** en producción y **Cloudflare R2** (compatible S3) para archivos. Se despliega en **Railway** mediante Docker.

## Funcionalidades principales

| Módulo | Descripción |
| --- | --- |
| Atletas | Alta, edición, ficha, documentos (foto, CI, carnet de atleta, formulario), importación/exportación Excel y PDF. Categoría asignada automáticamente según la edad. |
| Cobros | Punto de venta: cobro múltiple (mensualidad, inscripción, uniforme, artículo deportivo, otro) en efectivo o QR, con nota de venta y enlace público para compartir por WhatsApp. |
| Pagos | Historial financiero con filtros, exportación PDF/Excel y anulación (registrada en bitácora). |
| Reportes | Reportes de recaudación por rango, método, concepto, mes/año y categoría. |
| Planificaciones | Los coaches suben PDFs de entrenamiento por categoría; se notifica a los usuarios. |
| Panel Coach | Vista de las categorías asignadas, sus atletas y estado de mensualidad. |
| Usuarios | Gestión de Admins y Coaches, asignación de categorías y activación/desactivación de cuentas. |
| SuperAdmin | Exportaciones globales, importación masiva, respaldo/restauración SQL, respaldo Excel y bitácora de actividades. |

## Inicio rápido (desarrollo local)

Requisitos: PHP 8.2+, Composer 2, Node.js 20+, y PostgreSQL (recomendado) o SQLite.

```bash
git clone https://github.com/jhonsalas68/OlimplicSC.git
cd OlimplicSC
cp .env.example .env          # ajustar DB_* y FILESYSTEM_DISK (ver docs/despliegue.md)
composer install
php artisan key:generate
php artisan migrate --seed    # crea roles, categorías y el SuperAdmin inicial
npm install
composer dev                  # servidor, cola, logs y Vite en paralelo
```

En entorno `local`, el seeder crea el SuperAdmin `ADM01` con contraseña `adm123`. Cámbiala tras el primer ingreso.

> Algunas consultas usan `ilike` (exclusivo de PostgreSQL). Con SQLite parte del dashboard y búsquedas pueden fallar; usa PostgreSQL para un entorno fiel a producción.

## Pruebas

```bash
composer test   # o: php artisan test
```

Las pruebas usan SQLite en memoria (ver `phpunit.xml`).

## Documentación

- [Arquitectura](docs/arquitectura.md): stack, estructura del código, flujo de peticiones y tareas programadas.
- [Roles y módulos](docs/roles-y-modulos.md): permisos por rol, rutas y reglas de negocio.
- [Base de datos](docs/base-de-datos.md): modelo de datos y diagrama entidad-relación.
- [Despliegue y configuración](docs/despliegue.md): variables de entorno, Docker, Railway, respaldos.
- [Seguridad](docs/seguridad.md): medidas implementadas.

## Licencia

MIT.
