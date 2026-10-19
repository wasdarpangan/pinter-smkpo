#!/usr/bin/env bash
# One-time local setup for PINTER SMKPO contributors.
#
# What it does (safe to run again at any time):
#   1. Checks PHP 8.3 + required extensions; offers to install them with
#      Homebrew or MacPorts (macOS) / apt or dnf (Linux).
#   2. Installs Composer 2.10.3 into ./.tools (project-local, checksum verified)
#      when no Composer is available.
#   3. Creates .env from .env.example if missing (never overwrites it).
#   4. Installs PHP dependencies from composer.lock (exact versions).
#   5. Generates APP_KEY only when it is empty.
#   6. Prepares storage/ folders and the public/storage symlink.
#   7. Checks the database connection read-only (php artisan migrate:status).
#
# It never runs migrations, seeders or npm builds, and never prints secrets.
#
# Usage: ./setup.sh [--yes] [--check] [--help]
#   --yes    answer "yes" to installation prompts
#   --check  only report what is missing, change nothing

set -euo pipefail

# shellcheck source=scripts/common.sh
source "$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)/scripts/common.sh"

ASSUME_YES=0
CHECK_ONLY=0
PHP_BIN=""

for argument in "$@"; do
    case "$argument" in
        --yes|-y) ASSUME_YES=1 ;;
        --check) CHECK_ONLY=1 ;;
        --help|-h) print_script_header "$0"; exit 0 ;;
        *) print_script_header "$0"; fail "Unknown option: $argument" ;;
    esac
done

# Uses sudo only when the current user is not root.
run_as_admin() {
    if [ "$(id -u)" = "0" ]; then
        "$@"
    else
        command_exists sudo || fail "sudo is required to install system packages."
        sudo "$@"
    fi
}

# Detects which package manager should install PHP on this machine.
detect_package_manager() {
    case "$(uname -s)" in
        Darwin)
            if command_exists brew; then printf 'brew'
            elif command_exists port; then printf 'port'
            else printf 'none'
            fi ;;
        Linux)
            if command_exists apt-get; then printf 'apt'
            elif command_exists dnf; then printf 'dnf'
            else printf 'none'
            fi ;;
        *) printf 'none' ;;
    esac
}

install_php_with_brew() {
    brew install "php@$REQUIRED_PHP_MINOR"
}

install_php_with_macports() {
    local minor="${REQUIRED_PHP_MINOR/./}"
    run_as_admin port install "php$minor" "php$minor-curl" "php$minor-exif" "php$minor-gd" \
        "php$minor-iconv" "php$minor-mbstring" "php$minor-openssl" "php$minor-postgresql" "php$minor-zip"
}

install_php_with_apt() {
    local candidate
    run_as_admin apt-get update
    candidate="$(apt-cache policy "php$REQUIRED_PHP_MINOR-cli" 2>/dev/null | awk '/Candidate:/ {print $2}')"
    if [ -z "$candidate" ] || [ "$candidate" = "(none)" ]; then
        fail "php$REQUIRED_PHP_MINOR is not available in your apt sources. Add a trusted PHP repository first
       (Ubuntu: ppa:ondrej/php, Debian: packages.sury.org), then run ./setup.sh again."
    fi
    run_as_admin apt-get install -y --no-install-recommends unzip ca-certificates curl \
        "php$REQUIRED_PHP_MINOR-cli" "php$REQUIRED_PHP_MINOR-bcmath" "php$REQUIRED_PHP_MINOR-curl" \
        "php$REQUIRED_PHP_MINOR-gd" "php$REQUIRED_PHP_MINOR-mbstring" "php$REQUIRED_PHP_MINOR-pgsql" \
        "php$REQUIRED_PHP_MINOR-xml" "php$REQUIRED_PHP_MINOR-zip"
}

install_php_with_dnf() {
    local version
    version="$(dnf -q repoquery --qf '%{version}' --latest-limit 1 php-cli 2>/dev/null | head -n 1 || true)"
    case "$version" in
        "$REQUIRED_PHP_MINOR".*) ;;
        *) fail "dnf offers php-cli ${version:-unknown}, not $REQUIRED_PHP_MINOR.x. Enable a trusted PHP $REQUIRED_PHP_MINOR stream
       (for example Remi: dnf module enable php:remi-$REQUIRED_PHP_MINOR), then run ./setup.sh again." ;;
    esac
    run_as_admin dnf install -y unzip curl php-cli php-bcmath php-gd php-mbstring php-pdo php-pgsql php-xml php-pecl-zip
}

# Installs PHP 8.3 using the detected package manager after confirmation.
install_php() {
    local manager
    manager="$(detect_package_manager)"
    case "$manager" in
        brew) confirm "Install php@$REQUIRED_PHP_MINOR with Homebrew?" && install_php_with_brew ;;
        port) confirm "Install php${REQUIRED_PHP_MINOR/./} and extensions with MacPorts (needs sudo)?" && install_php_with_macports ;;
        apt)  confirm "Install PHP $REQUIRED_PHP_MINOR packages with apt (needs sudo)?" && install_php_with_apt ;;
        dnf)  confirm "Install PHP $REQUIRED_PHP_MINOR packages with dnf (needs sudo)?" && install_php_with_dnf ;;
        *) fail "No supported package manager found. Install PHP $REQUIRED_PHP_MINOR manually." ;;
    esac
}

