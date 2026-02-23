# Use the VS Code Ubuntu-based base
FROM mcr.microsoft.com/devcontainers/base:ubuntu-22.04

# 1. Install PHP 8.5 (Matching your current FrankenPHP 8.5.3)
# Note: pcntl is built into the php-cli package on Ubuntu, so no separate install is needed.
RUN apt-get update && apt-get install -y software-properties-common \
    && add-apt-repository -y ppa:ondrej/php \
    && apt-get update && apt-get install -y \
    php8.5-cli \
    php8.5-curl \
    php8.5-mbstring \
    php8.5-xml \
    php8.5-zip \
    php8.5-mysql \
    php8.5-intl \
    php8.5-gd \
    unzip \
    git

# 2. Install Node.js 20 & Java 17 (Matching your Frontend setup)
RUN curl -fsSL https://deb.nodesource.com/setup_20.x | bash - \
    && apt-get install -y nodejs openjdk-17-jre

# 3. Install Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

WORKDIR /workspace

CMD ["sleep", "infinity"]