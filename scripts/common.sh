#!/usr/bin/env bash
# Shared helpers for setup.sh, run.sh, build.sh and stop.sh.
# Compatible with bash 3.2 (default on macOS), so no associative arrays or ${var,,}.
#
# Security rules followed by every helper:
#   - .env is parsed as plain text, never `source`d (sourcing would execute code).
#   - Secret values are never printed; only "set"/"empty" is reported.

# Constants below are used by the scripts that source this file.
# shellcheck disable=SC2034

# Root directory of the repository (parent of this scripts/ folder).
PROJECT_ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
ENV_FILE="$PROJECT_ROOT/.env"
ENV_EXAMPLE_FILE="$PROJECT_ROOT/.env.example"

# Runtime versions; keep in sync with Dockerfile and composer.json.
REQUIRED_PHP_MINOR="8.3"
COMPOSER_VERSION="2.10.3"
COMPOSER_SHA256="7a2d379d5b8ffdaa028580ef26494c36d2feef4b178d3dd1473a4dbc5e17c8d6"

# Project-local tools directory (git-ignored), similar to node_modules.
LOCAL_TOOLS_DIR="$PROJECT_ROOT/.tools"
LOCAL_COMPOSER_PHAR="$LOCAL_TOOLS_DIR/composer-$COMPOSER_VERSION.phar"

# PHP extensions required by composer.lock packages and by the application itself.
REQUIRED_PHP_EXTENSIONS="bcmath ctype curl dom exif fileinfo filter gd iconv json libxml mbstring openssl pcre pdo_pgsql phar session simplexml tokenizer xml xmlreader xmlwriter zip zlib"

# Directories Laravel writes to at runtime; uploads live in storage/app/public.
STORAGE_DIRECTORIES="storage/app/public storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache"

if [ -t 1 ]; then
    COLOR_INFO=$'\033[0;36m'; COLOR_OK=$'\033[0;32m'; COLOR_WARN=$'\033[0;33m'; COLOR_ERROR=$'\033[0;31m'; COLOR_RESET=$'\033[0m'
else
    COLOR_INFO=""; COLOR_OK=""; COLOR_WARN=""; COLOR_ERROR=""; COLOR_RESET=""
fi

log_info()  { printf '%s==>%s %s\n' "$COLOR_INFO" "$COLOR_RESET" "$*"; }
log_ok()    { printf '%s ok%s %s\n' "$COLOR_OK" "$COLOR_RESET" "$*"; }
log_warn()  { printf '%swarn%s %s\n' "$COLOR_WARN" "$COLOR_RESET" "$*" >&2; }
log_error() { printf '%serror%s %s\n' "$COLOR_ERROR" "$COLOR_RESET" "$*" >&2; }

# Prints the leading comment block of a script as its --help text.
print_script_header() {
    awk 'NR > 1 && /^#/ { sub(/^# ?/, ""); print; next } NR > 1 { exit }' "$1"
}

# Prints an error and stops the script.
fail() {
    log_error "$*"
    exit 1
}

command_exists() {
    command -v "$1" >/dev/null 2>&1
}

# Asks a yes/no question; returns success only for "y"/"yes".
# ASSUME_YES=1 answers yes automatically (used by --yes flags).
confirm() {
    local question="$1" answer
    if [ "${ASSUME_YES:-0}" = "1" ]; then
        return 0
    fi
    if [ ! -t 0 ]; then
        log_warn "Non-interactive shell: skipping \"$question\" (use --yes to approve)."
        return 1
    fi
    printf '%s [y/N] ' "$question"
    read -r answer
    case "$answer" in
        y|Y|yes|YES) return 0 ;;
        *) return 1 ;;
    esac
}

# Reads one KEY from .env without executing the file. Quotes are removed.
read_env_value() {
    local key="$1" file="${2:-$ENV_FILE}" line value
    [ -f "$file" ] || return 0
    line="$(grep -E "^[[:space:]]*(export[[:space:]]+)?${key}[[:space:]]*=" "$file" | tail -n 1 || true)"
    [ -n "$line" ] || return 0
    value="${line#*=}"
    value="$(printf '%s' "$value" | sed -E 's/^[[:space:]]+//; s/[[:space:]]+$//')"
    case "$value" in
        \"*\") value="${value#\"}"; value="${value%\"}" ;;
        \'*\') value="${value#\'}"; value="${value%\'}" ;;
        *) value="$(printf '%s' "$value" | sed -E 's/[[:space:]]+#.*$//')" ;;
    esac
    printf '%s' "$value"
}

# Stops early when .env is missing, pointing contributors to setup.sh.
require_env_file() {
    [ -f "$ENV_FILE" ] || fail ".env not found. Run ./setup.sh first, then fill in the DB_* values."
    if [ -z "$(read_env_value APP_KEY)" ]; then
        fail "APP_KEY in .env is empty. Run ./setup.sh to generate it."
    fi
}

# Extracts the port from APP_URL (defaults to 8000) so URLs from Storage::url() stay valid.
app_port_from_env() {
    local app_url port
    app_url="$(read_env_value APP_URL)"
    port="$(printf '%s' "$app_url" | sed -nE 's#^[a-zA-Z]+://[^/:]+:([0-9]+).*#\1#p')"
    printf '%s' "${port:-8000}"
}

