#!/bin/bash
set -e

# 1. Fix permissions for the web server (Apache runs as www-data)
# This ensures file sessions, cache, and logs are writable.
chown -R www-data:www-data storage bootstrap/cache
chmod -R 775 storage bootstrap/cache

# 2. Run migrations
php artisan migrate --force

# 3. Run seeder if explicitly requested by Render env var
if [ "$RUN_SEED" = "true" ]; then 
    php artisan db:seed --force
fi

# 4. Cache config and views for performance
php artisan config:cache
php artisan view:cache

# Note: route:cache is omitted because your web.php has closures.
# If you fix the closures later, you can add `php artisan route:cache` here.

# 5. Start Apache
exec apache2-foreground