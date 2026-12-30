FROM dunglas/frankenphp:1-php8.4

RUN install-php-extensions pdo_pgsql pcntl zip opcache
COPY docker/php.ini /usr/local/etc/php/conf.d/catraca.ini

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

COPY composer.json composer.lock ./
RUN composer install --no-interaction --no-scripts --no-autoloader --prefer-dist

COPY . .
RUN composer dump-autoload --optimize

CMD ["./docker/iniciar.sh"]
