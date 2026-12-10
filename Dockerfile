# Multi-stage build for AwanaPOS Laravel app
FROM php:8.4-fpm-alpine AS php-base

# Install system dependencies
RUN apk add --no-cache \
    build-base \
    sqlite \
    libpq-dev \
    nodejs \
    npm \
    git \
    curl

# Install PHP extensions
RUN docker-php-ext-install pdo pdo_pgsql pdo_sqlite xml

# Set working directory
WORKDIR /app

# Copy PHP dependencies
COPY composer.lock composer.json ./

# Install Composer
RUN curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/bin --filename=composer

# Install PHP dependencies (without dev packages for smaller image)
RUN composer install --no-dev --no-scripts --optimize-autoloader

# Copy application code
COPY . .

# Run Composer post-autoload scripts
RUN composer run-script post-autoload-dump

# Install npm dependencies and build assets
RUN npm install && npm run build

# Clean up node_modules to reduce image size
RUN rm -rf node_modules

# Set proper permissions
RUN chown -R www-data:www-data /app && \
    mkdir -p storage/logs storage/framework/cache storage/framework/sessions storage/framework/views && \
    chown -R www-data:www-data storage bootstrap/cache

# Production environment settings
ENV APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr \
    LOG_LEVEL=info

# Expose port 8080 for Cloud Run
EXPOSE 8080

# Health check
HEALTHCHECK --interval=30s --timeout=10s --start-period=5s --retries=3 \
    CMD php -r "file_get_contents('http://localhost:8080/') or exit(1);" || exit 1

# Run PHP built-in server on 8080 (Cloud Run requirement)
USER www-data
CMD ["php", "-S", "0.0.0.0:8080", "-t", "public"]
