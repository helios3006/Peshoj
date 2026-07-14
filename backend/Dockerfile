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
    libicu-dev \
    && docker-php-ext-install pdo_mysql gd zip pcntl intl

# 3.5. Install Xdebug for development
# RUN pecl install xdebug \
#     && docker-php-ext-enable xdebug

# # Configure Xdebug
# RUN echo "xdebug.mode=develop,debug" >> /usr/local/etc/php/conf.d/docker-php-ext-xdebug.ini \
#     && echo "xdebug.start_with_request=yes" >> /usr/local/etc/php/conf.d/docker-php-ext-xdebug.ini \
#     && echo "xdebug.client_host=10.10.5.134" >> /usr/local/etc/php/conf.d/docker-php-ext-xdebug.ini \
#     && echo "xdebug.client_port=9003" >> /usr/local/etc/php/conf.d/docker-php-ext-xdebug.ini \
#     && echo "xdebug.discover_client_host=true" >> /usr/local/etc/php/conf.d/docker-php-ext-xdebug.ini \
#     && echo "xdebug.log=/tmp/xdebug.log" >> /usr/local/etc/php/conf.d/docker-php-ext-xdebug.ini \
#     && echo "xdebug.log_level=7" >> /usr/local/etc/php/conf.d/docker-php-ext-xdebug.ini \
#     && echo "xdebug.idekey=VSCODE" >> /usr/local/etc/php/conf.d/docker-php-ext-xdebug.ini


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