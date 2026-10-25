#!/usr/bin/env bash
# Runs pending database migrations for PINTER SMKPO.
#
# Shows which migrations are pending and the SQL they will run, asks for
# confirmation, then runs `php artisan migrate`. Destructive commands
# (migrate:fresh, migrate:refresh, migrate:reset, db:wipe) are never run.
#
# Uses the local PHP by default (same as run.sh), or the app container started
# by build.sh with --docker. Back up the database before migrating a shared or
# production database.
#
# Usage: ./migrate.sh [--docker] [--status] [--yes] [--help]
#   --docker  run inside the Docker app container (start it with ./build.sh first)
#   --status  only show the migration status, change nothing
#   --yes     skip the confirmation prompt (refused when APP_ENV=production)

set -euo pipefail

# shellcheck source=scripts/common.sh
source "$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)/scripts/common.sh"

USE_DOCKER=0
STATUS_ONLY=0
ASSUME_YES=0
PHP_BIN=""
COMPOSE_COMMAND=""

while [ "$#" -gt 0 ]; do
    case "$1" in
        --docker) USE_DOCKER=1 ;;
        --status) STATUS_ONLY=1 ;;
        --yes|-y) ASSUME_YES=1 ;;
        --help|-h) print_script_header "$0"; exit 0 ;;
        *) print_script_header "$0"; fail "Unknown option: $1" ;;
    esac
    shift
done

# Runs `php artisan ...` locally or in the running app container.
artisan() {
    if [ "$USE_DOCKER" = "1" ]; then
        # --env-file /dev/null: compose must not parse .env (secrets), same as build.sh.
        # shellcheck disable=SC2086
        HOST_UID="$(id -u)" HOST_GID="$(id -g)" APP_PORT="$(app_port_from_env)" \
            $COMPOSE_COMMAND --env-file /dev/null -f docker-compose.yml exec -T app php artisan "$@"
    else
        "$PHP_BIN" artisan "$@"
    fi
}

prepare_runtime() {
    if [ "$USE_DOCKER" = "1" ]; then
        require_docker
        COMPOSE_COMMAND="$(resolve_compose_command)" || exit 1
        # shellcheck disable=SC2086
        if ! HOST_UID="$(id -u)" HOST_GID="$(id -g)" APP_PORT="$(app_port_from_env)" \
            $COMPOSE_COMMAND --env-file /dev/null -f docker-compose.yml ps --status running --services 2>/dev/null \
            | grep -qx app; then
            fail "The app container is not running. Start it with ./build.sh first."
        fi
    else
        PHP_BIN="$(resolve_php_bin)" || fail "PHP $REQUIRED_PHP_MINOR not found. Run ./setup.sh first."
        [ -f vendor/autoload.php ] || fail "vendor/ is missing. Run ./setup.sh first."
    fi
}

main() {
    local app_env database status_output pending pending_list new_database=0

    cd "$PROJECT_ROOT"
    require_env_file
    prepare_runtime

    app_env="$(read_env_value APP_ENV)"
    app_env="${app_env:-production}"
    database="$(read_env_value DB_DATABASE)"
    log_info "Database: ${database:-(not set)} (DB_CONNECTION=$(read_env_value DB_CONNECTION), APP_ENV=$app_env)"

    if status_output="$(artisan migrate:status --no-ansi 2>&1)"; then
        pending_list="$(printf '%s\n' "$status_output" | grep 'Pending' | sed -E 's/^[[:space:]]+/  /' || true)"
    elif printf '%s\n' "$status_output" | grep -q 'Migration table not found'; then
        # New, empty database: every migration file is pending.
        new_database=1
        pending_list="$(find database/migrations -maxdepth 1 -name '*.php' -exec basename {} .php \; | sort | sed 's/^/  /')"
    else
        printf '%s\n' "$status_output" >&2
        fail "Cannot read the migration status. Check the DB_* values in .env and that the database is reachable."
    fi

    pending="$(printf '%s' "$pending_list" | grep -c . || true)"
    if [ "$pending" = "0" ]; then
        log_ok "Database is up to date: no pending migrations."
        exit 0
    fi

    if [ "$new_database" = "1" ]; then
        log_warn "The database has no migrations table yet (new database): all $pending migration(s) are pending:"
    else
        log_warn "$pending pending migration(s):"
    fi
    printf '%s\n' "$pending_list"

    if [ "$STATUS_ONLY" = "1" ]; then
        log_info "Run ./migrate.sh$([ "$USE_DOCKER" = "1" ] && printf ' --docker') to apply them."
        exit 0
    fi

    log_info "SQL that will be run (php artisan migrate --pretend):"
    artisan migrate --pretend --no-ansi || log_warn "Could not show the SQL preview; review the migration files listed above."

    if [ "$app_env" = "production" ]; then
        [ "$ASSUME_YES" = "0" ] || fail "--yes is not allowed for APP_ENV=production. Run without --yes and confirm."
        log_warn "APP_ENV=production: make sure a recent database backup exists."
    fi

    confirm "Run $pending pending migration(s) on '${database:-the configured database}'?" \
        || fail "Cancelled. Nothing was changed."

    # --force only skips Laravel's own production prompt; the confirmation above replaces it.
    artisan migrate --force --no-ansi
    log_ok "Migrations applied."
    artisan migrate:status --no-ansi | tail -n 5
}

main
