# Roles y módulos

## Roles

Los roles se crean con `RolesSeeder` (Spatie Permission). El control de acceso se hace por rol en `routes/web.php`.

| Capacidad | Coach | Admin | SuperAdmin |
| --- | :-: | :-: | :-: |
| Ver lista y ficha de atletas | Sí | Sí | Sí |
| Crear, editar, eliminar, importar y exportar atletas | No | Sí | Sí |
| Planificaciones (en sus categorías) | Sí | Sí (todas) | Sí (todas) |
| Panel Coach | Sí | Sí | Sí |
| Dashboard administrativo | No | Sí | Sí |
| Cobros, pagos y reportes | No | Sí | Sí |
| Gestión de usuarios | No | Sí | Sí |
| Panel SuperAdmin (respaldos, restauración, bitácora) | No | No | Sí |

Desde la interfaz no se pueden crear usuarios SuperAdmin. El SuperAdmin inicial lo crea el seeder.

## Módulos y rutas

Todas las rutas protegidas están bajo `/admin` y requieren `auth`, `active` y `prevent-back-history`.

### Atletas (`AthleteController`)

| Método | Ruta | Rol |
| --- | --- | --- |
| GET | `/admin/athletes`, `/admin/athletes/{id}` | Coach, Admin, SuperAdmin |
| POST | `/admin/athletes/export/selected` | Coach, Admin, SuperAdmin |
| GET/POST/PUT/DELETE | `/admin/athletes` (create, store, edit, update, destroy) | Admin, SuperAdmin |
| GET | `/admin/athletes/export`, `/admin/athletes/export/pdf` | Admin, SuperAdmin |
| POST | `/admin/athletes/import` | Admin, SuperAdmin |
| POST | `/admin/athletes/{id}/toggle-habilitado` | Admin, SuperAdmin |

Reglas de negocio:

- **Categoría automática**: al crear un atleta, o cuando cambia su fecha de nacimiento, se asigna la categoría según su edad (`Category::resolverPorEdad`). Además, se recalcula cada noche.

  | Categoría | Edad |
  | --- | --- |
  | Pre Infantil | 12-13 |
  | Infantil | 14-15 |
  | Menores | 16-17 |
  | Juvenil | 18-19 |
  | Ascenso | 20+ |

  Si ninguna categoría coincide, se asigna la de mayor rango (Ascenso).
- **Alta**: un atleta nuevo queda habilitado y con la mensualidad del mes en curso considerada pagada (vence a fin de mes).
- **Estado de mensualidad** (`Athlete::estadoMensualidadInfo`): "Al Día" si `fecha_vencimiento_habilitacion` no ha pasado o si se inscribió este mes. En otro caso, "Debe".
- **CI**: solo letras, números y guiones.
- **Documentos**: foto, foto del formulario, CI anverso/reverso y carnet de atleta anverso/reverso. Son imágenes jpg/png/webp de hasta 5 MB.

**Importación Excel/CSV** (`AthleteImport`): las columnas se reconocen sin distinguir mayúsculas. Las principales son `ci`, `nombres`, `apellido_paterno`, `apellido_materno`, `fecha_de_nacimiento` (dd/mm/aaaa o fecha Excel), `categoria`, `genero`, `alergias`, `aseguradora`, `telefono_seguro`, `tutor_*`, `contacto_*`, `habilitado` y `tiene_seguro`. Si el CI ya existe, el atleta se actualiza. Plantilla de ejemplo: `public/plantilla_atletas_ejemplo.csv`.

### Cobros (`CobrosController`), solo Admin y SuperAdmin

| Método | Ruta | Función |
| --- | --- | --- |
| GET | `/admin/cobros` | Panel de venta |
| GET | `/admin/cobros/search` | Búsqueda de atletas |
| GET | `/admin/cobros/atleta/{id}` | Datos y estado del atleta |
| POST | `/admin/cobros/cobrar` | Registrar cobro |
| GET | `/admin/cobros/nota/{grupo}` | Nota de venta interna |

Flujo de cobro:

1. Se seleccionan el atleta, el método (`efectivo` o `qr`) y un número de WhatsApp opcional.
2. Se agregan de 1 a 50 ítems. Cada ítem tiene `concepto` (`mensualidad`, `inscripcion`, `uniforme`, `articulo_deportivo` u `otro`), monto (> 0 y hasta 100 000), mes (`Y-m`) y descripción.
3. En una transacción se crea un `Payment` por ítem, todos con el mismo `payment_group_id`. Cada pago recibe además un `external_id` (UUID).
4. Si hay mensualidades, el atleta queda habilitado y `fecha_vencimiento_habilitacion` pasa al último día del mes pagado más lejano.
5. Se registra `venta_realizada` en la bitácora y se redirige a la nota de venta. Los montos están en bolivianos (Bs.).

Notas públicas, sin login y accesibles solo por UUID:

- `GET /nota-publica/{external_id}` (30 req/min)
- `GET /nota-pdf/{external_id}` (10 req/min)

### Pagos (`PaymentController`), solo Admin y SuperAdmin

- `GET /admin/payments`: historial con filtros.
- `GET /admin/payments/export/pdf` y `/admin/payments/export/excel`.
- `DELETE /admin/payments/{id}`: anula el pago y lo registra en la bitácora.

### Reportes (`ReportController`), solo Admin y SuperAdmin

`GET /admin/reports` con filtros `rango`, `metodo`, `concepto`, `month`, `year`, `category_id`, `desde` y `hasta`. Se exporta a Excel (`/admin/reports/export`) o PDF (`/admin/reports/export-pdf`).

### Planificaciones (`TrainingController`)

- CRUD en `/admin/trainings`. Cada planificación tiene categoría, fecha y un PDF opcional (hasta 5 MB) guardado en R2.
- Un Coach solo gestiona planificaciones de sus categorías asignadas (`category_user`) y solo puede editar o eliminar las suyas. Admin y SuperAdmin gestionan todas.
- Al crear una planificación se notifica a todos los usuarios.

### Panel Coach (`CoachController`)

- `/admin/coach/dashboard`: categorías asignadas, planificaciones y atletas con su estado de pago del mes.
- `/admin/coach/atletas`: atletas de sus categorías, con filtro.
- `/admin/coach/planificaciones`: planificaciones de sus categorías.

### Usuarios (`UserController`), solo Admin y SuperAdmin

- CRUD en `/admin/users`. Se puede asignar el rol Admin o Coach, y a un Coach una o varias categorías.
- **Nombre de usuario**: iniciales de nombre, apellido paterno y apellido materno en mayúsculas. Si ya existe, se añade `01`, `02`, etc.
- **Contraseña inicial**: el número de CI del usuario. Cada usuario puede cambiarla desde `/admin/profile`.
- Un Admin no puede modificar ni eliminar a otro Admin.

### SuperAdmin (`SuperAdminController`), prefijo `/admin/superadmin`

| Ruta | Función |
| --- | --- |
| `GET /` | Panel |
| `GET /export/atletas/pdf`, `/export/pagos/pdf` | Exportación PDF |
| `GET /export/atletas/excel`, `/export/pagos/excel`, `/export/usuarios/excel` | Exportación Excel |
| `POST /import/atletas` | Importación masiva (xlsx/xls, hasta 5 MB) |
| `GET /backup/sql` | Descarga un respaldo SQL generado por la aplicación |
| `POST /backup/email` | Envía el respaldo SQL al correo del SuperAdmin |
| `GET /backup/excel` | Respaldo completo en Excel |
| `POST /restore/sql` | Restaura desde un archivo SQL (hasta 10 MB; bloquea sentencias peligrosas) |
| `GET /activity-logs` | Bitácora de actividades |

### Bitácora (`ActivityLogger`)

Registra quién hizo qué y cuándo, con IP y navegador: inicios y cierres de sesión, logins fallidos, ventas, altas y cambios de usuarios, atletas y planificaciones, anulaciones de pago y restauraciones.
