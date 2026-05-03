#!/bin/bash

set -e

echo "Starting Mikha Roastery API..."

# Create storage directories
mkdir -p storage/framework/{sessions,views,cache,testing}
mkdir -p storage/logs
mkdir -p bootstrap/cache

# Set permissions
chmod -R 777 storage
chmod -R 777 bootstrap/cache

# Run migrations
echo "Running migrations..."
php artisan migrate --force --no-interaction

# Try seeding (ignore errors if already seeded)
echo "Running seeders..."
php artisan db:seed --force --no-interaction 2>/dev/null || true

# Cache config
echo "Caching config..."
php artisan config:cache
php artisan route:cache
php artisan view:cache

echo "Starting PHP-FPM..."
# Start PHP-FPM on port 9000
php-fpm -F &

# Wait for PHP-FPM
sleep 3

echo "Starting Nginx..."
exec nginx -g "daemon off;"
