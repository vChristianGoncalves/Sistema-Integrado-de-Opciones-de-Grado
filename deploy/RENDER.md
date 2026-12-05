# Publicar el backend de SIA-OG en Render + Neon (gratis)

Para la **demostración** (unos 2 meses, no es producción):

- **Neon** guarda la base de datos PostgreSQL. Es gratis, con 0,5 GB, y se apaga sola a los 5 minutos sin uso.
- **Render** corre el backend Laravel con Docker (archivo `backend/Dockerfile`). Es gratis, con 512 MB.
- El frontend va aparte en Vercel (ver `VERCEL.md`).

Ninguno de los dos pide tarjeta.

## Lo que hay que saber del plan gratuito

| Qué pasa | Consecuencia |
|---|---|
| Render **se duerme a los 15 min** sin visitas y tarda **~1 min en despertar** | Antes de presentar, abrir `https://<servicio>.onrender.com/up` y esperar a que responda. En Vercel, `VITE_API_TIMEOUT_MS=90000` para que la primera petición no se corte. |
| El disco de Render **se borra** al dormirse, reiniciarse o desplegar | Los **PDF subidos se pierden** después de un rato. Las solicitudes quedan en la base de datos; solo falla la descarga del soporte, que responde con un mensaje claro. Para la demostración, radicar y descargar en la misma sesión. |
| Sin consola ni trabajador de colas en el plan gratuito | Los correos salen en el momento (`QUEUE_CONNECTION=sync`) y, en modo log, se ven en **Render → Logs**. Las migraciones y los datos de prueba se cargan al arrancar (`backend/docker/start.sh`). |

## 1. Crear la base de datos en Neon

1. Entra a <https://neon.tech> y crea una cuenta (puede ser con GitHub).
2. **Create project:**
   - Nombre `sia-og`
   - PostgreSQL **17**
   - Región **AWS US East 2 (Ohio)**, la misma zona que Render en Ohio. Lo importante es que coincidan.
   - Deja apagados los demás servicios que ofrece (Object storage, Functions, etc.) y sáltate el "Agent prompt".
3. En el panel del proyecto, haz clic en **Connect**:
   - Branch `main`, base `neondb`, rol `neondb_owner`.
   - **Desactiva "Connection pooling"**, porque se usa la conexión directa.
   - Copia la cadena de conexión. Tiene esta forma:
     `postgresql://neondb_owner:<contraseña>@ep-xxxx.us-east-1.aws.neon.tech/neondb?sslmode=require&channel_binding=require`

   **Esa cadena tiene la contraseña:** no la pegues en ningún archivo del repositorio. Puedes guardarla en
   `credenciales.local`.

## 2. Crear el servicio en Render

1. Entra a <https://render.com> y crea una cuenta.
2. Ve a **New → Web Services → New Web Service** (no uses el Postgres de Render: el gratis se borra a los 30 días) y elige la pestaña **Public Git Repository**. Pega
   `https://github.com/vChristianGoncalves/Sistema-Integrado-de-Opciones-de-Grado` y haz clic en **Connect**.
3. Configuración:

   | Campo | Valor |
   |---|---|
   | Name | `sia-og-api` (la dirección queda `https://sia-og-api.onrender.com`, o con un sufijo si el nombre está ocupado) |
   | Language | **Docker** |
   | Branch | `Main` (o `feature/demo` si el PR todavía no está fusionado) |
   | Region | **Ohio (US East)**, la misma que Neon |
   | Root Directory | `backend` |
   | Dockerfile Path | `./Dockerfile` (lo propone solo al poner el Root Directory) |
   | Instance Type | **Free ($0 / month)**. Render marca por defecto el de 7 USD: cámbialo. |

