#!/usr/bin/env bash
# Runs ON THE VPS, started by .github/workflows/deploy_staging.yml over SSH.
#
#   server-deploy.sh deploy TAG     Start the images CI just loaded.
#   server-deploy.sh rollback TAG   Start an older tag that is still on disk.
#   server-deploy.sh stop           Stop the containers, keep everything else.
#   server-deploy.sh start          Start the stopped containers again.
#   server-deploy.sh status         Show what is running.
#
# stop/start deliberately use `docker compose stop|start`, not `down|up`: the
# containers, the network, the images and the volumes all stay in place, so
# starting again takes seconds instead of a full rebuild. While the stack is
# stopped the host Nginx serves its maintenance page (503).
#
# The workflow copies docker-compose.yml, docker-compose.staging.yml, .env and
# this script into DEPLOY_PATH, streams the images in with `docker load`, and
# then calls this script. Nothing is built here: the VPS has no source tree.
#
# Required environment:
#   APP_PORT   loopback port the host Nginx forwards to (must match the port in
#              the host site config; a mismatch serves 502 to every visitor)
# Optional:
#   KEEP_IMAGES  how many old image tags to keep (default 5)
#
# storage/ is a bind mount to ./storage on the host and is never touched here.
# Uploaded files must survive every deploy, including a failed one.
set -euo pipefail

die() { printf 'ERROR: %s\n' "$*" >&2; exit 1; }
info() { printf '==> %s\n' "$*"; }

mode="${1:-}"
tag="${2:-}"
case "$mode" in
    deploy|rollback)
        [ -n "$tag" ] || die "usage: server-deploy.sh $mode TAG"
        printf '%s' "$tag" | grep -Eq '^[A-Za-z0-9_][A-Za-z0-9_.-]{0,127}$' \
            || die "invalid tag: $tag"
        ;;
    stop|start|status) ;;
    *) die "usage: server-deploy.sh deploy|rollback TAG | stop | start | status" ;;
esac

cd "$(dirname "$(readlink -f "$0")")"
[ -f docker-compose.yml ] || die "docker-compose.yml not found in $PWD."
[ -f docker-compose.staging.yml ] || die "docker-compose.staging.yml not found in $PWD."
[ -f .env ] || die ".env not found in $PWD (the workflow should have copied it)."

# APP_PORT only has to be right when containers are created. stop/start/status
# act on containers that already exist, matched by project and service name,
# so a default keeps those usable without the caller having to know the port.
app_port="${APP_PORT:-8081}"
printf '%s' "$app_port" | grep -Eq '^[0-9]{2,5}$' || die "APP_PORT must be a port number."
case "$mode" in deploy|rollback) [ -n "${APP_PORT:-}" ] || die "APP_PORT is required for $mode." ;; esac
keep_images="${KEEP_IMAGES:-5}"

# The tag currently serving traffic. Also the rollback target for a failed
# deploy, and the value Compose needs to resolve the overlay for stop/start.
previous_tag() {
    local image
    image="$(docker inspect --format '{{.Config.Image}}' pinter-smkpo-web 2>/dev/null || true)"
    printf '%s' "${image##*:}"
}

# The containers run as this uid:gid, so files they write into storage/ stay
# owned by the deploy user on the host and remain readable after a redeploy.
HOST_UID="$(id -u)"
HOST_GID="$(id -g)"
# docker-compose.staging.yml refuses to load without IMAGE_TAG. For stop/start
# the value is read back from the container that is already there, so these
# modes work without the caller knowing which tag is deployed.
IMAGE_TAG="$tag"
[ -n "$IMAGE_TAG" ] || IMAGE_TAG="$(previous_tag)"
[ -n "$IMAGE_TAG" ] || IMAGE_TAG="none"
FORWARD_REDIS_PORT="${FORWARD_REDIS_PORT:-6379}"
export HOST_UID HOST_GID IMAGE_TAG FORWARD_REDIS_PORT APP_PORT

compose() {
    # --env-file /dev/null: Compose must not parse .env, which holds the
    # application secrets. Every variable Compose needs is exported above.
    docker compose --env-file /dev/null \
        -f docker-compose.yml -f docker-compose.staging.yml "$@"
}