# Returns success when the given PHP binary is version 8.3.x.
is_supported_php() {
    local php_bin="$1" version
    [ -x "$php_bin" ] || return 1
    version="$("$php_bin" -r 'echo PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION;' 2>/dev/null || true)"
    [ "$version" = "$REQUIRED_PHP_MINOR" ]
}

# Finds a PHP 8.3 binary from Homebrew, MacPorts, Linux packages or PATH.
# PINTER_PHP_BIN can point to a specific binary.
resolve_php_bin() {
    local candidate brew_prefix
    local candidates="${PINTER_PHP_BIN:-}"
    if command_exists brew; then
        brew_prefix="$(brew --prefix "php@$REQUIRED_PHP_MINOR" 2>/dev/null || true)"
        [ -n "$brew_prefix" ] && candidates="$candidates $brew_prefix/bin/php"
    fi
    candidates="$candidates /opt/local/bin/php${REQUIRED_PHP_MINOR/./}"
    for candidate in "php$REQUIRED_PHP_MINOR" php; do
        command_exists "$candidate" && candidates="$candidates $(command -v "$candidate")"
    done
    for candidate in $candidates; do
        if is_supported_php "$candidate"; then
            printf '%s' "$candidate"
            return 0
        fi
    done
    return 1
}

# Lists required PHP extensions that the given binary does not load.
missing_php_extensions() {
    local php_bin="$1" loaded extension missing=""
    loaded="$("$php_bin" -m 2>/dev/null | tr '[:upper:]' '[:lower:]')"
    for extension in $REQUIRED_PHP_EXTENSIONS; do
        printf '%s\n' "$loaded" | grep -qx "$extension" || missing="$missing $extension"
    done
    printf '%s' "${missing# }"
}

# Runs Composer with the resolved PHP binary (project-local phar first, then global composer).
run_composer() {
    local php_bin="$1"
    shift
    if [ -f "$LOCAL_COMPOSER_PHAR" ]; then
        "$php_bin" "$LOCAL_COMPOSER_PHAR" "$@"
    elif command_exists composer; then
        "$php_bin" "$(command -v composer)" "$@"
    else
        fail "Composer not found. Run ./setup.sh to install it."
    fi
}

# Creates runtime directories without touching existing uploads.
ensure_storage_directories() {
    local directory
    for directory in $STORAGE_DIRECTORIES; do
        mkdir -p "$PROJECT_ROOT/$directory"
    done
}

# Makes public/storage a relative symlink to storage/app/public.
# A stale symlink (for example after moving the repository) is replaced;
# a real directory is never deleted.
ensure_public_storage_link() {
    local link="$PROJECT_ROOT/public/storage" expected="../storage/app/public"
    if [ -L "$link" ]; then
        [ "$(readlink "$link")" = "$expected" ] && return 0
        log_warn "public/storage points to $(readlink "$link"); replacing it with $expected"
        rm "$link"
    elif [ -e "$link" ]; then
        log_warn "public/storage exists and is not a symlink; leaving it untouched."
        return 0
    fi
    ln -s "$expected" "$link"
    log_ok "public/storage -> $expected"
}

# Docker Compose project name; keep in sync with `name:` in docker-compose.yml.
COMPOSE_PROJECT_NAME_VALUE="pinter-smkpo"

# Returns success when something listens on the given TCP port of this machine.
is_port_in_use() {
    local port="$1"
    if command_exists lsof; then
        lsof -nP -iTCP:"$port" -sTCP:LISTEN >/dev/null 2>&1
    elif command_exists nc; then
        nc -z 127.0.0.1 "$port" >/dev/null 2>&1
    else
        (exec 3<>"/dev/tcp/127.0.0.1/$port") 2>/dev/null
    fi
}

# Prints the running Docker container that publishes the host port as
# "<container name>|<compose project>", or nothing when no container does.
docker_container_on_port() {
    local port="$1"
    command_exists docker || return 0
    docker ps --format '{{.Names}}|{{.Label "com.docker.compose.project"}}|{{.Ports}}' 2>/dev/null \
        | grep -E ":${port}->" | head -n 1 | cut -d'|' -f1,2 || true
}

# Prints a short description of a non-Docker process listening on the port.
host_process_on_port() {
    local port="$1"
    if command_exists lsof; then
        lsof -nP -iTCP:"$port" -sTCP:LISTEN 2>/dev/null | awk 'NR == 2 { print $1 " (pid " $2 ")" }'
    fi
}

# Chooses "docker compose" (v2 plugin) or the legacy "docker-compose" binary.
resolve_compose_command() {
    if command_exists docker && docker compose version >/dev/null 2>&1; then
        printf '%s' "docker compose"
    elif command_exists docker-compose; then
        printf '%s' "docker-compose"
    else
        return 1
    fi
}

# Stops early when Docker or its daemon is unavailable, with platform hints.
require_docker() {
    command_exists docker || fail "Docker CLI not found. Install Docker Desktop, Colima or Docker Engine first."
    if ! docker info >/dev/null 2>&1; then
        if command_exists colima; then
            fail "Docker daemon is not running. Start it with: colima start"
        fi
        fail "Docker daemon is not running. Start Docker Desktop or the docker service."
    fi
}
