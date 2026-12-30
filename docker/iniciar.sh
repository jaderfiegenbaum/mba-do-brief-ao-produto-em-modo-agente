#!/bin/sh
set -e

php artisan migrate --force
php artisan db:seed --force

exec frankenphp run --config /etc/frankenphp/Caddyfile --adapter caddyfile
