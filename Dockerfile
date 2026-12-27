FROM php:8.3-apache

# System dependencies & PHP extensions for Laravel 13 + TiDB Cloud (TLS MySQL)
RUN apt-get update && apt-get install -y --no-install-recommends \
    git \
    unzip \
    libzip-dev \
    libonig-dev \
    ca-certificates \
    && docker-php-ext-install pdo_mysql mbstring zip bcmath opcache \
    && update-ca-certificates \
    && rm -rf /var/lib/apt/lists/*

# Enable Apache mod_rewrite, set DocumentRoot to Laravel /public, and configure non-root port 7860
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN a2enmod rewrite headers \
    && sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf \
    && sed -ri -e 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf \
    && sed -ri -e 's/Listen 80/Listen 7860/g' /etc/apache2/ports.conf \
    && sed -ri -e 's/<VirtualHost \*:80>/<VirtualHost *:7860>/g' /etc/apache2/sites-available/000-default.conf \
    && echo "PidFile /tmp/apache2.pid" >> /etc/apache2/apache2.conf \
    && echo "ServerName localhost" >> /etc/apache2/apache2.conf

# Install Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Install PHP dependencies first (better Docker layer caching)
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-scripts

# Copy application source
COPY . .

# Finish Composer autoload & ensure non-root writable directories (Hugging Face Spaces runs as UID 1000)
RUN composer dump-autoload --optimize --no-dev \
    && mkdir -p storage/framework/sessions storage/framework/views storage/framework/cache storage/logs bootstrap/cache /var/run/apache2 /var/lock/apache2 /var/log/apache2 \
    && chmod -R 777 storage bootstrap/cache /var/run/apache2 /var/lock/apache2 /var/log/apache2 \
    && sed -i 's/\r$//' docker/start.sh \
    && chmod +x docker/start.sh

EXPOSE 7860

CMD ["./docker/start.sh"]
