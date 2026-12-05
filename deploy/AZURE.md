# Publicar el backend de SIA-OG en Azure (máquina virtual Linux)

> **No se usa por ahora (2026-12-05):** la suscripción Azure for Students no permitió continuar. El backend de la
> demostración va en **Render + Neon** (ver `RENDER.md`). Esta guía queda como alternativa si se consigue un servidor.

Cuenta: **Azure for Students** (100 USD de crédito, sin tarjeta). El backend (Laravel + PostgreSQL + cola de correos +
soportes PDF) corre en **una sola máquina virtual Ubuntu B1s**, que entra en los servicios gratuitos de 12 meses.
El frontend se publica aparte en Vercel (ver `VERCEL.md`).

## 1. Crear la máquina virtual (portal de Azure)

**Máquinas virtuales → Crear → Máquina virtual de Azure.**

Pestaña **Datos básicos**:

| Campo | Valor |
|---|---|
| Suscripción | Azure for Students |
| Grupo de recursos | Crear nuevo: `sia-og-rg` |
| Nombre de la máquina virtual | `sia-og-api` |
| Región | La más cercana que permita la suscripción (p. ej. *East US 2* o *South Central US*). Si una región da error de directiva, prueba otra. |
| Opciones de disponibilidad | No se requiere redundancia de infraestructura |
| Tipo de seguridad | Estándar (o Inicio seguro; cualquiera sirve) |
| Imagen | **Ubuntu Server 24.04 LTS – x64 Gen2** |
| Tamaño | **Standard_B1s** (1 vCPU, 1 GiB). Debe decir "apto para servicios gratuitos". |
| Tipo de autenticación | **Clave pública SSH** |
| Nombre de usuario | `azureuser` |
| Origen de clave pública SSH | **Usar la clave existente** y pegar el contenido de `C:\Users\HP\.ssh\sia_og_azure.pub` |
| Puertos de entrada públicos | Permitir los puertos seleccionados: **SSH (22), HTTP (80), HTTPS (443)** |

Pestaña **Discos**:

| Campo | Valor |
|---|---|
| Tamaño del disco del SO | **64 GiB (P6)** – es el tamaño que cubren los servicios gratuitos |
| Tipo de disco del SO | SSD Premium (LRS) |
| Eliminar con la máquina virtual | Marcado |

Pestaña **Redes**: dejar lo que propone (red virtual nueva, IP pública nueva) y marcar **"Eliminar la IP pública y la
NIC cuando se elimine la máquina virtual"**.

Pestaña **Administración**: **Apagado automático desactivado** (debe estar siempre encendida).

**Revisar y crear → Crear.** No hace falta descargar nada: la clave privada ya está en este PC.

## 2. Darle un nombre DNS (necesario para HTTPS)

Recurso de la máquina → **Información general → Nombre DNS: "No configurado"** (o la IP pública → Configuración):

- **Etiqueta de nombre DNS:** `sia-og-api` (si está ocupada, `sia-og-api-ibero` u otra).
- Guardar. Queda algo como `sia-og-api.eastus2.cloudapp.azure.com`: esa es la variable `DOMINIO`.

## 3. Instalar el backend

Desde PowerShell en este PC (cambia `DOMINIO`):

```powershell
ssh -i $env:USERPROFILE\.ssh\sia_og_azure azureuser@DOMINIO
```

Ya dentro del servidor:

```bash
curl -fsSL https://raw.githubusercontent.com/vChristianGoncalves/Sistema-Integrado-de-Opciones-de-Grado/Main/deploy/instalar.sh -o instalar.sh
sudo DOMINIO=sia-og-api.eastus2.cloudapp.azure.com FRONTEND_URL=https://<proyecto>.vercel.app bash instalar.sh
```

- Si el PR con `deploy/` aún no está en `Main`, cambia `Main` por `feature/demo` en la URL y añade `RAMA=feature/demo`.
- Si todavía no hay dirección de Vercel, omite `FRONTEND_URL` y configúrala después (paso 4).
- Tarda unos 10 minutos. Al final muestra la convocatoria leída desde `https://DOMINIO/api/convocatoria`.

## 4. Operación

| Tarea | Comando (en el servidor) |
|---|---|
| Poner o cambiar la dirección de Vercel | `sudo bash /var/www/sia-og/deploy/cambiar-frontend.sh https://<proyecto>.vercel.app` |
| Actualizar a lo último de `Main` | `sudo bash /var/www/sia-og/deploy/actualizar.sh` |
| Ver los correos (modo log) | `sudo tail -f /var/www/sia-og/backend/storage/logs/correos.log` |
| Ver errores | `sudo tail -n 50 /var/www/sia-og/backend/storage/logs/laravel-$(date +%F).log` |
| Estado de la cola | `systemctl status sia-og-queue` |
| Copias de la BD y soportes | `/var/backups/sia-og` (diarias, 14 días) |

## 5. Costos y cuidados

- La máquina B1s y el disco P6 están en los servicios gratuitos de 12 meses. La **IP pública** se cobra del crédito
  (unos 3–4 USD al mes). Revisa **Cost Management** de vez en cuando.
- Sin tarjeta: si el crédito se acaba, los servicios se detienen; no hay cobros.
- Los datos son **de demostración** (cuentas y contraseñas publicadas en el repositorio). No cargar datos personales
  reales en este servidor.
- Para borrarlo todo: eliminar el grupo de recursos `sia-og-rg`.
