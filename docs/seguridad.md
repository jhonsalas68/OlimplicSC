# Seguridad

Resumen de las medidas implementadas en el código. Las pruebas de regresión están en `tests/Feature/SecurityFixesTest.php`.

## Autenticación y sesiones

- Login por nombre de usuario. El mensaje de error es genérico y no revela si el usuario existe.
- Bloqueo tras 5 intentos fallidos por usuario e IP, y límite de 15 peticiones por minuto en `POST /login`.
- La sesión se regenera al iniciar y al cerrar sesión.
- `EnsureUserIsActive`: un usuario desactivado pierde la sesión en su siguiente petición.
- `PreventBackHistory`: las páginas autenticadas se sirven sin caché.
- Los intentos fallidos de login quedan registrados en la bitácora.

## Autorización

- Las rutas se agrupan por rol (Spatie). Un Coach no accede a pagos, al dashboard administrativo ni a planificaciones de otros coaches.
- Un Admin no puede modificar ni eliminar a otros Admins, y desde la interfaz no se pueden crear SuperAdmins.
- Las notas de venta públicas solo se abren con su UUID (`external_id`), nunca con el ID secuencial, y tienen límite de peticiones.

## Validación de entrada

- Todos los formularios se validan, incluido cada ítem del cobro dentro de `items_json`.
- El CI solo admite `[A-Za-z0-9-]`, lo que evita path traversal en los nombres de archivo.
- Las exportaciones a Excel sanitizan las celdas contra inyección de fórmulas (`SanitizesSpreadsheetCells`).
- Las subidas se limitan por tipo MIME y tamaño, y las imágenes se reprocesan a WebP.
- La restauración SQL rechaza `COPY ... PROGRAM`, `CREATE/ALTER ROLE`, `DROP DATABASE`, `CREATE EXTENSION`, `pg_read_file` y otras sentencias peligrosas.
- `db:backup` ejecuta `pg_dump` sin pasar por una shell, y la contraseña solo se entrega al proceso hijo.

## Infraestructura

- nginx limita a 15 peticiones/s por IP y a 6 MB por petición, bloquea archivos ocultos como `/.env` y añade cabeceras de seguridad.
- `.dockerignore` deja fuera de la imagen `.env` y otros archivos sensibles.
- Con `APP_DEBUG=true` se muestra la traza de los errores, así que en producción debe ser `false`.

## Puntos de mejora detectados

- La contraseña inicial de cada usuario es su CI. Conviene obligar a cambiarla en el primer ingreso.
- Las notificaciones de nuevas planificaciones llegan a todos los usuarios. Podrían limitarse a los de esa categoría.
- `CobranzaController` no tiene rutas, porque lo reemplazó `CobrosController`. En la raíz quedan scripts de prueba (`test_*.php`, `scratch_fix_categories.php`). Ambos son candidatos a eliminarse.
