#!/usr/bin/env bash
# Builds the Docker images and starts PINTER SMKPO with docker compose
# (Nginx -> PHP-FPM, plus Redis).
# Safe to run again while the stack is already running.
#
# - storage/ on this machine is mounted into the container (uploads persist
#   on the host and survive container restarts or rebuilds).
# - .env is mounted read-only at runtime; no secret is passed as a build
#   argument, baked into the image, or printed here.
# - Nginx (service web) is published on 127.0.0.1 at the port from APP_URL
#   (default 8000); PHP-FPM (service app) is only reachable inside Docker.
# - If DB_HOST in .env is localhost/127.0.0.1, the container is pointed to
#   host.docker.internal instead (inside a container, localhost is itself).
#
# Re-running while the stack is up:
# - the app and web containers are always recreated from the fresh images (so
#   code and .env changes are picked up); Redis keeps running with its data untouched.
# - if the app port is taken by something else (e.g. ./run.sh), it stops with
#   a clear message; if the Redis port is taken, Redis moves to a free port.
# - old images left behind by previous builds of this project are removed.
#
# Usage: ./build.sh [--no-cache] [--logs] [--yes] [--help]
#   --no-cache  rebuild every image layer from scratch
#   --logs      follow the application log after starting
#   --yes       remove conflicting containers named pinter-smkpo-* without asking
# Stop with ./stop.sh

set -euo pipefail

# shellcheck source=scripts/common.sh
source "$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)/scripts/common.sh"

BUILD_ARGUMENTS=""
FOLLOW_LOGS=0
ASSUME_YES=0
READINESS_TIMEOUT_SECONDS=60
APP_CONTAINER="pinter-smkpo-app"
WEB_CONTAINER="pinter-smkpo-web"
REDIS_CONTAINER="pinter-smkpo-redis"
DEFAULT_REDIS_PORT=6379
REDIS_PORT_SEARCH_LIMIT=20

for argument in "$@"; do
    case "$argument" in
        --no-cache) BUILD_ARGUMENTS="--no-cache" ;;
        --logs) FOLLOW_LOGS=1 ;;
        --yes|-y) ASSUME_YES=1 ;;
        --help|-h) print_script_header "$0"; exit 0 ;;
        *) print_script_header "$0"; fail "Unknown option: $argument" ;;
    esac
done

# --env-file /dev/null: compose must not parse .env (secrets); every variable it
# needs (HOST_UID, HOST_GID, APP_PORT, FORWARD_REDIS_PORT) is passed explicitly.
COMPOSE_FILE_ARGUMENTS="--env-file /dev/null -f docker-compose.yml"
TEMPORARY_DIRECTORY=""

# Removes the temporary compose override, if one was created.
cleanup_temporary_files() {
    [ -n "$TEMPORARY_DIRECTORY" ] && rm -rf "$TEMPORARY_DIRECTORY"
    return 0
}
trap cleanup_temporary_files EXIT

# Points the container to the host machine when the database runs on localhost.
# The override lives in a temporary folder outside the project and holds no secret.
use_host_database_override() {
    TEMPORARY_DIRECTORY="$(mktemp -d)"
    cat > "$TEMPORARY_DIRECTORY/compose.host-db.yml" <<'YAML'
services:
  app:
    environment:
      DB_HOST: host.docker.internal
YAML
    COMPOSE_FILE_ARGUMENTS="$COMPOSE_FILE_ARGUMENTS -f $TEMPORARY_DIRECTORY/compose.host-db.yml"
}

# Runs docker compose with the variables and files this script decides to pass.
compose() {
    # shellcheck disable=SC2086
    HOST_UID="$(id -u)" HOST_GID="$(id -g)" APP_PORT="$APP_PORT" FORWARD_REDIS_PORT="$REDIS_PORT" \
        $COMPOSE_COMMAND $COMPOSE_FILE_ARGUMENTS "$@"
}

# Returns success when the port is free or already published by this project.
is_port_available_for_project() {
    local port="$1" owner
    owner="$(docker_container_on_port "$port")"
    if [ -n "$owner" ]; then
        [ "${owner#*|}" = "$COMPOSE_PROJECT_NAME_VALUE" ]
        return
    fi
    ! is_port_in_use "$port"
}

# The app port must match APP_URL (Storage::url() links), so it is never changed silently.
ensure_app_port_available() {
    is_port_available_for_project "$APP_PORT" && return 0
    log_error "Port $APP_PORT (from APP_URL) is used by $(describe_port_owner "$APP_PORT")."
    fail "Stop it first (for ./run.sh press Ctrl+C in its terminal), or change the port in APP_URL."
}

# The app reaches Redis inside the Docker network (redis:6379); the host port is only for
# local tools, so a busy host port is resolved by picking the next free one.
choose_redis_port() {
    local preferred candidate attempt=0
    preferred="${FORWARD_REDIS_PORT:-$(read_env_value FORWARD_REDIS_PORT)}"
    preferred="${preferred:-$DEFAULT_REDIS_PORT}"
    candidate="$preferred"
    while [ "$attempt" -le "$REDIS_PORT_SEARCH_LIMIT" ]; do
        if is_port_available_for_project "$candidate"; then
            REDIS_PORT="$candidate"
            if [ "$candidate" != "$preferred" ]; then
                log_warn "Port $preferred is used by $(describe_port_owner "$preferred"); Redis will use $candidate."
            fi
            return 0
        fi
        candidate=$((candidate + 1))
        attempt=$((attempt + 1))
    done
    fail "No free port for Redis between $preferred and $candidate. Set FORWARD_REDIS_PORT to a free port."
}

