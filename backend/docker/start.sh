#!/usr/bin/env bash
# Arranque del contenedor: configuración en caché, migraciones, datos de demostración (solo si la base está vacía)
# y Apache. Render no ofrece consola en el plan gratuito, por eso todo se hace aquí.
set -euo pipefail
cd /var/www/html

export PORT="${PORT:-10000}"
: "${APP_KEY:?Falta la variable APP_KEY (genera una con: php artisan key:generate --show)}"

php artisan optimize

# Neon apaga la base tras unos minutos sin uso: puede tardar unos segundos en despertar.
for intento in 1 2 3 4 5; do
  if php artisan migrate --force; then break; fi
  [[ $intento -eq 5 ]] && { echo "No se pudo conectar con la base de datos."; exit 1; }
  echo "La base no responde; reintento en 5 s ($intento/5)…"; sleep 5
done

php artisan app:seed-demo

chown -R www-data:www-data storage bootstrap/cache
exec apache2-foreground
