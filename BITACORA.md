# Bitácora del proyecto SIA-OG

Registro de decisiones, configuración y cambios, para no perder el contexto entre sesiones.
Las entradas más recientes van al final de cada sección. Fechas en formato AAAA-MM-DD.

---

## 1. Qué es el proyecto

**SIA-OG — Sistema Integrado de Opciones de Grado** de la Corporación Universitaria Iberoamericana
(Dirección de Investigación y Transferencia · Coordinación de Investigación y Creación).

- Repositorio: https://github.com/vChristianGoncalves/Sistema-Integrado-de-Opciones-de-Grado (rama principal `Main`;
  se trabaja en ramas `feature/*` y se fusiona con pull request desde la web de GitHub)
- Carpeta local: `C:\Users\HP\Sistema-Integrado-de-Opciones-de-Grado`
- Es un proyecto universitario: **no se quiere gastar dinero** en infraestructura.

### Dos roles
- **Estudiante** (`student`): preinscripción a una opción de grado en 4 pasos.
- **Coordinación** (`admin`): panel de indicadores y bandeja de solicitudes (avales, docente asesor, cambio de estado, exportar CSV).

### Cuentas de demostración (modo simulado)
| Rol | Correo | Contraseña |
|---|---|---|
| Estudiante | `vruizc12@estudiante.ibero.edu.co` | `Estudiante2026*` |
| Coordinación | `coord.investigaciones@academico.ibero.edu.co` | `Coordinacion2026*` |

---

## 2. Frontend (ya existe)

**Stack:** Vue 3 (`<script setup>`), Vite 5, Tailwind 3, Pinia, Vue Router 4, Axios, lucide-vue-next.

**Flujo de datos:** Vista → Estado (Pinia) → Servicio → `USE_MOCK_DATA` ? `src/simulados` (memoria) : API vía Axios.
Cambiar a backend real = poner `VITE_USE_MOCK_DATA=false` en `.env`; las vistas no se tocan.

### Archivos clave
| Qué | Dónde |
|---|---|
| Rutas y protección por rol | `src/rutas/index.js` |
| Sesión (token en localStorage) | `src/estado/estadoAutenticacion.js`, `src/api/almacenamientoSesion.js` |
| Cliente HTTP (Bearer, 401 → login, errores 422 estilo Laravel) | `src/api/clienteHttp.js` |
| Asistente de 4 pasos y validaciones; solicitudes del estudiante (`myRequests`, `activeRequest`) | `src/estado/estadoInscripcion.js` |
| "Mis solicitudes" del estudiante | `src/vistas/estudiante/VistaMisSolicitudes.vue`, `src/componentes/estudiante/TarjetaSolicitud.vue` |
| Motor de reglas de requisitos (`>=`, `<=`, `==`, `in`) | `src/utilidades/requisitos.js` |
| Estados y etiquetas | `src/utilidades/estados.js` |
| Convocatoria vigente (periodos, fecha límite, abierta/cerrada) | `src/estado/estadoConvocatoria.js` ← `src/servicios/servicioConvocatoria.js` ← `GET /convocatoria` |
| Datos institucionales (contacto, enlaces) y convocatoria del modo simulado | `src/utilidades/institucion.js` |
| Servicios (único punto que cambia al integrar backend) | `src/servicios/*.js` |
| Datos simulados (forma que debe imitar el backend) | `src/simulados/*.json`, `src/simulados/baseDatos.js` |

### Asistente del estudiante
1. **Modalidad** — filtradas por nivel y facultad (6 modalidades).
2. **Requisitos** — se evalúan contra el perfil; un obligatorio que no cumple bloquea. Avales = "por validar".
3. **Datos** — campos y documentos dinámicos según la modalidad.
4. **Confirmación** — aceptar reglamento (Res. 617/2024) y tratamiento de datos → radicado `OG-2026-XXXX`. Una sola opción de grado activa (art. 25).

Si el estudiante ya tiene una solicitud vigente (`pendiente`, `en_revision`, `aprobada` = `ACTIVE_STATUSES`), en lugar
del asistente ve su estado. Si la última fue devuelta o rechazada, ve el comentario de la coordinación encima del asistente.

### Mis solicitudes (`/estudiante/mis-solicitudes`)
Estado con explicación para el estudiante (`STUDENT_STATUS_GUIDE` en `src/utilidades/estados.js`), etapas
Preinscrita → En validación → Aprobada, avales, docente asesor, datos, requisitos, soportes (sin descarga) e historial.
Se refresca al entrar a la página y con el botón "Actualizar". El menú del estudiante ahora también se ve en móvil.

### Estados de una solicitud
`pendiente` (Preinscrita) → `en_revision` (En validación) → `aprobada` | `rechazada` | `devuelta`.

### Observaciones del frontend
- El archivo `.env` está subido al repositorio (hoy solo tiene valores de desarrollo, nada secreto). No subir secretos ahí.
- `npm audit`: 2 vulnerabilidades (1 moderada, 1 alta) sin resolver; no se usó `--force`.
- `lucide-vue-next` está obsoleto (reemplazo: `@lucide/vue`); funciona por ahora.
- El panel y la exportación CSV se calculan en el navegador con la lista completa.

---

## 3. Backend (carpeta `backend/`) — fases 1 y 2 terminadas

### Estado actual (2026-12-03)
El backend cubre **todo el contrato del frontend**. En este PC el frontend ya usa el backend real (`.env.local`).

