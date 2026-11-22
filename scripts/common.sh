#!/usr/bin/env bash
# Shared helpers for setup.sh, run.sh, build.sh, stop.sh, backup.sh and restore.sh.
#
# Portability (macOS, Ubuntu, elementary OS and other Linux distributions):
#   - bash 3.2 compatible (macOS default): no associative arrays, no ${var,,},
#     no empty "${array[@]}" expansions under `set -u`.
#   - Only POSIX tools that behave the same with BSD and GNU userlands; optional
#     tools (lsof, ss, curl, wget) always have a fallback.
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
REQUIRED_PHP_MINOR="8.4"
# First 8.4 release with the fixes for CVE-2026-109618 / CVE-2026-109619.
SECURE_PHP_VERSION="8.4.27"
# Fixed release per branch; anything older on the same branch (or an older
# branch) is vulnerable.
SECURE_PHP_RELEASES="8.2.35 8.3.36 8.4.27 8.5.12"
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

# Returns success when the given PHP binary is version 8.4.x.
is_supported_php() {
    local php_bin="$1" version
    [ -x "$php_bin" ] || return 1
    version="$("$php_bin" -r 'echo PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION;' 2>/dev/null || true)"
    [ "$version" = "$REQUIRED_PHP_MINOR" ]
}

# Returns success when the given PHP binary is at least SECURE_PHP_VERSION.
# The fixed release is compared within the binary's own minor branch, so e.g.
# 8.5.11 is not accepted just because it is newer than 8.4.27.
is_secure_php() {
    local php_bin="$1" version minor release
    version="$("$php_bin" -r 'echo PHP_VERSION;' 2>/dev/null)" || return 1
    minor="${version%.*}"
    for release in $SECURE_PHP_RELEASES; do
        if [ "${release%.*}" = "$minor" ]; then
            "$php_bin" -r "exit(version_compare(PHP_VERSION, '$release', '>=') ? 0 : 1);" 2>/dev/null
            return
        fi
    done
    # Branches newer than the list are released after the fix; older ones are EOL.
    "$php_bin" -r "exit(version_compare(PHP_VERSION, '8.6.0', '>=') ? 0 : 1);" 2>/dev/null
}

# Finds a PHP 8.4 binary from Homebrew, MacPorts, Linux packages or PATH.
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

# Writes REDIS_PASSWORD from .env to .secrets/redis_password (folder 700, file
# 600, no trailing newline). docker-compose.yml mounts only this file into the
# Redis container, so Redis never sees the other secrets in .env. Rewritten on
# every ./build.sh run; an empty file means Redis runs without a password.
write_redis_password_secret() {
    local directory="$PROJECT_ROOT/.secrets" value temporary_file
    value="$(read_env_value REDIS_PASSWORD)"
    [ "$value" = "null" ] && value=""
    (
        umask 077
        mkdir -p "$directory"
        chmod 700 "$directory"
        temporary_file="$(mktemp "$directory/redis_password.XXXXXX")"
        printf '%s' "$value" > "$temporary_file"
        mv -f "$temporary_file" "$directory/redis_password"
    )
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

# Oldest Docker Compose v2 release verified with docker-compose.yml.
MINIMUM_COMPOSE_VERSION="2.20.0"

# PostgreSQL client image for backup.sh/restore.sh; its major version must match the
# database server (Neon runs PostgreSQL 18).
POSTGRES_CLIENT_IMAGE="postgres:18.6-trixie"

# Returns success when something accepts TCP connections on 127.0.0.1:<port>.
# A connection test works the same on macOS and Linux, needs no extra tools and,
# unlike lsof/ss without root, also sees ports held by other users' processes.
is_port_in_use() {
    local port="$1"
    (exec 3<>"/dev/tcp/127.0.0.1/$port") 2>/dev/null
}

# Prints the running Docker container that publishes the host port as
# "<container name>|<compose project>", or nothing when no container does.
docker_container_on_port() {
    local port="$1"
    command_exists docker || return 0
    docker ps --format '{{.Names}}|{{.Label "com.docker.compose.project"}}|{{.Ports}}' 2>/dev/null \
        | grep -E ":${port}->" | head -n 1 | cut -d'|' -f1,2 || true
}

# Prints a short description of a non-Docker process listening on the port
# (best effort: process names of other users are only visible to root).
host_process_on_port() {
    local port="$1" description=""
    if command_exists lsof; then
        description="$(lsof -nP -iTCP:"$port" -sTCP:LISTEN 2>/dev/null | awk 'NR == 2 { print $1 " (pid " $2 ")" }')"
    fi
    if [ -z "$description" ] && command_exists ss; then
        description="$(ss -ltnpH "sport = :$port" 2>/dev/null | sed -nE 's/.*users:\(\("([^"]+)",pid=([0-9]+).*/\1 (pid \2)/p' | head -n 1)"
    fi
    printf '%s' "$description"
}

# Explains who holds a port, so the user knows what to stop.
describe_port_owner() {
    local port="$1" owner process
    owner="$(docker_container_on_port "$port")"
    if [ -n "$owner" ]; then
        printf 'Docker container "%s" (project "%s")' "${owner%%|*}" "${owner#*|}"
        return
    fi
    process="$(host_process_on_port "$port")"
    printf '%s' "${process:-another process}"
}

# Prints the HTTP status code of a URL ("000" when unreachable).
# Uses curl, then wget, then a plain bash /dev/tcp request (http only).
http_status_code() {
    local url="$1" status host_port host port path
    if command_exists curl; then
        status="$(curl -s -o /dev/null -w '%{http_code}' --max-time 5 "$url" 2>/dev/null || true)"
    elif command_exists wget; then
        status="$(wget -q -S -O /dev/null -T 5 -t 1 --max-redirect=0 "$url" 2>&1 | awk '/^  HTTP\// { code = $2 } END { print code }')"
    else
        host_port="${url#http://}"; host_port="${host_port%%/*}"
        host="${host_port%%:*}"; port="${host_port##*:}"; [ "$port" = "$host_port" ] && port=80
        path="/${url#http://*/}"; [ "$path" = "/$url" ] && path="/"
        status="$( (exec 3<>"/dev/tcp/$host/$port" && printf 'GET %s HTTP/1.0\r\nHost: %s\r\n\r\n' "$path" "$host" >&3 && head -n 1 <&3) 2>/dev/null | awk '{ print $2 }')"
    fi
    printf '%s' "${status:-000}"
}

# Returns success when version $1 is greater than or equal to version $2.
# Compares major.minor.patch numerically; missing parts count as 0 and
# suffixes such as "2.40.3+ds1" (Ubuntu packages) are ignored.
version_at_least() {
    awk -v current="$1" -v required="$2" 'BEGIN {
        split(current, c, "."); split(required, r, ".")
        for (i = 1; i <= 3; i++) {
            if ((c[i] + 0) > (r[i] + 0)) exit 0
            if ((c[i] + 0) < (r[i] + 0)) exit 1
        }
        exit 0
    }'
}

# Chooses Docker Compose v2: the "docker compose" plugin or a standalone v2 binary.
# Compose v1 (docker-compose 1.x, still packaged by Ubuntu) cannot read docker-compose.yml.
resolve_compose_command() {
    local candidate version
    for candidate in "docker compose" "docker-compose"; do
        # shellcheck disable=SC2086
        version="$($candidate version --short 2>/dev/null | sed -E 's/^v//')" || continue
        [ -n "$version" ] || continue
        if version_at_least "$version" "$MINIMUM_COMPOSE_VERSION"; then
            printf '%s' "$candidate"
            return 0
        fi
        log_warn "Found $candidate $version; Docker Compose $MINIMUM_COMPOSE_VERSION or newer is required."
    done
    log_error "Docker Compose v2 ($MINIMUM_COMPOSE_VERSION+) not found."
    case "$(uname -s)" in
        Darwin) log_error "macOS: update Docker Desktop, or install it with: brew install docker-compose / sudo port install docker-compose" ;;
        *) log_error "Ubuntu/elementary OS: sudo apt install docker-compose-v2 (or docker-compose-plugin from Docker's apt repository)" ;;
    esac
    return 1
}