# Redis reads its password from this file only, so it never sees the rest of
# .env. Mirrors write_redis_password_secret() in scripts/common.sh, which is a
# developer-machine script and is not shipped to the server.
write_redis_secret() {
    local value
    value="$(sed -n 's/^[[:space:]]*REDIS_PASSWORD=//p' .env | head -1 | sed -e 's/^"\(.*\)"$/\1/' -e "s/^'\(.*\)'\$/\1/")"
    [ "$value" = "null" ] && value=""
    (
        umask 077
        mkdir -p .secrets
        chmod 700 .secrets
        printf '%s' "$value" > .secrets/redis_password.tmp
        mv -f .secrets/redis_password.tmp .secrets/redis_password
    )
}

verify_images_present() {
    local missing=""
    docker image inspect "pinter-smkpo:$tag" >/dev/null 2>&1 || missing="$missing pinter-smkpo:$tag"
    docker image inspect "pinter-smkpo-web:$tag" >/dev/null 2>&1 || missing="$missing pinter-smkpo-web:$tag"
    [ -z "$missing" ] || die "image(s) not on this host:$missing"
}

wait_until_serving() {
    local elapsed=0 status
    while [ "$elapsed" -lt 120 ]; do
        status="$(curl -s -o /dev/null -w '%{http_code}' --max-time 5 "http://127.0.0.1:$app_port/" || true)"
        # Any answer the application itself produced means PHP-FPM, the config
        # and the database connection all came up. A redirect counts: the app
        # sends one when it wants the visitor to log in.
        case "$status" in
            200|301|302|303|307|308) info "application answers with HTTP $status"; return 0 ;;
        esac
        sleep 3
        elapsed=$((elapsed + 3))
    done
    printf 'last status: %s\n' "${status:-none}" >&2
    return 1
}

start_stack() {
    write_redis_secret
    compose up -d --remove-orphans redis
    compose up -d --no-deps app
    compose up -d --no-deps web
}

# storage/ is a bind mount from the host, so the fonts the image carries at
# /var/www/html/storage/fonts are hidden behind it. The image therefore ships a
# second copy at /usr/local/share/pinter-smkpo/fonts, which the mount does not
# cover, and it is copied in here on every deploy.
#
# Without this, dompdf renders certificates with a fallback face or fails
# outright -- and only when a participant finishes a course, long after the
# deploy looked successful.
#
# Idempotent: same-named files are replaced (they are versioned assets), and
# anything else in storage/fonts, such as dompdf's own .ufm cache, is left
# alone.
seed_fonts() {
    local src=/usr/local/share/pinter-smkpo/fonts
    local dst=/var/www/html/storage/fonts
    if ! compose exec -T app sh -c "[ -d '$src' ]" 2>/dev/null; then
        info "Image carries no bundled fonts; leaving storage/fonts as it is"
        return 0
    fi
    compose exec -T app sh -c "mkdir -p '$dst' && cp -r '$src'/. '$dst'/" \
        || { printf 'Could not seed the certificate fonts into storage/fonts.\n' >&2; return 1; }
    local n
    n="$(compose exec -T app sh -c "find '$dst' -name '*.ttf' | wc -l" 2>/dev/null | tr -d '\r[:space:]')"
    info "Certificate fonts in storage/fonts: ${n:-?} .ttf"
}

show_status() {
    printf 'Deployed tag : %s\n' "$IMAGE_TAG"
    compose ps --format 'table {{.Name}}\t{{.State}}\t{{.Status}}' 2>/dev/null || compose ps
    local status
    status="$(curl -s -o /dev/null -w '%{http_code}' --max-time 5 "http://127.0.0.1:$app_port/" || true)"
    case "$status" in
        000|"") printf 'Local probe  : no answer on 127.0.0.1:%s (stopped, or still starting)\n' "$app_port" ;;
        *)      printf 'Local probe  : HTTP %s on 127.0.0.1:%s\n' "$status" "$app_port" ;;
    esac
}

