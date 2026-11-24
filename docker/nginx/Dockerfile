# Web server image for PINTER SMKPO: Nginx serving public/ and forwarding PHP
# requests to the "app" service (PHP-FPM). Built from the project root:
#   docker build -f docker/nginx/Dockerfile .
# Holds only static files and the Nginx config: no .env, no vendor/, no storage data.

# 1.30.7+ is required: the 18 Nov 2026 advisories fix CVE-2026-123007 and
# CVE-2026-123633 (HTTP/2), CVE-2026-123634 (DNS resolver) and CVE-2026-113425
# (mail proxy). None of those code paths is reachable from this image as it
# stands -- it enables neither HTTP/2 nor QUIC, declares no resolver and no
# mail block, and the host Nginx terminates TLS and forwards plain HTTP/1.1.
# The version is raised anyway, because that safety rests on configuration a
# later change could undo without anyone connecting it to these advisories.
FROM nginx:1.30.7-alpine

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
