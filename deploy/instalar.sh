#!/usr/bin/env bash
# Instala el backend de SIA-OG (Laravel 13 + PostgreSQL) en Ubuntu Server 24.04 LTS (Azure B1s, 1 GB de RAM).
#
# Uso, en el servidor:
#   curl -fsSL https://raw.githubusercontent.com/vChristianGoncalves/Sistema-Integrado-de-Opciones-de-Grado/Main/deploy/instalar.sh -o instalar.sh
#   sudo DOMINIO=sia-og-api.eastus2.cloudapp.azure.com FRONTEND_URL=https://sia-og.vercel.app bash instalar.sh
#
# Variables:
#   DOMINIO         (obligatoria) nombre DNS del servidor; se usa para el certificado HTTPS.
#   FRONTEND_URL    dirección del frontend en Vercel, sin "/" final (CORS y enlaces de los correos).
#                   Si aún no se conoce, se cambia después con deploy/cambiar-frontend.sh.
#   CORREO_CERTBOT  correo para los avisos de Let's Encrypt (opcional).
#   RAMA            rama del repositorio (por defecto Main).
#   PHP_VERSION     por defecto 8.5 (las dependencias, Symfony 8, exigen PHP >= 8.4.1).
#
# Se puede volver a ejecutar: no borra la base de datos, los soportes ni el .env existentes.
set -euo pipefail

: "${DOMINIO:?Falta DOMINIO (nombre DNS del servidor)}"
FRONTEND_URL="${FRONTEND_URL:-http://localhost:5173}"
FRONTEND_URL="${FRONTEND_URL%/}"
CORREO_CERTBOT="${CORREO_CERTBOT:-}"
RAMA="${RAMA:-Main}"
PHP_VERSION="${PHP_VERSION:-8.5}"

REPO="https://github.com/vChristianGoncalves/Sistema-Integrado-de-Opciones-de-Grado.git"
APP_DIR=/var/www/sia-og
BACKEND="$APP_DIR/backend"
DB_NAME=sia_og
DB_USER=sia_og
DB_PASS_FILE=/root/sia-og-db.txt
PHP_BIN="/usr/bin/php${PHP_VERSION}"

[[ $EUID -eq 0 ]] || { echo "Ejecuta el script con sudo."; exit 1; }
paso() { printf '\n==> %s\n' "$*"; }
artisan() { sudo -u www-data "$PHP_BIN" "$BACKEND/artisan" "$@"; }

# ---- 1. Memoria de intercambio: 1 GB de RAM no alcanza para Composer + PostgreSQL + PHP ----------------------
paso "Memoria de intercambio (2 GB)"
if ! swapon --show | grep -q '/swapfile'; then
  fallocate -l 2G /swapfile
  chmod 600 /swapfile
  mkswap /swapfile
  swapon /swapfile
  grep -q '^/swapfile' /etc/fstab || echo '/swapfile none swap sw 0 0' >> /etc/fstab
fi

# ---- 2. Paquetes ---------------------------------------------------------------------------------------------
paso "Paquetes del sistema"
export DEBIAN_FRONTEND=noninteractive
apt-get update -y
apt-get install -y software-properties-common ca-certificates curl git unzip openssl \
  nginx postgresql ufw certbot python3-certbot-nginx

paso "PHP ${PHP_VERSION} (repositorio ppa:ondrej/php)"
if ! command -v "$PHP_BIN" >/dev/null; then
  add-apt-repository -y ppa:ondrej/php
  apt-get update -y
fi
apt-get install -y "php${PHP_VERSION}-fpm" "php${PHP_VERSION}-cli" "php${PHP_VERSION}-pgsql" "php${PHP_VERSION}-mbstring" \
  "php${PHP_VERSION}-xml" "php${PHP_VERSION}-curl" "php${PHP_VERSION}-zip" "php${PHP_VERSION}-intl" "php${PHP_VERSION}-bcmath"
# En PHP 8.5 OPcache viene incluido; en versiones anteriores es un paquete aparte.
apt-get install -y "php${PHP_VERSION}-opcache" 2>/dev/null || true

paso "Composer"
if ! command -v composer >/dev/null; then
  EXPECTED="$(curl -fsSL https://composer.github.io/installer.sig)"
  curl -fsSL https://getcomposer.org/installer -o /tmp/composer-setup.php
  ACTUAL="$("$PHP_BIN" -r "echo hash_file('sha384', '/tmp/composer-setup.php');")"
  [[ "$EXPECTED" == "$ACTUAL" ]] || { echo "La firma del instalador de Composer no coincide."; rm -f /tmp/composer-setup.php; exit 1; }
  "$PHP_BIN" /tmp/composer-setup.php --quiet --install-dir=/usr/local/bin --filename=composer
  rm -f /tmp/composer-setup.php