**Fase 2 — escritura (hecha):**
- `POST /estudiantes/me/inscripciones` (multipart). Servicio `app/Services/InscriptionSubmission.php`. Reglas en orden:
  fecha límite (`INSCRIPTION_DEADLINE`, vacío = sin límite) → modalidad disponible por nivel/facultad (422) →
  una sola solicitud activa (409) → requisitos obligatorios automáticos (422, `RequirementEvaluator`) →
  validación de campos y soportes según la definición de la modalidad (`StoreInscriptionRequest`) →
  cupos con bloqueo de fila (409) → radicado por secuencia → copia del perfil, campos, soportes, requisitos, historial.
  Registra `terms_accepted_at`, `data_policy_accepted_at`, `submitted_ip`. Límite: 5 envíos/min por usuario.
  Soportes en `storage/app/private/solicitudes/{radicado}/` con nombre generado por el servidor; si falla, se borran.
- `PATCH /coordinacion/solicitudes/{id}/validacion` (servicio `CoordinationWorkflow`): avales, docente (por nombre o id),
  asignatura (lista de `config/convocatoria.php`), NRC (solo dígitos). Sincroniza `REQ-AVAL-*`. Historial con el detalle
  de lo cambiado. 409 si está rechazada; si está aprobada debe seguir con avales aprobados y docente.
- `PATCH /coordinacion/solicitudes/{id}/estado`: transiciones de `RequestStatus`; aprobar exige ambos avales + docente;
  devolver/rechazar exige comentario ≥ 10 caracteres; al aprobar, documentos → validado y requisitos pendientes → cumple.
  Cupos: una solicitud ocupa cupo mientras está activa; al pasar a devuelta/rechazada lo libera.
- `GET /coordinacion/solicitudes/{id}/documentos/{docId}`: descarga (el documento debe ser de esa solicitud).
  Las solicitudes de prueba no tienen archivo → 404 con mensaje claro.
- Mensajes de validación en español: `backend/lang/es.json` y `backend/lang/es/validation.php`.
- **Correos al estudiante** (`app/Mail/InscriptionReceived`, `InscriptionStatusChanged`; vistas en
  `resources/views/mail/inscripcion/`): confirmación al radicar y aviso en cada cambio de estado (en validación,
  aprobada con docente, requiere ajustes y no cumple, con el comentario de coordinación). Van por la cola
  (`ShouldQueue` + `afterCommit`) y se encolan después de confirmar la transacción, con try/catch: si el correo falla,
  la radicación o el cambio de estado no se deshacen (queda en el log). Guardar la validación no envía correo.
  Remitente `MAIL_FROM_*`, respuestas a `CONVOCATORIA_CONTACT_EMAIL`, botón a `FRONTEND_URL/estudiante/mis-solicitudes`.
  Los docentes no tienen correo en la BD: todavía no se les avisa.
- **57 pruebas / 590 comprobaciones en verde** + prueba de punta a punta contra el servidor real (13 comprobaciones)
  + flujo completo probado a mano en el navegador (2026-12-03).
- Sin ruta `login` (es solo API): `bootstrap/app.php` usa `redirectGuestsTo(null)` en `api/*` para que una petición
  sin token y sin `Accept: application/json` reciba 401 y no 500.

**Cambios en el frontend (fase 2):**
- `src/estado/estadoInscripcion.js` y `src/servicios/servicioEstudiante.js`: envían `accept_terms` y `accept_data_policy`.
- `src/servicios/servicioCoordinacion.js`: `canDownload()` y `downloadDocument()`.
- `src/componentes/coordinacion/PanelDetalleSolicitud.vue`: el botón de descarga ya funciona (desactivado en modo simulado
  y para documentos de prueba sin archivo).

**Fase 1 — estructura, login y lectura (hecha):**
- Laravel **13.45** en `backend/`, conectado a PostgreSQL (`sia_og`; pruebas en `sia_og_test`).
- Migraciones, modelos, enums, seeders (cargan `backend/database/seeders/data/*.json`, copia de `src/simulados`).
- Sanctum (token Bearer, expira en 480 min), middleware `role:`, límite de 5 intentos de login/min.
- CORS limitado a `CORS_ALLOWED_ORIGINS` (.env). Zona horaria `America/Bogota`. Errores 401/403/404 en español.
- Endpoints funcionando: `POST /auth/login`, `POST /auth/logout`, `GET /auth/me`, `GET /modalidades`, `GET /requisitos`,
  `GET /estudiantes/me/perfil`, `GET /estudiantes/me/inscripciones`, `GET /coordinacion/solicitudes` (+ filtros y búsqueda),
  `GET /coordinacion/solicitudes/{id}`, `GET /coordinacion/docentes`.
- 19 pruebas (403 comprobaciones) en verde: incluyen que las respuestas sean **idénticas a los JSON simulados**.


### Estructura del backend
| Qué | Dónde |
|---|---|
| Rutas | `backend/routes/api.php` |
| Controladores | `backend/app/Http/Controllers/Api/` (`AuthController`, `CatalogController`, `Student/ProfileController`, `Coordination/InscriptionRequestController`, `Coordination/AdvisorController`) |
| Traducción a camelCase (contrato del frontend) | `backend/app/Http/Resources/` |
| Estados y transiciones permitidas | `backend/app/Enums/RequestStatus.php` (también `EndorsementStatus`, `UserRole`) |
| Modelos | `backend/app/Models/` |
| Middleware de roles | `backend/app/Http/Middleware/EnsureUserHasRole.php` (alias `role` en `bootstrap/app.php`) |
| Límites de login y de radicación; arreglo de TEMP en Windows | `backend/app/Providers/AppServiceProvider.php` |
| Lógica de radicar | `backend/app/Services/InscriptionSubmission.php` + `app/Http/Requests/StoreInscriptionRequest.php` |
| Lógica de coordinación | `backend/app/Services/CoordinationWorkflow.php` |
| Motor de requisitos (copia del de JS) | `backend/app/Services/RequirementEvaluator.php` |
| Datos de la convocatoria (periodos, fecha límite, asignaturas, prefijos) | `backend/config/convocatoria.php` + `.env`; lógica en `app/Services/Convocatoria.php` |
| Traducciones | `backend/lang/` |
| Tablas | `backend/database/migrations/2026_12_04_100*` |
| Datos de prueba | `backend/database/seeders/` |
| Pruebas | `backend/tests/Feature/` (`AuthTest`, `ApiContractTest`, `InscriptionSubmissionTest`, `CoordinationWorkflowTest`) |