case "$mode" in
    status)
        show_status
        exit 0
        ;;
    stop)
        [ "$IMAGE_TAG" != "none" ] || die "nothing to stop: no pinter-smkpo container exists."
        info "Stopping the stack (containers, network, images and storage are kept)"
        compose stop
        show_status
        info "Visitors now get the maintenance page. Start again with: server-deploy.sh start"
        exit 0
        ;;
    start)
        [ "$IMAGE_TAG" != "none" ] || die "nothing to start: no pinter-smkpo container exists. Run a deploy instead."
        info "Starting the stack ($IMAGE_TAG)"
        compose start
        if wait_until_serving; then
            show_status
            info "Back up"
            exit 0
        fi
        compose logs --tail 40 app >&2 || true
        die "the stack did not come back up."
        ;;
esac

if [ "$mode" = "rollback" ]; then
    verify_images_present
    info "Rolling back to $tag"
    start_stack
    wait_until_serving || die "rollback to $tag did not come up."
    info "Rollback to $tag is live"
    exit 0
fi

verify_images_present
rollback_tag="$(previous_tag)"
if [ -n "$rollback_tag" ]; then
    info "Current tag (rollback target): $rollback_tag"
else
    info "First deploy: no rollback target"
fi

info "Starting $tag"
start_stack

if ! wait_until_serving; then
    printf 'Recent app log:\n' >&2
    compose logs --tail 40 app >&2 || true
    if [ -n "$rollback_tag" ] && [ "$rollback_tag" != "$tag" ]; then
        info "Deploy failed; rolling back to $rollback_tag"
        IMAGE_TAG="$rollback_tag" compose up -d --no-deps app web || true
        if wait_until_serving; then
            info "Rolled back to $rollback_tag"
        else
            printf 'Rollback did not come up either. The site is DOWN.\n' >&2
        fi
    fi
    die "deploy of $tag failed."
fi

seed_fonts || die "font seeding failed for $tag."

# Migrations run after the stack is serving, so a failure here leaves a working
# application rather than a half-started one. They are applied once per file:
# a deploy with no new migration files changes nothing.
info "Running migrations"
if ! compose exec -T app php artisan migrate --force --no-ansi; then
    printf 'Migration failed. The previous release is NOT restored automatically: a\n' >&2
    printf 'partially applied migration must be inspected before anything else runs.\n' >&2
    die "migrate --force failed for $tag."
fi

info "Rebuilding caches"
compose exec -T app php artisan config:cache --no-ansi
compose exec -T app php artisan view:cache --no-ansi

# route:cache boleh gagal tanpa membatalkan deploy -- aplikasi tetap melayani
# tanpa cache route, hanya lebih lambat. Yang TIDAK boleh adalah kegagalannya
# lewat tanpa terbaca: sebelumnya baris ini berakhir '|| true', sehingga deploy
# melaporkan sukses sementara produksi berjalan tanpa cache route sama sekali.
# Penyebab tersering adalah dua route berbagi satu nama, dan itu cacat kode yang
# hanya ketahuan di sini.
if ! compose exec -T app php artisan route:cache --no-ansi; then
    printf '\n' >&2
    printf 'PERINGATAN: route:cache GAGAL.\n' >&2
    printf 'Deploy diteruskan -- aplikasi tetap melayani, tetapi TANPA cache route.\n' >&2
    printf 'Periksa pesan di atas; penyebab tersering adalah dua route dengan nama\n' >&2
    printf 'yang sama di routes/. Perbaiki lalu deploy ulang.\n\n' >&2
fi

wait_until_serving || die "application stopped answering after the caches were rebuilt."

# Keep a few older tags so a rollback has somewhere to go, and remove the rest
# so the disk does not fill up with every release ever deployed.
info "Pruning images, keeping the newest $keep_images tags"
for repo in pinter-smkpo pinter-smkpo-web; do
    docker images "$repo" --format '{{.Tag}}\t{{.CreatedAt}}' \
        | sort -k2 -r | tail -n +"$((keep_images + 1))" | cut -f1 \
        | while read -r old; do
            [ -n "$old" ] && [ "$old" != "$tag" ] && [ "$old" != "local" ] || continue
            docker rmi "$repo:$old" >/dev/null 2>&1 || true
        done
done

info "Done: $tag is live on 127.0.0.1:$app_port"