fi

paso "Ajustes de PHP (subidas de 10 MB por soporte, memoria)"
cat > "/etc/php/${PHP_VERSION}/fpm/conf.d/99-sia-og.ini" <<'INI'
upload_max_filesize = 20M
post_max_size = 25M
memory_limit = 256M
expose_php = Off
INI
# Con 1 GB de RAM: procesos bajo demanda y como máximo 6 a la vez.
POOL="/etc/php/${PHP_VERSION}/fpm/pool.d/www.conf"
sed -i -E 's/^pm = .*/pm = ondemand/; s/^pm\.max_children = .*/pm.max_children = 6/' "$POOL"
systemctl restart "php${PHP_VERSION}-fpm"

# ---- 3. Base de datos -------------------------------------------------------------------------------------------
paso "PostgreSQL: usuario y base ${DB_NAME}"
if [[ -f "$DB_PASS_FILE" ]]; then
  DB_PASS="$(cat "$DB_PASS_FILE")"
else
  DB_PASS="$(openssl rand -hex 24)"
  install -m 600 /dev/null "$DB_PASS_FILE"
  echo "$DB_PASS" > "$DB_PASS_FILE"
fi
sudo -u postgres psql -v ON_ERROR_STOP=1 -q <<SQL
DO \$\$
BEGIN
  IF NOT EXISTS (SELECT FROM pg_roles WHERE rolname = '${DB_USER}') THEN
    CREATE ROLE ${DB_USER} LOGIN PASSWORD '${DB_PASS}';
  ELSE
    ALTER ROLE ${DB_USER} PASSWORD '${DB_PASS}';
  END IF;
END
\$\$;
SQL
if ! sudo -u postgres psql -tAc "SELECT 1 FROM pg_database WHERE datname = '${DB_NAME}'" | grep -q 1; then
  sudo -u postgres createdb -O "$DB_USER" "$DB_NAME"
fi

# ---- 4. Código --------------------------------------------------------------------------------------------------
paso "Código (rama ${RAMA})"
if [[ -d "$APP_DIR/.git" ]]; then
  git -C "$APP_DIR" fetch --prune origin
  git -C "$APP_DIR" checkout -B "$RAMA" "origin/$RAMA"
else
  git clone --branch "$RAMA" "$REPO" "$APP_DIR"
fi

cd "$BACKEND"
COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --optimize-autoloader --no-interaction --no-progress

# ---- 5. Configuración (.env) -------------------------------------------------------------------------------------
paso "Archivo .env de producción"
set_env() {
  local key="$1" value="$2"
  if grep -q "^${key}=" .env; then
    sed -i "s|^${key}=.*|${key}=${value}|" .env
  else
    printf '%s=%s\n' "$key" "$value" >> .env
  fi
}
NUEVO_ENV=0
if [[ ! -f .env ]]; then
  cp .env.example .env
  NUEVO_ENV=1
fi
set_env APP_ENV production
set_env APP_DEBUG false
set_env APP_URL "https://${DOMINIO}"
set_env APP_FALLBACK_LOCALE es
set_env LOG_STACK daily
set_env LOG_LEVEL warning
set_env DB_HOST 127.0.0.1
set_env DB_DATABASE "$DB_NAME"
set_env DB_USERNAME "$DB_USER"
set_env DB_PASSWORD "$DB_PASS"
if [[ $NUEVO_ENV -eq 1 ]]; then
  # Solo la primera vez: después se cambian con deploy/cambiar-frontend.sh.
  set_env CORS_ALLOWED_ORIGINS "$FRONTEND_URL"
  set_env FRONTEND_URL "$FRONTEND_URL"
fi
chown root:www-data .env
chmod 640 .env
grep -q '^APP_KEY=base64:' .env || "$PHP_BIN" artisan key:generate --force

chown -R www-data:www-data storage bootstrap/cache

# ---- 6. Tablas y datos de demostración -------------------------------------------------------------------------
paso "Migraciones"
TIENE_TABLAS="$(sudo -u postgres psql -d "$DB_NAME" -tAc "SELECT to_regclass('public.migrations') IS NOT NULL")"
if [[ "$TIENE_TABLAS" == "t" ]]; then
  artisan migrate --force