### Decisiones de diseño tomadas al implementar
- Tabla de solicitudes: **`inscription_requests`** (modelo `InscriptionRequest`; "Request" choca con una clase de Laravel).
  Hijas: `inscription_request_fields`, `_documents`, `_requirements`, `_history`.
- Claves primarias de texto = ids del frontend (`MOD-PP`, `REQ-…`, `EST-001`, `DOC-01`, `SOL-2026-0158`).
- La solicitud guarda **copia de los datos del estudiante** al radicar (registro histórico; las solicitudes de prueba
  son de estudiantes que no están en el catálogo → `student_id` nulo).
- En la BD: `CHECK` de estados y avales; **índice único parcial** = una sola solicitud activa por `student_code` (art. 25);
  secuencia `inscription_request_number_seq` para el radicado (el seeder la deja en 158 → próximo `OG-2026-0159`).
- El docente se guarda como `advisor_id`, pero la API lo devuelve como **nombre** (el frontend trabaja con nombres).
  El frontend permite elegir docentes de otra facultad si la suya no tiene: no se restringe por facultad.
- `slots_taken` es un contador en `modalities` que se actualiza con bloqueo de fila (ocupa al radicar, libera al
  devolver/rechazar). Los valores iniciales (Monitoría 9/12, Pasantía 6/6) vienen del JSON y no salen de contar solicitudes.
- La secuencia del radicado **no se deshace** si un envío falla después de tomar número: puede haber saltos en la
  numeración (normal en PostgreSQL; poco probable porque todas las validaciones van antes). En las pruebas se reinicia
  con `resetRadicadoSequence()` (`tests/TestCase.php`).
- **Convocatoria: una sola fuente, el backend.** `GET /api/convocatoria` (pública) devuelve
  `{ title, periods, deadline, deadlineText, open, note }` desde `config/convocatoria.php` + `.env`
  (`INSCRIPTION_DEADLINE`, `CONVOCATORIA_PERIODS`, opcionales `CONVOCATORIA_TITLE`, `CONVOCATORIA_NOTE`).
  La clase `app/Services/Convocatoria.php` decide si está abierta (el día límite cuenta completo, hora de Colombia) y
  genera el texto de la fecha en español; la usan el endpoint y la regla de radicar, para que no se contradigan.
  Se quitó `INSCRIPTION_DEADLINE_TEXT`. Para abrir otra convocatoria basta cambiar el `.env`.
- **Valores provisionales de la demostración:** periodos "2027-10 · 2027-14-24 · P1", fecha límite 2027-02-13
  (en `.env`, `.env.example` y en `src/utilidades/institucion.js` para el modo simulado). Cambiarlos cuando se conozcan
  los reales. `phpunit.xml` deja las pruebas sin fecha límite para no depender del `.env` local.
- La devolución ("Requiere ajustes") deja la solicitud inactiva: el estudiante radica una nueva (el frontend no tiene
  flujo de corrección). La transición `devuelta → pendiente` existe en el backend, pero la interfaz no la usa.
- Documentos: la API añade `id` y `downloadable` a cada documento (claves extra que el frontend ignora).
- Lista de coordinación sin paginar (el frontend espera la lista completa). Pendiente si crece.
- La plantilla de Laravel traía `CLAUDE.md`/`AGENTS.md` genéricos (pedían instalar Laravel Boost): se reemplazó
  `backend/CLAUDE.md` por uno propio y se borró `AGENTS.md`. Boost no se instaló.

### Stack decidido
- **PHP ≥ 8.4.1 (local: 8.5) + Laravel 13 + PostgreSQL 17**. Aunque `composer.json` dice `^8.3`, el `composer.lock`
  tiene Symfony 8.2, que exige PHP ≥ 8.4.1: el servidor usa PHP 8.5 (ppa:ondrej/php), no el 8.3 de Ubuntu 24.04.
- Sanctum (tokens Bearer, `VITE_API_WITH_CREDENTIALS=false`), API Resources, Flysystem (local → S3 compatible en la nube), Mail + colas, PHPUnit (viene con Laravel 13; Pest no se instaló), Laravel Pint.
- Opcionales: maatwebsite/excel (exportar), Scribe (documentación de la API).
- **No** usar paquete de roles: solo dos roles → columna `role` + middleware.
- Ubicación prevista: carpeta `backend/` dentro del repositorio.

### Regla de oro
Las respuestas deben usar **los mismos nombres de campo que `src/simulados/*.json`** (camelCase: `studentName`, `academicEndorsement`, `submittedAt`…).

### Tablas propuestas
`users`, `students`, `modalities` (fields/documents en `jsonb`), `requirements` (rule en `jsonb`), `modality_requirement`, `advisors`, `requests`, `request_fields`, `request_documents`, `request_requirements`, `request_history`.

