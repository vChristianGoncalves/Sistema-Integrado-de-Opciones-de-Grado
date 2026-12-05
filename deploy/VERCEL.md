# Publicar el frontend de SIA-OG en Vercel

El frontend (Vue 3 + Vite) se publica en Vercel. El backend (Laravel) va en Render + Neon (guía `RENDER.md`) y lo configura otra
persona del equipo. Esta guía cubre solo la parte de Vercel.

El repositorio ya trae `vercel.json` en la raíz (compilación con `npm run build`, carpeta `dist` y la regla que hace
que las rutas como `/estudiante/inscripcion` funcionen al recargar la página).

## 1. Crear el proyecto

1. Entra a <https://vercel.com> con tu cuenta de GitHub (el plan gratuito "Hobby" es suficiente).
2. **Add New… → Project** e importa el repositorio `Sistema-Integrado-de-Opciones-de-Grado`.
   - Si no aparece, Vercel no tiene permiso para ver ese repositorio: el dueño (`vChristianGoncalves`) debe autorizar
     la aplicación de Vercel en su cuenta de GitHub, o importar el proyecto él mismo.
3. En la configuración:
   - **Framework Preset:** Vite (lo detecta solo).
   - **Root Directory:** déjalo en la raíz (`./`). La carpeta `backend/` no se usa en Vercel.
   - **Build Command / Output Directory:** no los cambies (los toma de `vercel.json`).
4. **Production Branch:** `Main` (es la predeterminada). Los cambios llegan a producción cuando se fusionan en `Main`.

## 2. Variables de entorno

Vercel → el proyecto → **Settings → Environment Variables**. Las variables `VITE_*` se leen **al compilar**: después
de cambiarlas hay que volver a desplegar (**Deployments → … → Redeploy**).

### Mientras el backend no esté listo (modo demostración con datos simulados)

| Variable | Valor |
|---|---|
| `VITE_USE_MOCK_DATA` | `true` |

Así la página ya funciona completa con datos de prueba guardados en el navegador (se reinician al recargar).
Cuentas de prueba: `vruizc12@estudiante.ibero.edu.co` / `Estudiante2026*` y
`coord.investigaciones@academico.ibero.edu.co` / `Coordinacion2026*`.

### Cuando el backend esté publicado

| Variable | Valor |
|---|---|
| `VITE_USE_MOCK_DATA` | `false` |
| `VITE_API_BASE_URL` | `https://<dirección-del-backend>/api` (te la pasa quien configura el backend; p. ej. `https://sia-og-api.onrender.com/api`) |
| `VITE_API_WITH_CREDENTIALS` | `false` |
| `VITE_API_TIMEOUT_MS` | `90000` (el backend gratis de Render se duerme y tarda ~1 min en despertar) |

La dirección del backend **debe empezar por `https://`**: el navegador bloquea las llamadas desde una página HTTPS a
una API sin HTTPS.

## 3. Lo que hay que intercambiar con quien configura el backend

- **Tú le pasas:** la dirección de producción de Vercel, por ejemplo `https://sia-og.vercel.app` (sin `/` al final).
  El backend solo acepta peticiones de las direcciones que tenga configuradas (CORS); además, los correos al
  estudiante enlazan a esa dirección.
- **Te pasa:** la dirección de la API para `VITE_API_BASE_URL`.

Las direcciones de vista previa de Vercel (una por rama, como `https://sia-og-git-rama-equipo.vercel.app`) no
funcionarán con el backend a menos que también se agreguen en el CORS del backend. Para la demostración basta la de
producción.

## 4. Comprobar que quedó bien

1. Abre la dirección de producción: debe aparecer la pantalla de inicio de sesión.
2. Entra como estudiante y **recarga la página** en `/estudiante/inscripcion`: no debe salir un error 404.
3. Con el backend conectado: en la inscripción deben verse los periodos "2027-10 · 2027-14-24 · P1" y la fecha
   límite que vienen del servidor. Si sale "No pudimos cargar tu información", abre la consola del navegador (F12):
   - un error de **CORS** → falta tu dirección de Vercel en el backend;
   - **Mixed Content** → `VITE_API_BASE_URL` no usa `https://`;
   - **404** en `/api/...` → revisa que la dirección termine en `/api`;
   - la primera carga tarda o da error de tiempo → el backend estaba dormido: espera un minuto y recarga.
