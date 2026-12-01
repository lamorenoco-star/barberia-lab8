# syntax=docker/dockerfile:1
FROM php:8.3-cli AS build
WORKDIR /app
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip \
    && rm -rf /var/lib/apt/lists/*
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-scripts --no-autoloader --prefer-dist --no-progress
COPY . .
RUN composer dump-autoload --no-dev --no-interaction --no-scripts --optimize

FROM php:8.3-cli AS runtime
WORKDIR /app
RUN docker-php-ext-install pdo_mysql bcmath \
    && useradd --system --uid 1001 app
COPY . .
COPY --from=build /app/vendor ./vendor
RUN mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && php artisan package:discover --ansi \
    && chown -R app:app storage bootstrap/cache
USER app
ENV APP_ENV=local APP_DEBUG=false
EXPOSE 8080
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8080"]