### Endpoints y reglas
| Endpoint | Reglas principales |
|---|---|
| `POST /auth/login`, `POST /auth/logout`, `GET /auth/me` | Sanctum; 422 con `errors.email`; límite de intentos |
| `GET /estudiantes/me/perfil` | Siempre el estudiante de la sesión, nunca por id |
| `GET /modalidades`, `GET /requisitos` | Catálogos; el backend también filtra por nivel/facultad |
| `POST /estudiantes/me/inscripciones` (multipart) | Transacción: fecha límite, una sola opción (409), reevaluar requisitos (422), validar campos según JSON de la modalidad, PDF ≤ 10 MB en disco privado, cupos con bloqueo, radicado con secuencia, historial, correo en cola |
| `GET /estudiantes/me/inscripciones` | Historial del estudiante |
| `GET /coordinacion/solicitudes` (+ `/{id}`) | Filtros en servidor (`ILIKE` para búsqueda), paginar |
| `GET /coordinacion/solicitudes/{id}/documentos/{doc}` | **Nuevo**, no está en el contrato del frontend: descarga autorizada de adjuntos |
| `PATCH /coordinacion/solicitudes/{id}/validacion` | Avales, docente de la misma facultad, sincroniza `REQ-AVAL-*`, historial |
| `PATCH /coordinacion/solicitudes/{id}/estado` | Transiciones permitidas; aprobar exige avales aprobados + docente; devolver/rechazar exige comentario; correo |
| `GET /coordinacion/docentes` | Por facultad |
| `GET /coordinacion/indicadores` | **Opcional/futuro**: conteos en SQL |

Transiciones: `pendiente → en_revision | devuelta | rechazada`; `en_revision → aprobada | devuelta | rechazada`; `devuelta → pendiente`.

### Orden de trabajo
1. Proyecto Laravel + migraciones + seeders desde `src/simulados`.
2. Login y roles (Sanctum).
3. Catálogos y perfil.
4. Radicar preinscripción.
5. Bandeja, validación, cambio de estado.
6. Correos, indicadores, exportación.

### Pregunta abierta
- ¿De dónde salen avance académico, promedio y estado del curso de investigación? Inicialmente: importar desde Excel (`php artisan import:students`); luego, integración con el sistema académico si es posible.

---

## 4. Alojamiento (decisiones)

- **Frontend → Vercel** (gratis). Requiere `vercel.json` con rewrite a `/index.html` (rutas con history mode) y variables `VITE_*` en el panel de Vercel.
- **Backend → NO en Vercel** (sin PHP oficial, disco efímero, sin colas).
- **Desarrollo:** local (gratis).
- **Demostración, sin gastar:**
  - ~~DigitalOcean con el GitHub Student Developer Pack~~: **descartado** (2026-12-04). DigitalOcean salió del pack:
    el último día para canjear fue el 2026-07-31 y los créditos vencieron el 2026-08-01. Además, a DaniusFts1 no le
    aprobaron el pack. No crear una segunda cuenta de GitHub para pedirlo (los términos permiten una cuenta gratuita
    por persona): se añade el correo institucional a la cuenta actual y se vuelve a solicitar.
  - Opción A: **presentar desde este PC** (los 3 procesos locales); si otros deben entrar, túnel gratuito (Cloudflare Tunnel)
    mientras el PC esté encendido. Gratis y sin dependencias externas.
  - **Opción B (elegida, 2026-12-05): Vercel + Render + Neon**, todo gratis y sin tarjeta. Guía: **`deploy/RENDER.md`**.
    - **Publicado (2026-12-05): `https://sia-og-api.onrender.com`** (API en `/api`). Neon: proyecto `sia-og`,
      rama `production`, AWS US East 2 (Ohio), plan gratis.
    - Render (plan Free, Docker, región Ohio): `backend/Dockerfile` (PHP 8.5 + Apache, raíz `backend/`),
      configuración en `backend/docker/`.
    - El arranque (`docker/start.sh`) hace `optimize`, `migrate` (con reintentos porque Neon tarda en despertar) y
      `app:seed-demo` (carga los datos de prueba solo si la base está vacía; está en `routes/console.php`).
    - Sin consola ni trabajador: `QUEUE_CONNECTION=sync`, correos en modo log a `stderr` (se ven en Render → Logs),
      `LOG_LEVEL=debug`, `SESSION_DRIVER=array` y `CACHE_STORE=file` para que el chequeo `/up` no despierte la base.
    - Se duerme a los 15 min y tarda ~1 min en despertar → en Vercel `VITE_API_TIMEOUT_MS=90000` (nuevo, en
      `src/api/clienteHttp.js`; por defecto 20000).
    - El disco se borra al dormirse o desplegar: los PDF subidos se pierden (la descarga responde 404 con mensaje).
    - Neon (PostgreSQL, AWS US East 2 Ohio, conexión directa sin pooling) en `DB_URL` + `DB_SSLMODE=require`.
    - `APP_KEY` de Render: en `credenciales.local` (`RENDER_APP_KEY`). La cadena de Neon tampoco va al repositorio.
    - No se pudo probar la imagen Docker en este PC (no tiene Docker): se probó la configuración equivalente en local
      (cola `sync`, correos a `stderr`, `optimize`, `app:seed-demo` con base vacía y con datos).
  - ~~Opción C: Azure for Students~~: **descartada** (2026-12-05) porque la suscripción no dejó continuar.
    Se había activado con el correo institucional: 100 USD de crédito,
    vence el **2027-12-04**, sin tarjeta (si se acaba el crédito, los servicios se detienen; no se cobra).
    Plan: **una sola máquina virtual Linux** `Standard_B2ats_v2` o `B1s` (los tamaños gratuitos no salieron como
    cubiertos; se paga con el crédito, unos 13 USD al mes, para unos 2 meses de demostración) con Nginx + PHP 8.5 + PostgreSQL + `queue:work` (systemd) + PDF en disco + HTTPS con Let's Encrypt
    sobre el nombre DNS de Azure (obligatorio: el frontend en Vercel es HTTPS). Costo esperado: la IP pública
    (~3–4 USD/mes). Guía: **`deploy/AZURE.md`**. Scripts: `deploy/instalar.sh` (instala todo; se puede repetir),
    `deploy/actualizar.sh` (trae lo último de la rama), `deploy/cambiar-frontend.sh` (CORS + FRONTEND_URL).
    En el servidor: código en `/var/www/sia-og`, cola como servicio `sia-og-queue`, copias diarias en
    `/var/backups/sia-og`, contraseña de la BD en `/root/sia-og-db.txt` (solo root; nunca en el repositorio).
    Acceso SSH: usuario `azureuser`, llave privada en este PC: `C:\Users\HP\.ssh\sia_og_azure` (sin frase de paso;
    la pública se pegó en Azure). `.gitattributes` fuerza LF en `*.sh`.
