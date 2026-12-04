#!/usr/bin/env bash
# Actualiza el backend de SIA-OG en el servidor con lo último de la rama (por defecto Main).
# Uso: sudo bash /var/www/sia-og/deploy/actualizar.sh        (o: sudo RAMA=feature/demo bash ...)
set -euo pipefail

RAMA="${RAMA:-Main}"
PHP_VERSION="${PHP_VERSION:-8.5}"
APP_DIR=/var/www/sia-og
BACKEND="$APP_DIR/backend"
PHP_BIN="/usr/bin/php${PHP_VERSION}"

[[ $EUID -eq 0 ]] || { echo "Ejecuta el script con sudo."; exit 1; }
artisan() { sudo -u www-data "$PHP_BIN" "$BACKEND/artisan" "$@"; }

git -C "$APP_DIR" fetch --prune origin
git -C "$APP_DIR" checkout -B "$RAMA" "origin/$RAMA"

cd "$BACKEND"
COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --optimize-autoloader --no-interaction --no-progress
chown -R www-data:www-data storage bootstrap/cache

artisan down --retry=15 || true
artisan migrate --force
artisan optimize
artisan up

systemctl reload "php${PHP_VERSION}-fpm"
systemctl restart sia-og-queue
echo "Actualizado a $(git -C "$APP_DIR" log -1 --format='%h %s')"
