# --- Build stage for front-end assets ---
FROM node:20-alpine AS frontend
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY . .
RUN npm run build

# --- App image ---
FROM php:8.3-fpm-alpine

RUN apk add --no-cache \
        bash git curl unzip tzdata icu-dev libzip-dev sqlite sqlite-dev \
        oniguruma-dev autoconf g++ make libpng-dev \
    && docker-php-ext-install -j"$(nproc)" \
        intl pdo_sqlite zip mbstring bcmath opcache \
    && apk del autoconf g++ make

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY docker/php/php.ini /usr/local/etc/php/conf.d/skynet.ini

WORKDIR /var/www/html

# Copy app source
COPY . /var/www/html

# Install PHP deps
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader

# Copy pre-built front-end assets
COPY --from=frontend /app/public/build /var/www/html/public/build

# Ensure storage + bootstrap/cache writable
RUN mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs database \
    && chown -R www-data:www-data /var/www/html

USER www-data
EXPOSE 9000
CMD ["php-fpm"]