- **Reparto (2026-12-04):** el **frontend lo publica un compañero en Vercel** (guía: `deploy/VERCEL.md`; `vercel.json`
  en la raíz) y **el backend lo configura DaniusFts1** (en Render + Neon desde el 2026-12-05). Intercambio: Vercel → backend
  (`CORS_ALLOWED_ORIGINS` y `FRONTEND_URL`); backend → Vercel (`VITE_API_BASE_URL=https://…/api`,
  `VITE_USE_MOCK_DATA=false`, y volver a desplegar porque las `VITE_*` se leen al compilar). Mientras tanto Vercel
  puede funcionar con `VITE_USE_MOCK_DATA=true`. El CORS admite patrones (`CORS_ALLOWED_ORIGIN_PATTERNS`) para las
  vistas previas de Vercel; no usar uno para todo `*.vercel.app`.
- **Producción:** preguntar a TI de la universidad; hay datos personales (Ley 1581 de 2012).

---

## 5. Entorno local (este computador, Windows 11)

| Herramienta | Versión | Notas |
|---|---|---|
| Node.js | 26.12.1 | |
| Laravel Herd | 2.2.0 | `C:\Program Files\Herd`; binarios en `C:\Users\HP\.config\herd\bin` |
| PHP | 8.5.13 | Vía Herd; extensiones `pdo_pgsql`, `pgsql`, `mbstring`, `intl`, `zip`… activas |
| Composer | 2.11.2 | Vía Herd |
| Laravel Installer | 5.33.0 | Vía Herd |
| PostgreSQL | 17.12 | Servicio `postgresql-x64-17` (arranque automático), `127.0.0.1:5432`, usuario `postgres` |
| pgAdmin 4 | — | Incluido con PostgreSQL |

- Bases de datos: **`sia_og`** (desarrollo) y **`sia_og_test`** (pruebas, la usa `phpunit.xml`).
- **Contraseña de PostgreSQL:** en `credenciales.local` (ignorado por git). Nunca escribirla en este archivo.
- `C:\Program Files\PostgreSQL\17\bin` y la carpeta de Herd están en el PATH del usuario.

### Cómo arrancar el frontend
```bash
cd C:\Users\HP\Sistema-Integrado-de-Opciones-de-Grado
npm run dev            # solo este PC: http://localhost:5173
npm run dev -- --host  # también el teléfono en la misma Wi-Fi
```
- Desde el teléfono: `http://<IP-del-PC>:5173` (el 2026-12-03 fue `http://192.168.100.85:5173`).
- No usar `192.168.56.1`: es el adaptador de VirtualBox.
- La red Wi-Fi está como "Pública" en Windows y el firewall permite Node.js.

### Cómo arrancar el backend
En PowerShell (si `php` no se reconoce, primero: `$env:Path = "C:\Users\HP\.config\herd\bin;" + $env:Path`):
```powershell
cd C:\Users\HP\Sistema-Integrado-de-Opciones-de-Grado\backend
php artisan migrate:fresh --seed   # reconstruye la BD con los datos de prueba
php artisan serve                  # API en http://localhost:8000/api
php artisan queue:work             # en OTRA terminal: envía los correos encolados
php artisan test                   # pruebas
php vendor\bin\pint                # formatear código
```
- `backend/.env` (ignorado por git) tiene la contraseña de PostgreSQL y `CORS_ALLOWED_ORIGINS`
  (`localhost:5173`, `127.0.0.1:5173`, `192.168.100.85:5173`). `backend/.env.example` es la plantilla sin secretos.
- Para que el teléfono use la API habría que arrancarla con `php artisan serve --host=0.0.0.0` y apuntar
  `VITE_API_BASE_URL` a la IP del PC.

### Frontend conectado al backend real (solo en este PC)
- `.env.local` en la raíz (ignorado por git, tiene prioridad sobre `.env`): `VITE_USE_MOCK_DATA=false`,
  `VITE_API_BASE_URL=http://localhost:8000/api`. Para volver al modo simulado: borrar `.env.local`.
- Con `.env.local` activo hay que tener **tres procesos** corriendo: `php artisan serve` (API), `php artisan queue:work`
  (correos; sin él los correos se quedan en la tabla `jobs` y salen cuando arranque) y `npm run dev` (frontend, **desde la
  raíz**: en `backend/` ese comando arranca otra cosa y falla).
- **Puerto:** `vite.config.js` tiene `strictPort: true`: si ya hay un Vite viejo en 5173, falla en vez de pasarse en
  silencio al 5174 (que no está en CORS). Cerrar el viejo y volver a arrancar.
- **La zona horaria de la conexión a PostgreSQL** la fija `config/database.php` (`DB_TIMEZONE` → `APP_TIMEZONE`): no
  depender de la zona por defecto del servidor de base de datos.
- `vite.config.js` ignora `backend/` al vigilar archivos: las vistas compiladas de Laravel hacían caer a Vite (`EBUSY`).
- **Correos en modo log:** quedan completos en `backend/storage/logs/correos.log` (`MAIL_MAILER=log`, `MAIL_LOG_CHANNEL=correos`).
- Para empezar de cero: `php artisan migrate:fresh --seed`, borrar `backend/storage/app/private/solicitudes/` y
  **volver a arrancar `php artisan queue:work`** (al reconstruir la BD el trabajador se detiene: recibe la señal de
  reinicio o falla porque la tabla `cache` desaparece un momento; es normal).
  Después de cambiar el `.env`: `php artisan queue:restart` y arrancarlo de nuevo (lee la configuración una sola vez).

