FROM php:8.3-cli-alpine

RUN apk add --no-cache git unzip libpq-dev icu-dev \
    && docker-php-ext-install pdo_pgsql intl pcntl

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

COPY composer.json ./
RUN composer install --no-interaction --no-scripts --prefer-dist

COPY . .
RUN composer dump-autoload --optimize

EXPOSE 8080

CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8080"]
