# Imagen del backend de SIA-OG para Render (o cualquier servicio con Docker).
# Contexto de compilación: la carpeta backend/.  Apache + PHP 8.5 (las dependencias exigen PHP >= 8.4.1).
FROM php:8.5-apache

ENV COMPOSER_ALLOW_SUPERUSER=1

# Extensiones de PHP (pdo_pgsql para PostgreSQL/Neon) y unzip para Composer.
COPY --from=mlocati/php-extension-installer /usr/bin/install-php-extensions /usr/local/bin/
RUN install-php-extensions pdo_pgsql intl zip bcmath opcache \
    && apt-get update && apt-get install -y --no-install-recommends unzip \
    && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Apache: escucha en el puerto que indique Render (variable PORT), sirve backend/public y pocos procesos (512 MB).
RUN a2enmod rewrite headers \
    && echo 'Listen ${PORT}' > /etc/apache2/ports.conf
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
COPY docker/mpm_prefork.conf /etc/apache2/mods-available/mpm_prefork.conf
COPY docker/php.ini /usr/local/etc/php/conf.d/zz-sia-og.ini

WORKDIR /var/www/html

# Primero las dependencias (se reutilizan entre compilaciones si composer.lock no cambia).
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --no-progress

COPY . .
RUN composer dump-autoload --optimize --no-dev --no-interaction \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod +x docker/start.sh

ENV PORT=10000
EXPOSE 10000
CMD ["docker/start.sh"]