### Ajustes del PHP de Herd (este PC)
- `C:\Users\HP\.config\herd\bin\php85\php.ini`: `upload_max_filesize = 20M` y `post_max_size = 25M` (antes 2M y 8M,
  insuficiente para soportes de 10 MB). Copia del original: `php.ini.bak-sia-og`.
  **Una actualización de Herd podría restaurar los valores**; si vuelven a fallar las subidas grandes, revisar esto
  (también se puede cambiar desde Herd → PHP → tamaño máximo de subida).
- En producción, el servidor debe tener límites equivalentes (PHP y Nginx `client_max_body_size`).

---

## 6. Registro de cambios

### 2026-12-03
- Clonado el repositorio en `C:\Users\HP\Sistema-Integrado-de-Opciones-de-Grado`.
- `npm install` (135 paquetes). Frontend probado en `http://localhost:5173` y luego con `--host` para el teléfono.
- Análisis del frontend y propuesta de backend (secciones 2 y 3).
- Decisiones de alojamiento (sección 4) y de stack: PHP + Laravel + PostgreSQL.
- Instalados Laravel Herd 2.2.0 (descarga oficial, firma verificada; el paquete de winget tenía hash desactualizado) y PostgreSQL 17.12 con pgAdmin (winget).
- Creada la base de datos `sia_og`.
- Creados `BITACORA.md`, `CLAUDE.md` y `credenciales.local`.
- **Backend fase 1:** proyecto Laravel 13 en `backend/` con PostgreSQL, tablas, seeders, Sanctum, roles, CORS,
  endpoints de login y de lectura, 19 pruebas en verde. Probado también con el servidor real (CORS, login, roles, 401).
- Creada la base `sia_og_test` para las pruebas.
- **Backend fase 2:** radicar, validación, cambio de estado y descarga de soportes, con todas sus reglas.
  Migración de consentimiento (`terms_accepted_at`, `data_policy_accepted_at`, `submitted_ip`). Traducciones al español.
  44 pruebas en verde + prueba de punta a punta contra el servidor real.
- Error encontrado con la prueba real y corregido: en Windows `php artisan serve` no pasa `TEMP`/`TMP` y PHP no podía
  guardar los archivos subidos ("unable to create a temporary file"). Arreglado en `AppServiceProvider`.
- Subidos los límites de subida del PHP de Herd (20 MB por archivo, 25 MB por envío).
- Frontend: envío del consentimiento y descarga de soportes desde el panel de coordinación.
- Creado `.env.local` para que el frontend de este PC use el backend real.
- Commits en la rama `feature/backend-laravel` (backend, cambios del frontend, documentación), subidos a GitHub.
  `Main` sigue sin estos cambios.
- Abierto el pull request `feature/backend-laravel` → `Main` ("Backend Laravel 13 + PostgreSQL e integración con el frontend").
- **Prueba manual del flujo completo en el navegador, con el backend real: OK.** Estudiante radicó Monitoría con PDF →
  `OG-2026-0159` (campos, soporte, requisitos, cupo 9→10, historial correctos). Coordinación descargó el PDF (idéntico
  al original), aprobó avales, asignó docente, pasó a "En validación" y a "Aprobada" → documento validado, requisitos en
  "cumple", historial con los 4 eventos.
- Corregido: petición sin token y sin `Accept: application/json` daba 500 ("Route [login] not defined"); ahora 401.
  Nueva prueba en `AuthTest` (45 pruebas en verde).
- Problema encontrado: había un Vite viejo en el puerto 5173 y el nuevo se fue al 5174; la primera radicación se hizo en
  el viejo y no llegó al backend. Se cerraron ambos y se arrancó uno con `--strictPort` (ver sección 5).

### 2026-12-04
- **Frontend: el estudiante ve el estado de su solicitud.** Nueva página "Mis solicitudes"; la inscripción muestra la
  solicitud vigente en lugar del asistente (antes el estudiante llenaba los 4 pasos y recibía un 409 al final) y el
  motivo de la última devolución/rechazo. Enlace en el menú (también en móvil). Revisado en el navegador: OK.
- Backend: prueba de `GET /estudiantes/me/inscripciones` (solo ve las suyas y los cambios de coordinación). 46 pruebas.
- **Decisión: el objetivo inmediato es una demostración** (no uso real todavía). Plan en "Pendientes".
- **PR #1 fusionado en `Main`** (merge `e4845ce`): backend, frontend integrado, documentación, arreglo del 401 y
  "Mis solicitudes". Borrada la rama local `feature/backend-laravel` (la remota sigue en GitHub).
- Rama de trabajo nueva: **`feature/demo`** (desde `Main`), para los pendientes de la demostración.
- **Convocatoria desde el backend** (`GET /api/convocatoria`, ver "Decisiones de diseño"). El frontend muestra
  periodos y fecha límite desde ahí (inscripción, tarjeta de ayuda, panel de coordinación). Si la convocatoria está
  cerrada, el estudiante lo ve antes de llenar el asistente. Datos provisionales: 2027-10 · 2027-14-24 · P1, hasta el
  13 de febrero de 2027. Nueva `tests/Feature/ConvocatoriaTest.php`: 50 pruebas en verde.
- Rama `feature/demo` subida a GitHub (respaldo; el PR se abre al terminar los puntos de la demostración).
- **Decisión: correos en modo log** para la demostración (sin cuentas externas). Implementados la confirmación de
  radicado y los avisos de cambio de estado, por la cola. `APP_NAME` pasó a "SIA-OG" (sale en el correo). Probado de
  punta a punta con el servidor y `queue:work`: los correos quedan en `storage/logs/correos.log`.
  Nueva `tests/Feature/StudentMailTest.php`: 56 pruebas en verde.
