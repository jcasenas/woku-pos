FROM node:20 AS assets
WORKDIR /app
COPY . .
RUN npm ci && npm run build

FROM php:8.4-apache

# 1. Install system dependencies, PHP extensions, Apache configuration, 
# and dos2unix (to fix Windows line endings on the startup script).
RUN apt-get update && apt-get install -y \
    git unzip libzip-dev libpng-dev libjpeg-dev libfreetype6-dev dos2unix \
 && docker-php-ext-configure gd --with-jpeg --with-freetype \
 && docker-php-ext-install pdo_mysql zip gd bcmath \
 && a2enmod rewrite \
 && sed -i 's/80/10000/' /etc/apache2/ports.conf /etc/apache2/sites-available/000-default.conf \
 && sed -i 's#/var/www/html#/var/www/html/public#' /etc/apache2/sites-available/000-default.conf \
 && rm -rf /var/lib/apt/lists/*

# 2. Install Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
COPY . .
COPY --from=assets /app/public/build public/build

# 3. Create storage directories FIRST so Laravel's package discovery doesn't fail
RUN mkdir -p storage/framework/views storage/framework/cache storage/framework/sessions storage/logs bootstrap/cache \
 && chown -R www-data:www-data storage bootstrap/cache

# 4. Now run composer install safely
RUN composer install --no-dev --optimize-autoloader --no-interaction

# 5. Fix line endings on the startup script and make it executable
RUN dos2unix docker-start.sh \
 && chmod +x docker-start.sh

EXPOSE 10000
CMD ["./docker-start.sh"]