# Downloads the pinned Composer phar into ./.tools and verifies its SHA-256.
install_local_composer() {
    local php_bin="$1" temporary_file actual_checksum
    mkdir -p "$LOCAL_TOOLS_DIR"
    temporary_file="$(mktemp "$LOCAL_TOOLS_DIR/composer.XXXXXX")"
    log_info "Downloading Composer $COMPOSER_VERSION into .tools/"
    curl -fsSL --proto '=https' --tlsv1.2 \
        "https://getcomposer.org/download/$COMPOSER_VERSION/composer.phar" -o "$temporary_file"
    # Single quotes are intentional: $argv is PHP code, not a shell variable.
    # shellcheck disable=SC2016
    actual_checksum="$("$php_bin" -r 'echo hash_file("sha256", $argv[1]);' "$temporary_file")"
    if [ "$actual_checksum" != "$COMPOSER_SHA256" ]; then
        rm -f "$temporary_file"
        fail "Composer checksum mismatch; the download was discarded."
    fi
    mv "$temporary_file" "$LOCAL_COMPOSER_PHAR"
    chmod 0644 "$LOCAL_COMPOSER_PHAR"
    log_ok "Composer $COMPOSER_VERSION verified (sha256)"
}

# Step 1: PHP 8.3 with all extensions.
ensure_php() {
    local missing
    if ! PHP_BIN="$(resolve_php_bin)"; then
        log_warn "PHP $REQUIRED_PHP_MINOR.x not found."
        [ "$CHECK_ONLY" = "1" ] && return 1
        install_php || fail "PHP $REQUIRED_PHP_MINOR is required. Install it and run ./setup.sh again."
        PHP_BIN="$(resolve_php_bin)" || fail "PHP $REQUIRED_PHP_MINOR still not found after installation."
    fi
    log_ok "PHP $("$PHP_BIN" -r 'echo PHP_VERSION;') ($PHP_BIN)"

    missing="$(missing_php_extensions "$PHP_BIN")"
    if [ -n "$missing" ]; then
        log_error "Missing PHP extensions: $missing"
        [ "$CHECK_ONLY" = "1" ] && return 1
        fail "Install the extensions above for $PHP_BIN, then run ./setup.sh again."
    fi
    log_ok "PHP extensions complete"
}

# Step 2: Composer (global composer is reused when it is version 2).
ensure_composer() {
    local global_version
    if [ -f "$LOCAL_COMPOSER_PHAR" ]; then
        log_ok "Composer $COMPOSER_VERSION (.tools/)"
        return 0
    fi
    if command_exists composer; then
        global_version="$("$PHP_BIN" "$(command -v composer)" --version --no-ansi 2>/dev/null | awk '{print $3}')"
        case "$global_version" in
            2.*) log_ok "Composer $global_version (global)"; return 0 ;;
        esac
    fi
    [ "$CHECK_ONLY" = "1" ] && { log_warn "Composer 2 not found."; return 1; }
    install_local_composer "$PHP_BIN"
}

# Step 3: .env is created once and kept private to the current user.
ensure_env_file() {
    if [ ! -f "$ENV_FILE" ]; then
        [ "$CHECK_ONLY" = "1" ] && { log_warn ".env not found."; return 1; }
        cp "$ENV_EXAMPLE_FILE" "$ENV_FILE"
        chmod 0600 "$ENV_FILE"
        log_warn ".env created from .env.example. Fill in DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME, DB_PASSWORD."
    else
        log_ok ".env present (not modified)"
    fi
    [ -n "$(read_env_value DB_DATABASE)" ] || log_warn "DB_DATABASE in .env is empty."
    [ -n "$(read_env_value DB_PASSWORD)" ] || log_warn "DB_PASSWORD in .env is empty."
}

# Step 4-5: dependencies from composer.lock, then APP_KEY when empty.
install_dependencies() {
    log_info "Installing PHP dependencies from composer.lock"
    (cd "$PROJECT_ROOT" && run_composer "$PHP_BIN" install --no-interaction --prefer-dist --no-progress)
    if [ -z "$(read_env_value APP_KEY)" ]; then
        (cd "$PROJECT_ROOT" && "$PHP_BIN" artisan key:generate --ansi)
    else
        log_ok "APP_KEY already set (not regenerated)"
    fi
}

# Step 7: read-only database check; migrations are left to the developer.
check_database() {
    local status_output pending
    log_info "Checking database connection (read-only)"
    if status_output="$(cd "$PROJECT_ROOT" && "$PHP_BIN" artisan migrate:status --no-ansi 2>&1)"; then
        pending="$(printf '%s\n' "$status_output" | grep -c '| No ' || true)"
        log_ok "Database reachable; pending migrations: $pending"
        [ "$pending" = "0" ] || log_warn "Review with: php artisan migrate --pretend (never use migrate:fresh)."
    else
        log_warn "Database not reachable or not initialised. Check DB_* in .env, or import tmp_pinter_smkpo_schema.sql (see checklist.txt)."
    fi
}

# --check mode: report every missing prerequisite, change nothing.
run_check_only() {
    local problems=0
    ensure_php || problems=1
    if [ -n "$PHP_BIN" ]; then
        ensure_composer || problems=1
    fi
    ensure_env_file || problems=1
    if [ "$problems" = "0" ]; then
        log_ok "All prerequisites present. Run ./setup.sh without --check to apply."
    else
        log_warn "Some prerequisites are missing (see above)."
    fi
    return "$problems"
}

main() {
    cd "$PROJECT_ROOT"
    log_info "PINTER SMKPO setup ($(uname -s), package manager: $(detect_package_manager))"
    if [ "$CHECK_ONLY" = "1" ]; then
        run_check_only
        return
    fi
    ensure_php
    ensure_composer
    ensure_env_file
    install_dependencies
    ensure_storage_directories
    ensure_public_storage_link
    check_database
    log_ok "Setup complete. Start the app with ./run.sh (or ./build.sh for Docker)."
}

main