- Corregido: Vite se caía (`EBUSY`) al vigilar los temporales de `backend/storage`; ahora ignora `backend/` y usa
  `strictPort`. Base de datos reiniciada con los datos de prueba al terminar.
- **Detalles visibles:** se quitó la campana falsa del estudiante (su punto rojo no significaba nada; para eso está
  "Mis solicitudes"). La de coordinación ahora muestra el número de solicitudes por gestionar y lleva a la bandeja
  con ese filtro. Los 8 docentes de prueba tienen nombres inventados verosímiles (antes "Docente asesor FCE 1"…),
  cambiados igual en `src/simulados/` y `backend/database/seeders/data/` y en las pruebas.
- **Alojamiento:** el Student Pack no fue aprobado y DigitalOcean ya no está en el pack (créditos vencidos el 2026-08-01).
  Se descarta esa opción; quedan presentar desde este PC, Render + Neon + Vercel, o Azure for Students (ver sección 4).
- **Decisión: publicar.** Activado Azure for Students (100 USD hasta 2027-12-04). Frontend → Vercel (lo hace un
  compañero), backend → máquina virtual en Azure. Añadidos `vercel.json`, `deploy/VERCEL.md`,
  `CORS_ALLOWED_ORIGIN_PATTERNS` y `tests/Feature/CorsTest.php`.
- Confirmado que la cuenta de Azure incluye máquinas virtuales Linux gratis. Escritos los scripts de despliegue y la
  guía `deploy/AZURE.md`. Descubierto que las dependencias exigen PHP ≥ 8.4.1 (Symfony 8): el servidor usará PHP 8.5.
  Generada la llave SSH `sia_og_azure` en este PC.
- Creado `TRANSFERENCIA-CONTEXTO.md`: estado exacto y próximos pasos para retomar en una conversación nueva
  (en ese momento se estaba creando la máquina virtual en Azure: x64, tamaño Standard_B1s).
- **Azure: los tamaños gratuitos no aparecen como cubiertos en la cuenta.** Decisión: pagar la máquina con el crédito,
  porque la demostración dura unos 2 meses y no es producción. Tamaño `Standard_B2ats_v2` (o `B1s`), x64, disco SSD
  estándar de 32 GiB: unos 13 USD al mes (unos 27 USD en total de los 100). Poner un presupuesto de 40 USD con aviso
  y borrar el grupo de recursos `sia-og-rg` al terminar.

---

### 2026-12-05
- **Azure no dejó continuar** con la suscripción de estudiante. Decisión: backend en **Render + Neon** (gratis).
  Añadidos `backend/Dockerfile`, `backend/.dockerignore`, `backend/docker/` (Apache, PHP, arranque), el comando
  `app:seed-demo`, la guía `deploy/RENDER.md` y `VITE_API_TIMEOUT_MS` en el frontend. `deploy/AZURE.md` y sus scripts
  quedan como alternativa. Mensaje de descarga sin archivo: "El archivo no está disponible en el servidor (…)".
  57 pruebas en verde.
- **Backend publicado en Render** (`https://sia-og-api.onrender.com`, región Ohio, plan Free) con la base en Neon
  (Ohio). Primer despliegue correcto en 1 min 42 s: migraciones y datos de prueba cargados. Comprobado desde este PC:
  `/api/convocatoria`, `/up`, login de coordinación, bandeja y CORS para `localhost:5173`. Por ahora
  `CORS_ALLOWED_ORIGINS` y `FRONTEND_URL` son `http://localhost:5173` (falta la dirección de Vercel).
- **PR #2 fusionado en `Main`** (merge `a71e20c`): convocatoria, correos, detalles, despliegue en Vercel/Render.
  Variables de Vercel entregadas al compañero (`VITE_API_BASE_URL=https://sia-og-api.onrender.com/api`, etc.).
- Render despliega ahora desde `Main`. Comprobado: convocatoria, login de estudiante y coordinación, modalidades,
  requisitos, perfil e historial. En el plan gratis (0,1 CPU) el login tarda de 2 a 12 s (bcrypt); el resto, ~1 s.
- **Prueba de punta a punta con el backend de Render** (frontend local con `.env.local` → Render; copia del
  `.env.local` anterior en `.env.backend.local`): radicado `OG-2026-0159` con PDF; validación (avales y docente) y
  descarga del PDF idéntico al original: OK. PDF de prueba en `C:\Users\HP\Downloads\soporte-prueba-sia-og.pdf`.
- **Error encontrado: horas corridas 5 horas en Neon.** Las columnas `timestamptz` reciben la hora de Bogotá sin
  desfase; el PostgreSQL local está en `America/Bogota` (por eso no se veía) y Neon en UTC. Corregido en
  `config/database.php`: la conexión fija `timezone` (`DB_TIMEZONE`, por defecto `APP_TIMEZONE`). Nueva prueba
  `DatabaseTimezoneTest` (falla si la conexión queda en UTC). 58 pruebas en verde. Rama `feature/zona-horaria`.
  Los registros escritos en Neon antes del arreglo quedan con la hora mal: reiniciar los datos de la demo.
- PR #3 (`feature/zona-horaria`) fusionado en `Main` (`536ff7a`) y desplegado en Render. **Base de Neon reiniciada**
  desde este PC (`migrate:fresh --seed` con `DB_URL`): 15 solicitudes de prueba, próximo radicado `OG-2026-0159`.
  Desde este PC tarda ~2,5 min por la distancia a Neon. La cadena de Neon está en `credenciales.local` (`NEON_DB_URL`).

