# Application image for PINTER SMKPO (Laravel 8, PHP 8.3).
#
# Never baked into the image (provided at runtime instead):
#   - .env (secrets): mounted read-only, see docker-compose.yml
#   - storage/ (uploads, sessions, logs): bind-mounted from the host
# Both are excluded from the build context by .dockerignore.

FROM composer:2.10.3 AS composer

FROM php:8.3.35-fpm-trixie

# System libraries needed to compile the PHP extensions below.
RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        git \
        curl \
        zip \
        unzip \
        libpng-dev \
        libzip-dev \
        libpq-dev \
    && rm -rf /var/lib/apt/lists/*

# pdo, mbstring, curl, dom and xml are already built into the official PHP image.
RUN docker-php-ext-install -j"$(nproc)" pdo_mysql pdo_pgsql exif pcntl bcmath gd zip

# Upload limits follow the largest validation rule in the app (content files: max 50000 KB).
# expose_php=Off hides the PHP version from response headers.
RUN { \
        echo 'upload_max_filesize = 64M'; \
        echo 'post_max_size = 64M'; \
        echo 'memory_limit = 256M'; \
        echo 'expose_php = Off'; \
    } > /usr/local/etc/php/conf.d/zz-pinter-smkpo.ini

COPY --from=composer /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Install dependencies first: this layer stays cached while only app code changes.
# Debugbar is registered explicitly in config/app.php, so dev dependencies are required.
COPY composer.json composer.lock ./
RUN composer install --no-interaction --prefer-dist --no-progress --no-scripts --no-autoloader

COPY app/ app/
COPY bootstrap/ bootstrap/
COPY config/ config/
COPY database/ database/
COPY public/ public/
COPY resources/ resources/
COPY routes/ routes/
COPY storage/ storage/
COPY .editorconfig artisan server.php ./

# Runtime folders (excluded from the build context) and a relative public/storage
# symlink, so uploads resolve to whatever storage/ is mounted at runtime.
RUN mkdir -p storage/app/public storage/framework/cache/data \
        storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && ln -sfn ../storage/app/public public/storage \
    && composer dump-autoload --optimize --no-interaction \
    && chown -R www-data:www-data /var/www/html \
    && chmod -R 755 /var/www/html/storage \
    && chmod -R a+rwX /var/www/html/bootstrap/cache

# Lets ./build.sh clean up old images of this project only (kept last to preserve layer cache).
LABEL org.opencontainers.image.title="pinter-smkpo"

EXPOSE 80

# server.php routes every non-file request to public/index.php (same as `php artisan serve`).
CMD ["php", "-S", "0.0.0.0:80", "-t", "public", "server.php"]
