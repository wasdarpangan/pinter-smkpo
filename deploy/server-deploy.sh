#!/usr/bin/env bash
# Runs ON THE VPS, started by .github/workflows/deploy_staging.yml over SSH.
#
#   server-deploy.sh deploy TAG     Start the images CI just loaded.
#   server-deploy.sh rollback TAG   Start an older tag that is still on disk.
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
    deploy|rollback) [ -n "$tag" ] || die "usage: server-deploy.sh $mode TAG" ;;
    *) die "usage: server-deploy.sh deploy|rollback TAG" ;;
esac
printf '%s' "$tag" | grep -Eq '^[A-Za-z0-9_][A-Za-z0-9_.-]{0,127}$' || die "invalid tag: $tag"

cd "$(dirname "$(readlink -f "$0")")"
[ -f docker-compose.yml ] || die "docker-compose.yml not found in $PWD."
[ -f docker-compose.staging.yml ] || die "docker-compose.staging.yml not found in $PWD."
[ -f .env ] || die ".env not found in $PWD (the workflow should have copied it)."

app_port="${APP_PORT:?APP_PORT is required}"
printf '%s' "$app_port" | grep -Eq '^[0-9]{2,5}$' || die "APP_PORT must be a port number."
keep_images="${KEEP_IMAGES:-5}"

# The containers run as this uid:gid, so files they write into storage/ stay
# owned by the deploy user on the host and remain readable after a redeploy.
HOST_UID="$(id -u)"
HOST_GID="$(id -g)"
IMAGE_TAG="$tag"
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

# The tag that is serving traffic right now, so a failed deploy can go back to
# it. Empty on the very first deploy.
previous_tag() {
    local image
    image="$(docker inspect --format '{{.Config.Image}}' pinter-smkpo-web 2>/dev/null || true)"
    printf '%s' "${image##*:}"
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
compose exec -T app php artisan route:cache --no-ansi || true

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
