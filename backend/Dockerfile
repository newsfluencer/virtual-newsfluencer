# ---------- Stage 1: PHP dependencies ----------
FROM composer:2 AS vendor
WORKDIR /app

# Copy only these 2 files first: Docker caches this layer, so packages are
# only downloaded again when composer.json/lock change, not on every code change
COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --no-scripts \
    --no-autoloader \
    --prefer-dist \
    --no-interaction \
    --ignore-platform-reqs
# --no-dev: skip test/debug tools (Pest, Pint...) in production

# ---------- Stage 2: runtime ----------
FROM php:8.4-apache-bookworm

# PHP extensions Laravel + PostgreSQL need. pdo_pgsql = PostgreSQL driver
RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        libpq-dev \
        libicu-dev \
        libzip-dev \
    && docker-php-ext-install \
        pdo_pgsql \
        bcmath \
        pcntl \
        intl \
        zip \
        opcache \
    && rm -rf /var/lib/apt/lists/*

# Safer PHP defaults (no error output to visitors)
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

# Apache: serve Laravel's public/ folder on $PORT (default 8000).
# The port is only reachable on the Docker network, never on the host (FR-INF-08).
ENV PORT=8000 \
    APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN a2enmod rewrite headers \
    && sed -ri 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri 's!Listen 80!Listen ${PORT}!' /etc/apache2/ports.conf \
    && sed -ri 's!<VirtualHost \*:80>!<VirtualHost *:${PORT}>!' /etc/apache2/sites-available/000-default.conf \
    && printf '<Directory ${APACHE_DOCUMENT_ROOT}>\n    AllowOverride All\n</Directory>\n' \
        > /etc/apache2/conf-available/laravel.conf \
    && a2enconf laravel

WORKDIR /var/www/html

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY --from=vendor /app/vendor ./vendor
COPY . .

# Create the folders Git doesn't store (see backend/.gitignore) BEFORE
# dump-autoload: Laravel's package:discover needs bootstrap/cache to exist.
# Then give Apache (user www-data) write access.
RUN mkdir -p storage/app/public/articles storage/framework/cache storage/framework/sessions \
             storage/framework/views storage/logs bootstrap/cache \
    && composer dump-autoload --optimize --no-dev --classmap-authoritative \
    && chown -R www-data:www-data storage bootstrap/cache

COPY docker-entrypoint.sh /usr/local/bin/docker-entrypoint

# Remove Windows line endings (CRLF) so the script also works when edited on Windows
RUN sed -i 's/\r$//' /usr/local/bin/docker-entrypoint \
    && chmod +x /usr/local/bin/docker-entrypoint

EXPOSE 8000

# Laravel has a built-in /up route; Docker marks the container healthy when it answers
HEALTHCHECK --interval=30s --timeout=5s --start-period=30s --retries=3 \
  CMD curl -fs "http://127.0.0.1:${PORT}/up" || exit 1

ENTRYPOINT ["docker-entrypoint"]
CMD ["apache2-foreground"]