4. En **Environment Variables**, abre **Add from .env**, pega este bloque y luego completa los cuatro valores marcados:

   ```env
   APP_NAME=SIA-OG
   APP_ENV=production
   APP_DEBUG=false
   APP_KEY=COMPLETAR
   APP_URL=https://sia-og-api.onrender.com
   APP_LOCALE=es
   APP_FALLBACK_LOCALE=en
   APP_TIMEZONE=America/Bogota
   LOG_CHANNEL=stderr
   LOG_LEVEL=debug
   DB_CONNECTION=pgsql
   DB_URL=COMPLETAR
   DB_SSLMODE=require
   SESSION_DRIVER=array
   CACHE_STORE=file
   QUEUE_CONNECTION=sync
   MAIL_MAILER=log
   MAIL_LOG_CHANNEL=stderr
   MAIL_FROM_ADDRESS=no-reply@sia-og.test
   MAIL_FROM_NAME="SIA-OG · Coordinación de Investigación y Creación"
   CORS_ALLOWED_ORIGINS=COMPLETAR
   CORS_SUPPORTS_CREDENTIALS=false
   FRONTEND_URL=COMPLETAR
   SANCTUM_EXPIRATION=480
   INSCRIPTION_DEADLINE=2027-02-13
   CONVOCATORIA_PERIODS="2027-10 · 2027-14-24 · P1"
   ```

   | Variable | Valor |
   |---|---|
   | `APP_KEY` | El valor de `RENDER_APP_KEY` en `credenciales.local` (empieza por `base64:`). Para generar otro: `php artisan key:generate --show`. |
   | `DB_URL` | La cadena de conexión de Neon (paso 1). |
   | `CORS_ALLOWED_ORIGINS` y `FRONTEND_URL` | La dirección de Vercel, p. ej. `https://sia-og.vercel.app` (sin `/` al final). Si todavía no la tienes, pon `http://localhost:5173` y cámbiala después. |
   | `APP_URL` | Ajústala si Render te dio otra dirección. |

   ¿Por qué estos valores?
   - `LOG_LEVEL=debug` hace falta para que los correos en modo log aparezcan en los registros.
   - `SESSION_DRIVER=array` y `CACHE_STORE=file` evitan que el chequeo de salud despierte la base de Neon y gaste sus
     horas gratis.

5. En **Advanced**, pon el **Health Check Path** en `/up`.
6. Haz clic en **Deploy Web Service**. La primera compilación tarda varios minutos.

   En **Logs** debe verse, en orden:
   - las migraciones (`Running migrations`);
   - los datos de prueba (`Database\Seeders\...`) — esto solo la primera vez;
   - el arranque de Apache.

7. Para comprobarlo, abre `https://sia-og-api.onrender.com/api/convocatoria`. Debe devolver el JSON con los periodos y
   la fecha límite.

## 3. Conectar con Vercel

- **En Vercel** (lo hace quien publica el frontend):
  - `VITE_USE_MOCK_DATA=false`
  - `VITE_API_BASE_URL=https://sia-og-api.onrender.com/api`
  - `VITE_API_WITH_CREDENTIALS=false`
  - `VITE_API_TIMEOUT_MS=90000`
  - Después de cambiarlas, hacer **Redeploy**.
- **En Render:** pon la dirección de Vercel en `CORS_ALLOWED_ORIGINS` y `FRONTEND_URL`. Al guardar con **Save and
  deploy**, Render vuelve a desplegar.

## 4. Operación

| Tarea | Cómo |
|---|---|
| Ver los correos enviados | Render → el servicio → **Logs**, buscar `Subject:` |
| Ver errores | Render → **Logs** |
| Desplegar cambios nuevos | Render → **Manual Deploy → Deploy latest commit**. Con repositorio público no despliega solo. |
| Despertar antes de presentar | Abrir `https://sia-og-api.onrender.com/up` uno o dos minutos antes |
| Volver a los datos de prueba (borra todo) | En este PC, con la cadena de Neon (ver abajo) |

Para volver a los datos de prueba, en PowerShell, desde la carpeta `backend` (**borra todo lo radicado** en la base de
Neon):

```powershell
$env:DB_URL = "<cadena de conexión de Neon>"
php artisan migrate:fresh --seed --force
Remove-Item Env:DB_URL
```

## 5. Límites y cuidados

- **Neon gratis:** 0,5 GB de almacenamiento y horas de cómputo limitadas al mes. La base se apaga sola sin uso, así que
  para una demostración sobra.
- **Render gratis:** 750 horas al mes por cuenta. Con un solo servicio que además se duerme, no se agotan.
- Los datos son **de demostración**: las cuentas y contraseñas están publicadas en el repositorio. No cargar datos
  personales reales.
- Al terminar, borra el servicio en Render y el proyecto en Neon.
