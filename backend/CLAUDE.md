# Backend SIA-OG (Laravel)

Responde en español. El contexto completo del proyecto está en la bitácora de la raíz:

@../BITACORA.md

## Convenciones del backend
- Laravel 13, PHP 8.3+ (local: 8.5 vía Laravel Herd), PostgreSQL 17 (base `sia_og`).
- En Windows, los binarios de Herd están en `C:\Users\HP\.config\herd\bin`; si `php` no se reconoce, anteponer esa carpeta al PATH.
- Las respuestas JSON usan **los mismos nombres de campo que `../src/simulados/*.json`** (camelCase). Columnas en snake_case; la traducción se hace en `app/Http/Resources`.
- Los catálogos usan los ids del frontend como clave primaria de texto (`MOD-PP`, `REQ-AVANCE-60`, `EST-001`, `DOC-01`, `SOL-2026-0158`).
- Roles: columna `users.role` (`student` | `admin`) + middleware `role:`. Sin paquetes de permisos.
- Autenticación: Sanctum con token Bearer.
- Secretos solo en `.env` (ignorado por git). Nunca en archivos versionados.
- Después de cada cambio, actualizar `../BITACORA.md`.

## Comandos
```bash
php artisan migrate:fresh --seed   # reconstruye la base con los datos de prueba
php artisan serve                  # http://localhost:8000
php artisan test                   # pruebas
```
