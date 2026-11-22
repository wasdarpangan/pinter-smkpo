# Web server image for PINTER SMKPO: Nginx serving public/ and forwarding PHP
# requests to the "app" service (PHP-FPM). Built from the project root:
#   docker build -f docker/nginx/Dockerfile .
# Holds only static files and the Nginx config: no .env, no vendor/, no storage data.

FROM nginx:1.30.6-alpine

RUN apk upgrade --no-cache \
    && rm -f /etc/nginx/conf.d/default.conf

COPY docker/nginx/default.conf /etc/nginx/conf.d/pinter-smkpo.conf
COPY public/ /var/www/html/public/

# Uploaded files are bind-mounted (read-only) at storage/app/public at runtime.
RUN mkdir -p /var/www/html/storage/app/public \
    && rm -rf /var/www/html/public/storage \
    && ln -sfn ../storage/app/public /var/www/html/public/storage \
    && rm -f /var/www/html/public/.htaccess

LABEL org.opencontainers.image.title="pinter-smkpo"

EXPOSE 8080
