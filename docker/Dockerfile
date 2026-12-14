FROM php:8.4-fpm-alpine

RUN apk add --no-cache postgresql-dev oniguruma-dev \
    && docker-php-ext-install pdo pdo_pgsql mbstring bcmath opcache

WORKDIR /var/www/html