### 2026-12-07
- **Frontend publicado en Vercel** por el compañero: **`https://sistema-integrado-de-opciones-de-gr.vercel.app`**.
  Comprobado: carga, las rutas internas no dan 404 y el código compilado usa `https://sia-og-api.onrender.com/api` con
  tiempo de espera de 90 s. En Render: `CORS_ALLOWED_ORIGINS=https://sistema-integrado-de-opciones-de-gr.vercel.app,http://localhost:5173`
  y `FRONTEND_URL=https://sistema-integrado-de-opciones-de-gr.vercel.app`. CORS comprobado (otros orígenes bloqueados).
- **Prueba de punta a punta en Vercel + Render + Neon: OK.** `OG-2026-0159` radicada con PDF → validación (avales y
  docente) → en validación → aprobada. Soporte validado y descargable, requisitos en "cumple", historial con los 4
  eventos y horas correctas (`-05:00`). La demostración publicada está lista.
  Correos en modo log visibles en Render → Logs (buscar `Subject:`); el de "aprobada" salió a las 11:22:25.
- PR #4 (bitácora) fusionado (`b61822c`). **Base de Neon reiniciada para la presentación**: 15 solicitudes de prueba,
  próximo radicado `OG-2026-0159`.
- `.env.local` de este PC vuelve a apuntar al backend local (`http://localhost:8000/api`). Para probar contra Render
  desde este PC: `VITE_API_BASE_URL=https://sia-og-api.onrender.com/api` y `VITE_API_TIMEOUT_MS=90000`.

## 7. Pendientes
- [x] Crear el proyecto Laravel en `backend/` (fase 1).
- [x] **Backend fase 2:** radicar preinscripción con todas sus reglas y pruebas.
- [x] **Backend fase 2:** validación (avales/docente), cambio de estado con transiciones, descarga de documentos.
- [x] Conectar el frontend al backend real en este PC (`.env.local`).
- [x] Mensajes de validación en español (reglas usadas por el proyecto).
- [x] Probar el flujo completo en el navegador (estudiante radica → coordinación valida y aprueba).
- [x] Que el estudiante vea el estado de su solicitud en el frontend ("Mis solicitudes").
- [x] Commit de `backend/`, `BITACORA.md`, `CLAUDE.md` y los cambios del frontend (rama `feature/backend-laravel`, subida a GitHub).
- [x] Abrir pull request de `feature/backend-laravel` → `Main` (creado desde la web; `gh` no está instalado en este PC).

### Para la demostración (objetivo actual), en este orden
- [x] Revisar y fusionar el pull request en `Main` (PR #1, fusionado el 2026-12-04).
- [x] Convocatoria desde una sola fuente (`GET /api/convocatoria`). Datos provisionales.
- [ ] Confirmar los periodos y la fecha límite reales de la convocatoria que se mostrará (cambiar `.env`).
- [x] Correos (confirmación de radicado, cambios de estado) con colas, en modo log (`storage/logs/correos.log`).
- [ ] (Opcional) Para enviarlos de verdad: SMTP (Mailtrap para pruebas, o la cuenta institucional en producción).
- [ ] (Opcional) Avisar al docente asesor al aprobar: falta su correo en la tabla `advisors`.
- [x] Detalles visibles: campana (quitada en estudiante, útil en coordinación) y nombres verosímiles de docentes.
- [x] Decidir cómo se presenta: publicada (frontend en Vercel, backend en Azure for Students).
- [x] `vercel.json` y guía `deploy/VERCEL.md` para el compañero; CORS con patrones opcionales.
- [x] Abrir y fusionar el PR `feature/demo` → `Main` (PR #2, fusionado el 2026-12-05, merge `a71e20c`).
- [x] En Render, cambiar la rama del servicio de `feature/demo` a `Main` (desplegado y comprobado).
- [x] Fusionar `feature/zona-horaria` (horas en Neon), redesplegar Render y reiniciar los datos de la demo en Neon.
- [x] Intercambiar direcciones con el compañero: Vercel `https://sistema-integrado-de-opciones-de-gr.vercel.app`.
- [x] Prueba de punta a punta en Vercel, con los cambios de estado (en validación → aprobada).
- [x] Reiniciar los datos de Neon para la presentación (2026-12-07).
- [ ] Justo antes de presentar: despertar Render abriendo `https://sia-og-api.onrender.com/up`.
- [x] Volver a dejar `.env.local` apuntando al backend local (2026-12-07; se borró `.env.backend.local`).
- [x] Confirmar los servicios gratuitos de la cuenta de Azure: incluye máquinas virtuales Linux.
- [x] Escribir `deploy/instalar.sh`, `actualizar.sh`, `cambiar-frontend.sh` y la guía `deploy/AZURE.md`.
- [x] ~~Crear la máquina virtual en Azure~~ (descartado: la suscripción no dejó continuar).
- [x] Preparar el despliegue en Render + Neon (`backend/Dockerfile`, `deploy/RENDER.md`).
- [x] Crear la base en Neon y el servicio en Render (guía `deploy/RENDER.md`); comprobar `/api/convocatoria`.
- [x] Revisar si se puede usar el GitHub Student Developer Pack: no aprobado, y DigitalOcean ya no está en el pack.

### Para uso real (después de la demostración)
- [ ] Cuentas reales: hoy solo existen las 2 de prueba; no hay creación de usuarios ni "olvidé mi contraseña".
      Opciones: importar desde Excel + recuperación por correo, o ingreso con la cuenta institucional (preguntar a TI).
- [ ] Importación de perfiles académicos reales (`php artisan import:students`), cupos y catálogo de docentes reales.
- [ ] Preguntar a TI de la universidad dónde debe alojarse en producción; Ley 1581 (aviso de privacidad, retención de soportes).
- [ ] Indicadores en SQL (`GET /coordinacion/indicadores`) y paginación de la bandeja, si el volumen crece.
- [ ] Revisar las 2 vulnerabilidades de `npm audit`; cambiar `lucide-vue-next` por `@lucide/vue`.
