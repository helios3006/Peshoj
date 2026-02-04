FROM dunglas/frankenphp

# 2. Set environment variables
ENV ASSET_TYPES="js,css,png,jpg,jpeg,gif,svg,ico,woff,woff2,ttf,otf"
WORKDIR /var/www/html

# 3. Install system dependencies (including Octane-friendly tools)
RUN apt-get update && apt-get install -y \
    git \
    unzip \
    libzip-dev \
    libpng-dev \
    && docker-php-ext-install pdo_mysql gd zip pcntl

# 4. Install Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# 5. Copy the code (ensure you have Octane installed via composer first)
COPY . .

# 6. Install dependencies (including dev dependencies for local development)
# Note: You should have run 'composer require laravel/octane' locally first
RUN composer install --optimize-autoloader

# 7. Set permissions for Laravel
RUN chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache

# 8. Expose the standard port
EXPOSE 8000

# 9. Use Octane + FrankenPHP to start the app
# The --port=8000 and --host=0.0.0.0 ensure it works inside the container
CMD ["php", "artisan", "octane:start", "--server=frankenphp", "--host=0.0.0.0", "--port=8000"]