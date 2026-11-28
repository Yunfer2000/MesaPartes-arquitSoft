# Sprint 3 · Imagen de producción del sistema Mesa de Partes Virtual
# Servidor web real (Apache + PHP 8.4 con OPcache) en lugar de "php artisan serve".

# --- Etapa 1: dependencias de PHP (sin las de desarrollo) ---
FROM composer:2 AS dependencias
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --no-progress --ignore-platform-reqs
COPY . .
RUN composer dump-autoload --optimize --no-dev --no-scripts

# --- Etapa 2: imagen final ---
FROM php:8.4-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends libzip-dev libpng-dev libjpeg62-turbo-dev libfreetype6-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql zip gd opcache \
    && a2enmod rewrite headers \
    && apt-get clean

COPY docker/php.ini /usr/local/etc/php/conf.d/zz-mesa-partes.ini
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
COPY docker/entrypoint.sh /usr/local/bin/iniciar
RUN sed -i "s/\r$//" /usr/local/bin/iniciar && chmod +x /usr/local/bin/iniciar

WORKDIR /var/www/html
COPY --from=dependencias /app /var/www/html
RUN php artisan package:discover --ansi \
    && chown -R www-data:www-data storage bootstrap/cache

ENV APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr \
    PORT=8080
EXPOSE 8080

ENTRYPOINT ["iniciar"]
