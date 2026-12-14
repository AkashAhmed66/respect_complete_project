#!/bin/sh
set -e

# Build the framework caches once per container start (config/routes/events never change at runtime).
php artisan config:cache
php artisan route:cache
php artisan event:cache

exec "$@"
