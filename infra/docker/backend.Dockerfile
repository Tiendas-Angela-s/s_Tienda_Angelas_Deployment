FROM php:8.4-cli-alpine

RUN apk add --no-cache \
    postgresql-dev \
    postgresql-client \
    git \
    unzip \
    libzip-dev \
    bash \
    tzdata

RUN docker-php-ext-install pdo pdo_pgsql zip

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
COPY backend/ /var/www/html/

RUN composer install --no-interaction --prefer-dist --optimize-autoloader

RUN mkdir -p /var/backups/tienda-angelas

EXPOSE 8000
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000"]
