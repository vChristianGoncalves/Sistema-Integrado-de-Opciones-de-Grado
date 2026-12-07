# Transferencia de contexto — SIA-OG (actualizado 2026-12-05)

Documento para retomar el proyecto en una conversación nueva. Complementa a `BITACORA.md`, que tiene el historial
completo y las decisiones; aquí va **el estado exacto en que quedó el trabajo y lo que sigue**.

> Para la conversación nueva: responde en español, lee `CLAUDE.md` y `BITACORA.md`, mantén la bitácora al día y
> nunca escribas contraseñas, tokens ni llaves en archivos versionados (el repositorio es público).

---

## 1. Resumen en una línea

SIA-OG (preinscripción a opciones de grado, Corporación Universitaria Iberoamericana) ya funciona de punta a punta en
local: frontend Vue 3 y backend Laravel 13 con PostgreSQL. **Ahora se está publicando para una demostración de unos
2 meses (no es producción)**:
- El frontend lo publica un compañero en **Vercel**.
- El backend lo publica DaniusFts1 en **Render + Neon** (gratis).

## 2. Dónde quedó el trabajo

> **Actualización 2026-12-07: la demostración está publicada y probada de punta a punta.**
> Frontend: `https://sistema-integrado-de-opciones-de-gr.vercel.app` · API: `https://sia-og-api.onrender.com/api`
> (Render desde `Main`, base en Neon). PR #2 y #3 fusionados. Ver la bitácora (2026-12-05 y 2026-12-07).
> El `.env.local` de este PC apunta al backend local (`http://localhost:8000/api`). Neon se reinició para la presentación.

