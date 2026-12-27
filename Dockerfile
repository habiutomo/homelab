FROM php:8.3-cli
RUN apt-get update && apt-get install -y git unzip libzip-dev libicu-dev nodejs npm && docker-php-ext-install pdo_mysql intl zip && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /var/www/html
CMD ["sh", "-c", "if [ ! -f .env ]; then cp .env.example .env; fi && composer install && npm install && npm run build && php artisan key:generate --force && php artisan migrate --seed --force && php artisan serve --host=0.0.0.0"]
