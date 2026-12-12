#!/bin/bash
set -e

# 1. Fix permissions for the web server
chown -R www-data:www-data storage bootstrap/cache
chmod -R 775 storage bootstrap/cache

# 2. Run migrations
php artisan migrate --force

# 3. Run seeder ONLY if RUN_SEED is explicitly set to "true"
# (Using ${RUN_SEED:-false} ensures it defaults to false if unset)
if [ "${RUN_SEED:-false}" = "true" ]; then 
    php artisan db:seed --force
fi

# 4. Cache for performance
php artisan config:cache
php artisan view:cache

# 5. Start Apache
exec apache2-foreground