- Rama **`feature/demo`**. `Main` está en `e4845ce` (PR #1); `feature/demo` todavía **no está fusionada**.
- **Azure se descartó** (2026-12-05): la suscripción Azure for Students no dejó continuar. `deploy/AZURE.md` y sus
  scripts quedan solo como alternativa.
- **Ya está preparado el despliegue en Render + Neon:**
  - `backend/Dockerfile` (PHP 8.5 + Apache).
  - `backend/docker/` (`apache.conf`, `mpm_prefork.conf`, `php.ini`, `start.sh`).
  - `backend/.dockerignore`.
  - El comando `app:seed-demo` en `backend/routes/console.php`.
  - La guía **`deploy/RENDER.md`**.
  - `VITE_API_TIMEOUT_MS` en `src/api/clienteHttp.js`.
- **No se pudo compilar la imagen Docker en este PC** porque no tiene Docker. La primera compilación real será en
  Render: si falla, revisar sus **Logs** de compilación. En local sí se probó la configuración equivalente: cola `sync`,
  correo a `stderr`, `optimize` y `app:seed-demo`.
- La `APP_KEY` para Render ya está generada y guardada en `credenciales.local` como `RENDER_APP_KEY`.
- **Backend publicado y comprobado (2026-12-05): `https://sia-og-api.onrender.com`** (Render Free, Ohio), con la base
  en Neon (proyecto `sia-og`, Ohio). CORS y `FRONTEND_URL` están en `http://localhost:5173` hasta tener la URL de Vercel.

## 3. Próximos pasos, en orden

1. ✅ **Neon:** crear el proyecto `sia-og` (PostgreSQL 17, AWS US East) y copiar la cadena de conexión **directa, sin
   pooling**. La cadena lleva la contraseña: no va al repositorio.
2. ✅ **Render:**
   - Crear un Web Service desde *Public Git Repository* con estos datos: Docker, Root Directory `backend`, región
     Virginia, plan Free, Health Check `/up`, rama `feature/demo` (o `Main` si ya se fusionó).
   - Pegar las variables del bloque de `deploy/RENDER.md` y completar `APP_KEY`, `DB_URL`, `CORS_ALLOWED_ORIGINS` y
     `FRONTEND_URL`.
3. ✅ Comprobar que `https://<servicio>.onrender.com/api/convocatoria` devuelve el JSON.
4. **Abrir y fusionar el PR `feature/demo` → `Main`** desde la web de GitHub (`gh` no está instalado). Vercel publica
   desde `Main`. Después, en Render, cambiar la rama a `Main` y hacer *Manual Deploy*.
5. **Intercambiar direcciones con el compañero:**
   - En Vercel: `VITE_USE_MOCK_DATA=false`, `VITE_API_BASE_URL=https://<servicio>.onrender.com/api`,
     `VITE_API_WITH_CREDENTIALS=false` y `VITE_API_TIMEOUT_MS=90000`, y luego **Redeploy**.
   - En Render: la URL de Vercel en `CORS_ALLOWED_ORIGINS` y en `FRONTEND_URL`.
6. **Probar de punta a punta** en la URL pública: radicar con un PDF, validar, aprobar y descargar. Los correos se ven
   en Render → Logs (buscar `Subject:`).
7. Actualizar `BITACORA.md` con las direcciones (sin secretos), hacer commit y subirlo.

## 4. Cómo funciona el backend en Render (resumen de `deploy/RENDER.md`)

- **Arranque (`docker/start.sh`):** primero `php artisan optimize`, luego `migrate --force` (con 5 reintentos, porque
  Neon tarda en despertar), luego `app:seed-demo` (carga los datos solo si la base está vacía) y al final Apache en el
  puerto `PORT`.
- **Sin consola ni trabajador en el plan gratuito.** Por eso los correos salen en el momento (`QUEUE_CONNECTION=sync`)
  y, en modo log, se escriben a `stderr` (`LOG_LEVEL=debug`).
- **`SESSION_DRIVER=array` y `CACHE_STORE=file`,** para que el chequeo de salud no despierte la base de Neon.
- **Se duerme a los 15 minutos sin uso y tarda ~1 minuto en despertar.** Antes de presentar, abrir `/up`.
- **El disco se borra al dormirse o al desplegar,** así que los PDF subidos se pierden. La descarga responde 404 con
  un mensaje claro.
- **Volver a los datos de prueba:** desde este PC, en `backend/`, poner `$env:DB_URL="<cadena de Neon>"` y luego
  `php artisan migrate:fresh --seed --force`. Esto borra todo lo radicado.

## 5. Lo que ya está hecho (detalle en `BITACORA.md`)

- **Backend completo:** login con Sanctum y roles; catálogos; perfil; radicar en multipart con todas las reglas
  (fecha límite, una sola opción activa, requisitos, campos y soportes, cupos con bloqueo, radicado por secuencia);
  validación de avales y docente; cambio de estado con transiciones; descarga de soportes; `GET /api/convocatoria`
  como única fuente de periodos y fecha límite; correos al estudiante por la cola.
  **57 pruebas / 590 comprobaciones en verde.**
- **Frontend:** página "Mis solicitudes" del estudiante; la inscripción muestra la solicitud vigente o la convocatoria
  cerrada; la campana de coordinación lleva a las solicitudes pendientes; docentes con nombres verosímiles.
- **Datos provisionales de la convocatoria:** periodos `2027-10 · 2027-14-24 · P1` y fecha límite `2027-02-13`, en el
  `.env` del backend y en `src/utilidades/institucion.js` para el modo simulado.
- **Cuentas de demostración** (ya publicadas en la bitácora; solo sirven para la demo):
  - Estudiante: `vruizc12@estudiante.ibero.edu.co` / `Estudiante2026*`
  - Coordinación: `coord.investigaciones@academico.ibero.edu.co` / `Coordinacion2026*`

## 6. Trabajar en local (Windows, este PC)

En PowerShell, si `php` no se reconoce: `$env:Path = "C:\Users\HP\.config\herd\bin;" + $env:Path`.

```powershell
cd C:\Users\HP\Sistema-Integrado-de-Opciones-de-Grado\backend
php artisan serve        # API: http://localhost:8000/api
php artisan queue:work   # otra terminal: correos → storage/logs/correos.log
php artisan test         # pruebas (base sia_og_test)
cd ..; npm run dev       # frontend desde la RAÍZ: http://localhost:5173 (strictPort)
```

- `.env.local` en la raíz hace que el frontend use el backend real. Si se borra, vuelve al modo simulado.
- Después de `php artisan migrate:fresh --seed` o de cambiar el `.env`, hay que volver a arrancar `queue:work`.
- La contraseña de PostgreSQL local está en `credenciales.local`, que está ignorado por git.

## 7. Trampas conocidas

- En PowerShell 5.1, `git commit -m` con comillas internas se rompe: usar `git commit -F archivo`, con el archivo
  escrito **sin BOM** (`[IO.File]::WriteAllText`). El commit `a50f24e` quedó con BOM en el mensaje; es solo cosmético
  y no se reescribió.
- Termina los mensajes de commit con `Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>`.
- La primera radicación tras dormirse Render puede tardar: la API usa `VITE_API_TIMEOUT_MS` (90000 en Vercel).
- Si hay un Vite viejo en el puerto 5173, el nuevo falla a propósito (`strictPort`): cerrar el viejo.
- No usar un patrón CORS para todo `*.vercel.app`. Usar el dominio exacto o `CORS_ALLOWED_ORIGIN_PATTERNS` acotado.
- No crear una segunda cuenta de GitHub para el Student Pack (va contra los términos).

## 8. Pendientes después de publicar

- Confirmar los periodos y la fecha límite reales de la convocatoria (en el `.env` del servidor y en `institucion.js`).
- (Opcional) Correo real por SMTP; avisar al docente asesor (falta su correo en `advisors`).
- Para uso real: cuentas reales y recuperación de contraseña, importar perfiles académicos, preguntar a TI dónde se
  aloja en producción, cumplir la Ley 1581 (datos personales), indicadores en SQL y paginación de la bandeja.
- `npm audit` (2 vulnerabilidades) y cambiar `lucide-vue-next` por `@lucide/vue`.

## 9. Mapa rápido de archivos

| Qué | Dónde |
|---|---|
| Historial y decisiones | `BITACORA.md` |
| Instrucciones para Claude | `CLAUDE.md` |
| Guías de despliegue | `deploy/RENDER.md` (en uso), `deploy/VERCEL.md`, `deploy/AZURE.md` (alternativa) |
| Imagen Docker del backend | `backend/Dockerfile`, `backend/docker/` |
| Scripts de servidor propio (alternativa Azure) | `deploy/instalar.sh`, `deploy/actualizar.sh`, `deploy/cambiar-frontend.sh` |
| Configuración de Vercel | `vercel.json` |
| Rutas de la API | `backend/routes/api.php` |
| Lógica de radicar / coordinación / convocatoria | `backend/app/Services/` |
| Correos | `backend/app/Mail/`, `backend/resources/views/mail/inscripcion/` |
| Pruebas | `backend/tests/Feature/` |
| Servicios del frontend (mock o API) | `src/servicios/` |
| Datos simulados (contrato de la API) | `src/simulados/*.json` (copia en `backend/database/seeders/data/`) |
