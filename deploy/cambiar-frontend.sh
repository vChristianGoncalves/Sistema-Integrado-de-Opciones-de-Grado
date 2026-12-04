#!/usr/bin/env bash
# Cambia la dirección del frontend que acepta el backend (CORS) y a la que enlazan los correos.
# Uso: sudo bash /var/www/sia-og/deploy/cambiar-frontend.sh https://sia-og.vercel.app
set -euo pipefail

URL="${1:?Indica la dirección del frontend, p. ej. https://sia-og.vercel.app}"
URL="${URL%/}"
PHP_VERSION="${PHP_VERSION:-8.5}"
BACKEND=/var/www/sia-og/backend
ENV_FILE="$BACKEND/.env"

[[ $EUID -eq 0 ]] || { echo "Ejecuta el script con sudo."; exit 1; }
[[ "$URL" == https://* ]] || { echo "La dirección debe empezar por https://"; exit 1; }

for KEY in CORS_ALLOWED_ORIGINS FRONTEND_URL; do
  if grep -q "^${KEY}=" "$ENV_FILE"; then
    sed -i "s|^${KEY}=.*|${KEY}=${URL}|" "$ENV_FILE"
  else
    printf '%s=%s\n' "$KEY" "$URL" >> "$ENV_FILE"
  fi
done

# La configuración está en caché: hay que regenerarla y reiniciar la cola para que la lean.
sudo -u www-data "/usr/bin/php${PHP_VERSION}" "$BACKEND/artisan" optimize
systemctl reload "php${PHP_VERSION}-fpm"
systemctl restart sia-og-queue
echo "Frontend configurado: $URL"
