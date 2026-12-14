# Base de datos

Motor de producción: **PostgreSQL**. El esquema completo está en `database/migrations/`. Hay un diagrama PlantUML adicional en `database_diagram.puml`, con nombres traducidos al español y parcialmente desactualizado.

## Diagrama entidad-relación

```mermaid
erDiagram
    users ||--o{ trainings : "sube (coach_id)"
    users ||--o{ payments : "cobra (cobrado_por)"
    users ||--o{ activity_logs : "genera"
    users }o--o{ categories : "category_user (coach)"
    categories ||--o{ athletes : "agrupa"
    categories ||--o{ trainings : "tiene"
    athletes ||--o{ payments : "paga"

    users {
        bigint id PK
        string name
        string username UK
        string email UK
        string ci
        boolean is_active
    }
    categories {
        bigint id PK
        string nombre
        int edad_min
        int edad_max
    }
    athletes {
        bigint id PK
        bigint category_id FK
        string ci UK
        string nombre
        date fecha_nacimiento
        boolean habilitado_booleano
        date fecha_vencimiento_habilitacion
    }
    payments {
        bigint id PK
        bigint athlete_id FK
        decimal monto
        string mes_correspondiente
        string concepto
        string metodo_pago
        bigint cobrado_por FK
        uuid external_id UK
        uuid payment_group_id
    }
    trainings {
        bigint id PK
        bigint coach_id FK
        bigint category_id FK
        string file_path_pdf
        date fecha
    }
    activity_logs {
        bigint id PK
        bigint user_id FK
        string action
        json properties
        timestamp created_at
    }
```

## Tablas de negocio

### `users`

`name`, `apellido_paterno`, `apellido_materno`, `last_name` (heredado), `username` (único, usado para el login), `email` (único), `password`, `ci`, `is_active`, `category_id` (heredado; las categorías del coach van en `category_user`), `avatar`, `telefono` y `foto_carnet`.

### `athletes`

| Grupo | Columnas |
| --- | --- |
| Identidad | `ci` (único), `nombre`, `apellido_paterno`, `apellido_materno`, `fecha_nacimiento`, `genero`, `telefono` |
| Categoría | `category_id` → `categories` (se pone en null si se elimina la categoría) |
| Habilitación | `habilitado_booleano`, `fecha_habilitacion`, `fecha_pago_habilitacion`, `fecha_vencimiento_habilitacion` |
| Documentos (URL en R2) | `foto`, `foto_formulario`, `ci_anverso`, `ci_reverso`, `tiene_carnet_atleta`, `nro_carnet_atleta`, `carnet_atleta_anverso`, `carnet_atleta_reverso` |
| Salud | `alergias`, `tiene_seguro`, `seguro_compania`, `seguro_contacto` (`seguro_medico` es heredada) |
| Tutor (menores) | `nombre_padre`, `apellido_paterno_padre`, `apellido_materno_padre`, `telefono_padre`, `relacion_contacto` |
| Contacto (mayores) | `contacto_nombre`, `contacto_telefono`, `contacto_relacion` |

### `payments`

| Columna | Descripción |
| --- | --- |
| `athlete_id` | Atleta. Sus pagos se eliminan en cascada si se elimina el atleta |
| `monto` | `decimal(10,2)`, en Bs. |
| `mes_correspondiente` | Mes cubierto, formato `Y-m` |
| `estado_pago` | `pagado` o `pendiente` (por defecto `pendiente`; los cobros se crean como `pagado`) |
| `concepto` | `mensualidad`, `inscripcion`, `uniforme`, `articulo_deportivo` u `otro` |
| `descripcion` | Texto libre |
| `metodo_pago` | `efectivo` o `qr` |
| `cobrado_por` | Usuario que cobró (se pone en null si se elimina el usuario) |
| `whatsapp_number` | Número al que se compartió la nota |
| `external_id` | UUID público de la nota de venta |
| `payment_group_id` | UUID que agrupa los ítems de un mismo cobro |

### Otras tablas

- **`categories`**: `nombre`, `edad_min` y `edad_max`. Los valores iniciales están en `CategorySeeder`.
- **`trainings`**: `coach_id` → `users` y `category_id` → `categories` (ambas en cascada), `file_path_pdf` (URL en R2) y `fecha`.
- **`category_user`**: tabla pivote que asigna categorías a los coaches.
- **`activity_logs`**: bitácora. Solo tiene `created_at` y está indexada por `action` y `created_at`.

### Tablas de soporte

- Laravel: `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs` y `notifications`.
- Spatie: `roles`, `permissions`, `model_has_roles`, `model_has_permissions` y `role_has_permissions`.

## Datos iniciales (`php artisan db:seed`)

- Roles `SuperAdmin`, `Admin` y `Coach`.
- Las cinco categorías por edad.
- Un SuperAdmin inicial, solo si no existe ninguno. Usa `INITIAL_SUPERADMIN_PASSWORD`; el email y el usuario son opcionales (`INITIAL_SUPERADMIN_EMAIL`, por defecto `admin@olimpicsc.com`, e `INITIAL_SUPERADMIN_USERNAME`, por defecto `ADM01`). En los entornos `local` y `testing`, si no se define la contraseña, se usa `adm123`.
- En `local` y `testing` también se crea el usuario `testuser`, inactivo y sin rol.