# Containers use fixed names; one created outside this project would block `compose up`.
resolve_container_name_conflicts() {
    local container_name project
    for container_name in "$APP_CONTAINER" "$WEB_CONTAINER" "$REDIS_CONTAINER"; do
        project="$(docker inspect --format '{{index .Config.Labels "com.docker.compose.project"}}' "$container_name" 2>/dev/null)" || continue
        [ "$project" = "<no value>" ] && project=""
        [ "$project" = "$COMPOSE_PROJECT_NAME_VALUE" ] && continue
        log_warn "Container \"$container_name\" already exists but is not part of this project (project: \"${project:-none}\")."
        if confirm "Remove container \"$container_name\" so it can be recreated?"; then
            docker rm -f "$container_name" >/dev/null
            log_ok "Removed container $container_name"
        else
            fail "Remove it with: docker rm -f $container_name (or re-run with --yes)."
        fi
    done
}

# Removes untagged images left by earlier builds of this project only.
remove_previous_images() {
    local removed
    removed="$(docker image prune -f --filter "label=org.opencontainers.image.title=$COMPOSE_PROJECT_NAME_VALUE" 2>/dev/null \
        | awk '/^Total reclaimed space/ { print $4 }')"
    if [ -n "$removed" ] && [ "$removed" != "0B" ]; then
        log_ok "Removed old images from previous builds ($removed)"
    fi
}

# Waits until the app answers HTTP, so the printed URL is ready to open.
wait_until_ready() {
    local url="http://127.0.0.1:$APP_PORT/" elapsed=0 status
    log_info "Waiting for $url"
    while [ "$elapsed" -lt "$READINESS_TIMEOUT_SECONDS" ]; do
        status="$(http_status_code "$url")"
        case "$status" in
            2??|3??) log_ok "App is up (HTTP $status): $url"; return 0 ;;
        esac
        sleep 2
        elapsed=$((elapsed + 2))
    done
    log_warn "No healthy response after ${READINESS_TIMEOUT_SECONDS}s (last HTTP status: ${status:-none})."
    log_warn "Inspect with: $COMPOSE_COMMAND logs web app"
    return 1
}

# Reports the Redis container health (used by the app for OTP storage).
report_redis_status() {
    local health elapsed=0
    while [ "$elapsed" -lt 30 ]; do
        health="$(docker inspect --format '{{.State.Health.Status}}' "$REDIS_CONTAINER" 2>/dev/null || true)"
        [ "$health" = "healthy" ] && break
        sleep 2
        elapsed=$((elapsed + 2))
    done
    if [ "$health" = "healthy" ]; then
        log_ok "Redis is healthy (app: redis:6379, host tools: $(docker port "$REDIS_CONTAINER" 6379 2>/dev/null | head -n 1))"
    else
        log_warn "Redis status: ${health:-not running}. Inspect with: $COMPOSE_COMMAND logs redis"
    fi
}

main() {
    local db_host app_was_running=0
    cd "$PROJECT_ROOT"

    require_docker
    COMPOSE_COMMAND="$(resolve_compose_command)" || fail "Cannot continue without Docker Compose v2 (see above)."
    require_env_file

    APP_PORT="$(app_port_from_env)"
    db_host="$(read_env_value DB_HOST)"
    if is_local_host "$db_host"; then
        use_host_database_override
        log_info "DB_HOST is $db_host; the container will use host.docker.internal"
        if [ "$(uname -s)" = "Linux" ]; then
            log_warn "Linux: PostgreSQL must accept connections from Docker's bridge network"
            log_warn "(listen_addresses and pg_hba.conf), not only from 127.0.0.1."
        fi
    fi

    # Pre-flight checks: everything that would otherwise make `compose up` fail.
    resolve_container_name_conflicts
    ensure_app_port_available
    choose_redis_port
    if [ "$(docker inspect --format '{{.State.Running}}' "$APP_CONTAINER" 2>/dev/null || true)" = "true" ]; then
        app_was_running=1
    fi

    # Create folders first so the bind mount never creates root-owned directories.
    ensure_storage_directories
    # Redis only gets its password (a separate file), not the whole .env.
    write_redis_password_secret

    # Building does not touch running containers; on failure the old app keeps running.
    log_info "Building images pinter-smkpo:local (PHP-FPM) and pinter-smkpo-web:local (Nginx)"
    # shellcheck disable=SC2086
    compose build $BUILD_ARGUMENTS

    if [ "$app_was_running" = "1" ]; then
        log_info "Stack already running: recreating app and web with the new images (Redis restarts only if its settings changed)"
    else
        log_info "Starting containers"
    fi
    compose up -d --remove-orphans redis
    compose up -d --no-deps --force-recreate app
    compose up -d --no-deps --force-recreate web
    remove_previous_images

    wait_until_ready || true
    log_ok "Uploaded files are read from and written to: $PROJECT_ROOT/storage/app/public"
    report_redis_status

    if [ "$FOLLOW_LOGS" = "1" ]; then
        compose logs -f app web
    fi
}

main
