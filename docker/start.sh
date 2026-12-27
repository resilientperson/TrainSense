#!/usr/bin/env bash
set -euo pipefail

# Clear stale caches
php artisan config:clear
php artisan route:clear
php artisan view:clear

# Run database migrations safely
php artisan migrate --force

# Optional one-time initial sample account seed (controlled via env var)
if [ "${SEED_INITIAL_DATA:-false}" = "true" ]; then
  php artisan db:seed --force || true
fi

# Warm production caches
php artisan config:cache
php artisan route:cache
php artisan view:cache

exec apache2-foreground
