#!/usr/bin/env bash
# Starts PINTER SMKPO for local development with the PHP built-in server
# (php artisan serve). Stop it with Ctrl+C.
#
# The server listens on 127.0.0.1 only, so it is not reachable from other
# machines on the network. The port follows APP_URL in .env (default 8000),
# which keeps Storage::url() links for uploaded files correct.
#
# Usage: ./run.sh [--port PORT] [--fresh] [--help]
#   --port PORT  override the port taken from APP_URL
#   --fresh      clear config/route/view caches before starting

set -euo pipefail

# shellcheck source=scripts/common.sh
source "$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)/scripts/common.sh"

SERVER_HOST="127.0.0.1"
SERVER_PORT=""
CLEAR_CACHES=0

while [ "$#" -gt 0 ]; do
    case "$1" in
        --port)
            [ "$#" -ge 2 ] || fail "--port needs a value"
            SERVER_PORT="$2"
            shift 2 ;;
        --fresh) CLEAR_CACHES=1; shift ;;
        --help|-h) print_script_header "$0"; exit 0 ;;
        *) print_script_header "$0"; fail "Unknown option: $1" ;;
    esac
done

# Stops with a clear message when the port is taken (for example by the Docker stack).
ensure_server_port_free() {
    local owner
    is_port_in_use "$SERVER_PORT" || return 0
    owner="$(docker_container_on_port "$SERVER_PORT")"
    if [ -n "$owner" ]; then
        fail "Port $SERVER_PORT is used by Docker container \"${owner%%|*}\". Stop it with ./stop.sh, or use --port."
    fi
    fail "Port $SERVER_PORT is used by $(host_process_on_port "$SERVER_PORT"). Stop it, or use --port."
}

main() {
    local php_bin
    cd "$PROJECT_ROOT"

    php_bin="$(resolve_php_bin)" || fail "PHP $REQUIRED_PHP_MINOR not found. Run ./setup.sh first."
    [ -f vendor/autoload.php ] || fail "vendor/ is missing. Run ./setup.sh first."
    require_env_file

    SERVER_PORT="${SERVER_PORT:-$(app_port_from_env)}"
    case "$SERVER_PORT" in
        ''|*[!0-9]*) fail "Invalid port: $SERVER_PORT" ;;
    esac

    # artisan serve would silently move to another port, breaking APP_URL-based links.
    ensure_server_port_free

    # Uploads are read from and written to storage/ on this machine.
    ensure_storage_directories
    ensure_public_storage_link

    if [ "$CLEAR_CACHES" = "1" ]; then
        "$php_bin" artisan optimize:clear
    fi

    log_info "Serving on http://$SERVER_HOST:$SERVER_PORT (APP_ENV=$(read_env_value APP_ENV))"
    exec "$php_bin" artisan serve --host="$SERVER_HOST" --port="$SERVER_PORT"
}

main