else
  # Primera instalación: tablas + datos de prueba (catálogos, cuentas de demostración y solicitudes ficticias).
  artisan migrate --force --seed
fi
artisan optimize

# ---- 7. Nginx ---------------------------------------------------------------------------------------------------
paso "Nginx"
cat > /etc/nginx/sites-available/sia-og <<NGINX
server {
    listen 80;
    listen [::]:80;
    server_name ${DOMINIO};

    root ${BACKEND}/public;
    index index.php;

    client_max_body_size 25m;
    server_tokens off;
    add_header X-Content-Type-Options nosniff always;
    add_header X-Frame-Options DENY always;
    add_header Referrer-Policy strict-origin-when-cross-origin always;

    location / {
        try_files \$uri \$uri/ /index.php?\$query_string;
    }

    location ~ \.php\$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php${PHP_VERSION}-fpm.sock;
        fastcgi_param SCRIPT_FILENAME \$realpath_root\$fastcgi_script_name;
        fastcgi_param DOCUMENT_ROOT \$realpath_root;
    }

    location ~ /\.(?!well-known) {
        deny all;
    }
}
NGINX
ln -sf /etc/nginx/sites-available/sia-og /etc/nginx/sites-enabled/sia-og
rm -f /etc/nginx/sites-enabled/default
nginx -t
systemctl reload nginx

# ---- 8. Cola de correos como servicio --------------------------------------------------------------------------
paso "Servicio de la cola (sia-og-queue)"
cat > /etc/systemd/system/sia-og-queue.service <<UNIT
[Unit]
Description=SIA-OG - cola de correos (php artisan queue:work)
After=network.target postgresql.service

[Service]
User=www-data
Group=www-data
WorkingDirectory=${BACKEND}
ExecStart=${PHP_BIN} artisan queue:work --tries=3 --backoff=30 --max-time=3600 --memory=128
Restart=always
RestartSec=5

[Install]
WantedBy=multi-user.target
UNIT
systemctl daemon-reload
systemctl enable sia-og-queue
systemctl restart sia-og-queue

# ---- 9. Firewall ------------------------------------------------------------------------------------------------
paso "Firewall (SSH, HTTP, HTTPS)"
ufw allow OpenSSH
ufw allow 'Nginx Full'
ufw --force enable

# ---- 10. HTTPS --------------------------------------------------------------------------------------------------
paso "Certificado HTTPS (Let's Encrypt) para ${DOMINIO}"
if [[ -n "$CORREO_CERTBOT" ]]; then
  CERTBOT_CORREO=(-m "$CORREO_CERTBOT")
else
  CERTBOT_CORREO=(--register-unsafely-without-email)
fi
certbot --nginx -d "$DOMINIO" --non-interactive --agree-tos --redirect "${CERTBOT_CORREO[@]}"

# ---- 11. Copias diarias -----------------------------------------------------------------------------------------
paso "Copia diaria de la base de datos y los soportes (se guardan 14 días)"
cat > /etc/cron.daily/sia-og-backup <<CRON
#!/bin/sh
set -e
DEST=/var/backups/sia-og
mkdir -p "\$DEST"
chmod 700 "\$DEST"
runuser -u postgres -- pg_dump -Fc ${DB_NAME} > "\$DEST/sia_og-\$(date +%F).dump"
if [ -d ${BACKEND}/storage/app/private/solicitudes ]; then
  tar -czf "\$DEST/soportes-\$(date +%F).tar.gz" -C ${BACKEND}/storage/app/private solicitudes
fi
find "\$DEST" -type f -mtime +14 -delete
CRON
chmod 755 /etc/cron.daily/sia-og-backup

# ---- 12. Comprobación -------------------------------------------------------------------------------------------
paso "Comprobación"
sleep 2
curl -fsS "https://${DOMINIO}/api/convocatoria" && echo
systemctl is-active --quiet sia-og-queue && echo "Cola de correos: activa"

cat <<FIN

Listo.
  API:               https://${DOMINIO}/api
  Frontend (CORS):   $(grep '^CORS_ALLOWED_ORIGINS=' "$BACKEND/.env" | cut -d= -f2-)
  Correos (modo log): ${BACKEND}/storage/logs/correos.log
  Errores:           ${BACKEND}/storage/logs/laravel-*.log
  Copias:            /var/backups/sia-og (diarias)
  Contraseña de la BD: ${DB_PASS_FILE} (solo root)

En Vercel: VITE_API_BASE_URL=https://${DOMINIO}/api y VITE_USE_MOCK_DATA=false (y volver a desplegar).
FIN
