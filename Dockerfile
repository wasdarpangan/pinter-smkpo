# Application image for PINTER SMKPO (Laravel 13, PHP 8.4, PHP-FPM).
#
# Never baked into the image (provided at runtime instead):
#   - .env (secrets): mounted read-only, see docker-compose.yml
#   - storage/ (uploads, sessions, logs): bind-mounted from the host
# Both are excluded from the build context by .dockerignore.

FROM composer:2.10.3 AS composer

# 8.4.27+ is required: earlier 8.4 releases are vulnerable to CVE-2026-109618 and
# CVE-2026-109619 (unauthenticated RCE, fixed in the 21 Oct 2026 PHP releases).
FROM php:8.4.27-fpm-trixie

# System libraries needed to compile the PHP extensions below. "upgrade" pulls in
# Debian security fixes released after the base image was built.
RUN apt-get update \
    && apt-get upgrade -y \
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
# memory_limit 512M is set by the certificate PDF, not by ordinary pages: dompdf
# renders A4 landscape at dpi 300 (MasterDataController sets that at render time),
# a 3508x2480 canvas that it fills with a background image of the same size. One
# certificate measured a 238 MB peak, which left no usable headroom under 256M.
# This value multiplies by pm.max_children: see docker/php-fpm/zz-pinter-smkpo.conf
# for the pool's worst case before changing either number.
# expose_php=Off hides the PHP version from response headers.
# session.upload_progress MUST stay off: it is the PHP Security Team mitigation for
# CVE-2026-115560, which the 21 Oct 2026 releases do not fix (Canadian Centre for
# Cyber Security AL26-026, Update 1). The app never uses the feature (Laravel
# sessions are not native PHP sessions). Remove only after moving the image to a
# PHP release that fixes CVE-2026-115560.
RUN { \
        echo 'upload_max_filesize = 64M'; \
        echo 'post_max_size = 64M'; \
        echo 'memory_limit = 512M'; \
        echo 'expose_php = Off'; \
        echo 'session.upload_progress.enabled = 0'; \
        echo 'display_errors = Off'; \
        echo 'log_errors = On'; \
    } > /usr/local/etc/php/conf.d/zz-pinter-smkpo.ini

# PHP-FPM pool (unix socket, process limits) used behind Nginx in docker-compose.yml.
# /run/php-fpm holds the socket; docker-compose.yml mounts a volume there that is
# initialised from this directory (writable for the host user the app runs as).
COPY docker/php-fpm/zz-pinter-smkpo.conf /usr/local/etc/php-fpm.d/zz-pinter-smkpo.conf
RUN mkdir -p /run/php-fpm && chmod 0777 /run/php-fpm

COPY --from=composer /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Install dependencies first: this layer stays cached while only app code changes.
# Production image: no dev packages (Debugbar, Ignition, PHPUnit, Faker, ...).
# Debugbar is only registered through package auto-discovery when installed.
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --no-progress --no-scripts --no-autoloader

COPY app/ app/
COPY bootstrap/ bootstrap/
COPY config/ config/
COPY database/ database/
COPY public/ public/
COPY resources/ resources/
COPY routes/ routes/
COPY storage/ storage/
# Second copy of the certificate fonts, at a path the storage bind mount does
# NOT cover. At runtime docker-compose.yml mounts the host's storage/ over
# /var/www/html/storage, which hides everything the image holds there --
# including the fonts copied just above. deploy/server-deploy.sh copies them
# from here into the mounted storage/fonts on every deploy, so a fresh server
# (or one rebuilt after the emergency destroy) never needs them seeded by hand.
COPY storage/fonts/ /usr/local/share/pinter-smkpo/fonts/
COPY .editorconfig artisan server.php ./

# Runtime folders (excluded from the build context) and a relative public/storage
# symlink, so uploads resolve to whatever storage/ is mounted at runtime.
RUN mkdir -p storage/app/public storage/framework/cache/data \
        storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && ln -sfn ../storage/app/public public/storage \
    && composer dump-autoload --optimize --no-dev --no-interaction \
    && chown -R www-data:www-data /var/www/html \
    && chmod -R 755 /var/www/html/storage \
    && chmod -R a+rwX /var/www/html/bootstrap/cache

# Lets ./build.sh clean up old images of this project only (kept last to preserve layer cache).
LABEL org.opencontainers.image.title="pinter-smkpo"

EXPOSE 80

# Default command: PHP built-in server on port 80, kept for workflows that run this
# image on its own (build_stg_image.yml / deploy_stg_image.yml). server.php routes
# every non-file request to public/index.php (same as `php artisan serve`).
# docker-compose.yml overrides it with `php-fpm` behind Nginx (service "web"),
# which is the setup to use for production.
CMD ["php", "-S", "0.0.0.0:80", "-t", "public", "server.php"]
