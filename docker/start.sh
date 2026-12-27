#!/usr/bin/env bash
set -euo pipefail

PORT="${PORT:-10000}"

# Configure Apache to listen on Render's assigned $PORT
sed -ri "s/Listen 80/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

# Ensure writable directories
chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache

# Clear stale caches & warm production caches
php artisan config:clear
php artisan route:clear
php artisan view:clear

# Run database migrations safely
php artisan migrate --force

# Optional one-time initial sample account seed (controlled via env var)
if [ "${SEED_INITIAL_DATA:-false}" = "true" ]; then
  php artisan db:seed --force || true
fi

php artisan config:cache
php artisan route:cache
php artisan view:cache

exec apache2-foreground