# Stops early when Docker or its daemon is unavailable, with platform hints.
require_docker() {
    local docker_error
    command_exists docker || fail "Docker CLI not found. Install Docker Desktop, Colima (macOS) or Docker Engine (Linux) first."
    docker_error="$(docker info 2>&1 >/dev/null)" && return 0
    case "$docker_error" in
        *"permission denied"*)
            fail "No permission to use Docker. Add your user to the docker group: sudo usermod -aG docker \"\$USER\" (then log out and in again)." ;;
    esac
    if [ "$(uname -s)" = "Darwin" ]; then
        if command_exists colima; then
            fail "Docker daemon is not running. Start it with: colima start (or start Docker Desktop)"
        fi
        fail "Docker daemon is not running. Start Docker Desktop."
    fi
    fail "Docker daemon is not running. Start it with: sudo systemctl start docker"
}

# Reads the DB_* settings from .env for backup.sh/restore.sh into DATABASE_HOST,
# DATABASE_PORT, DATABASE_NAME, DATABASE_USER and DATABASE_PASSWORD.
# DATABASE_DOCKER_HOST/DATABASE_DOCKER_NETWORK_FLAGS hold what a short-lived
# client container needs to reach that database.
read_database_settings() {
    [ -f "$ENV_FILE" ] || fail ".env not found. Run ./setup.sh first."
    DATABASE_HOST="$(read_env_value DB_HOST)"
    DATABASE_PORT="$(read_env_value DB_PORT)"
    DATABASE_PORT="${DATABASE_PORT:-5432}"
    DATABASE_NAME="$(read_env_value DB_DATABASE)"
    DATABASE_USER="$(read_env_value DB_USERNAME)"
    DATABASE_PASSWORD="$(read_env_value DB_PASSWORD)"
    if [ -z "$DATABASE_HOST" ] || [ -z "$DATABASE_NAME" ] || [ -z "$DATABASE_USER" ]; then
        fail "DB_HOST, DB_DATABASE and DB_USERNAME must be set in .env."
    fi
    # Inside a container, localhost is the container itself:
    # - Linux: share the host network, so 127.0.0.1 is the host (a local PostgreSQL
    #   usually listens on loopback only and is not reachable via the bridge).
    # - macOS (Docker Desktop/Colima): host.docker.internal reaches the Mac's localhost.
    DATABASE_DOCKER_HOST="$DATABASE_HOST"
    DATABASE_DOCKER_NETWORK_FLAGS=""
    if is_local_host "$DATABASE_HOST"; then
        if [ "$(uname -s)" = "Linux" ]; then
            DATABASE_DOCKER_NETWORK_FLAGS="--network=host"
        else
            DATABASE_DOCKER_HOST="host.docker.internal"
            DATABASE_DOCKER_NETWORK_FLAGS="--add-host=host.docker.internal:host-gateway"
        fi
    fi
}

# Returns success when the host name points to this machine (127.0.0.1/localhost/::1).
is_local_host() {
    case "$1" in
        localhost|127.0.0.1|::1) return 0 ;;
        *) return 1 ;;
    esac
}
