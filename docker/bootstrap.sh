#!/bin/sh

if [ "$DB_CONNECTION" = "pgsql" ]; then
    DB_DEFAULT_PORT=5432
else
    DB_DEFAULT_PORT=3306
fi

echo "Waiting for the database at $DB_HOST:${DB_PORT:-$DB_DEFAULT_PORT}"
wait-for "$DB_HOST:${DB_PORT:-$DB_DEFAULT_PORT}" -t 60 -q -- echo OK

php artisan migrate --force
php artisan optimize
php artisan storage:link

exec php-fpm
