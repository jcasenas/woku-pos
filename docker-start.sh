#!/bin/bash
php artisan migrate --force
if [ "$RUN_SEED" = "true" ]; then php artisan db:seed --force; fi
php artisan config:cache
exec apache2-foreground