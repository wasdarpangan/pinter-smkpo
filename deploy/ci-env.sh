#!/usr/bin/env bash
# Writes the server .env from CI/CD variables.
#
#   ci-env.sh OUTPUT_FILE
#
# Shared by .github/workflows/deploy_staging.yml and .gitlab-ci.yml so the two
# pipelines cannot drift apart. A value added for one platform and forgotten on
# the other would leave that pipeline deploying a stale configuration, and
# nothing in either log would say so.
#
# Every value arrives through the environment; nothing is read from the
# repository. The file is written with umask 077 and is meant to be copied to
# the server as mode 600.
set -euo pipefail

out="${1:?usage: ci-env.sh OUTPUT_FILE}"

# Some variables are stored under a name that marks the environment (_STG) or
# that predates this pipeline (DEVELOPMENT_TELEGRAM_*). Accepting both here
# means neither platform needs a translation step of its own: GitHub Actions
# can map them in the workflow, GitLab CI can pass them straight through, and
# a rename in one place cannot leave the other pipeline silently writing an
# empty value into the server .env.
APP_URL="${APP_URL:-${APP_URL_STG:-}}"
APP_NAME="${APP_NAME:-${APP_NAME_STG:-}}"
MAIL_HOST="${MAIL_HOST:-${MAIL_HOST_STG:-}}"
MAIL_PORT="${MAIL_PORT:-${MAIL_PORT_STG:-}}"
MAIL_FROM_ADDRESS="${MAIL_FROM_ADDRESS:-${MAIL_FROM_ADDRESS_STG:-}}"
SIASN_BASE_URL="${SIASN_BASE_URL:-${SIASN_BASE_URL_STG:-}}"
TELEGRAM_BOT_TOKEN="${TELEGRAM_BOT_TOKEN:-${DEVELOPMENT_TELEGRAM_BOT_TOKEN:-}}"
TELEGRAM_CHAT_ID="${TELEGRAM_CHAT_ID:-${DEVELOPMENT_TELEGRAM_CHAT_ID:-}}"

for required in APP_KEY APP_URL DB_HOST DB_DATABASE DB_USERNAME DB_PASSWORD OTP_HMAC_KEY; do
    [ -n "${!required:-}" ] || { echo "Missing required secret/variable: ${required}" >&2; exit 1; }
done

# APP_URL must match the address users type, scheme and host included: the PDF
# viewer refuses material URLs that come from another origin, and the canonical
# and sitemap links are built from this value.
case "$APP_URL" in
    https://*) ;;
    *) echo "APP_URL must start with https:// (got: ${APP_URL})" >&2; exit 1 ;;
esac

# Every value that comes from a secret or a variable is written quoted and
# escaped. Unquoted, Laravel's .env parser stops at the first "#", so a
# password containing one would be silently truncated and show up only as a
# login failure with no clue why.
kv() {
    local value="${2-}"
    value="${value//\\/\\\\}"
    value="${value//\"/\\\"}"
    printf '%s="%s"\n' "$1" "$value"
}

umask 077
{
    printf '# Written by deploy/ci-env.sh from the CI/CD variables. Do not edit on\n'
    printf '# the server: change the variable and run the pipeline again.\n'
    kv APP_NAME "${APP_NAME:-PINTeR SMKPO}"
    # production, not staging: outside APP_ENV=local the application sends OTP
    # over WhatsApp and requires reCAPTCHA, which is what UAT has to exercise
    # (DEPLOYMENT_CHECKLIST.md, sections 1 and 2).
    printf 'APP_ENV=production\n'
    kv APP_KEY "$APP_KEY"
    printf 'APP_DEBUG=false\n'
    kv APP_URL "${APP_URL%/}"
    printf 'LOG_CHANNEL=daily\n'
    printf 'LOG_DEPRECATIONS_CHANNEL=null\n'
    printf 'LOG_LEVEL=warning\n'
    printf 'LOG_DAILY_DAYS=30\n'
    printf 'DB_CONNECTION=pgsql\n'
    kv DB_HOST "$DB_HOST"
    kv DB_PORT "${DB_PORT:-5432}"
    kv DB_DATABASE "$DB_DATABASE"
    kv DB_USERNAME "$DB_USERNAME"
    kv DB_PASSWORD "$DB_PASSWORD"
    printf 'DB_TIMEZONE=Asia/Jakarta\n'
    printf 'BROADCAST_DRIVER=log\n'
    printf 'CACHE_DRIVER=file\n'
    printf 'FILESYSTEM_DRIVER=public\n'
    printf 'FILE_PURGE_AFTER_DAYS=30\n'
    printf 'QUEUE_CONNECTION=sync\n'
    printf 'SESSION_DRIVER=file\n'
    printf 'SESSION_LIFETIME=300\n'
    # The site is served over HTTPS only, so the session cookie must never be
    # sent in clear.
    printf 'SESSION_SECURE_COOKIE=true\n'
    # Only the host Nginx talks to the container, so trust exactly that one
    # address: the per-IP rate limits read the visitor address from
    # X-Forwarded-For and would otherwise see the proxy for everyone.
    printf 'TRUSTED_PROXIES=127.0.0.1\n'
    printf 'REDIS_CLIENT=predis\n'
    # Upstash when set; empty means the redis container in docker-compose.yml.
    # Both may exist -- Upstash is tried first.
    kv REDIS_HOST_FROM_URL "${REDIS_HOST_FROM_URL:-}"
    printf 'REDIS_HOST=redis\n'
    printf 'REDIS_PORT=6379\n'
    kv REDIS_PASSWORD "${REDIS_PASSWORD:-null}"
    kv OTP_HMAC_KEY "$OTP_HMAC_KEY"
    kv CAPTCHA_SECRET "${CAPTCHA_SECRET:-}"
    kv CAPTCHA_SITEKEY "${CAPTCHA_SITEKEY:-}"
    kv WATZAP_API_KEY "${WATZAP_API_KEY:-}"
    kv WHATSAPP_DEVICE_ID "${WHATSAPP_DEVICE_ID:-}"
    kv SIASN_BASE_URL "${SIASN_BASE_URL:-https://siasn.pom.go.id/}"
    kv SIASN_USERNAME "${SIASN_USERNAME:-}"
    kv SIASN_PASSWORD "${SIASN_PASSWORD:-}"
    kv MAIL_MAILER "${MAIL_MAILER:-smtp}"
    kv MAIL_HOST "${MAIL_HOST:-}"
    kv MAIL_PORT "${MAIL_PORT:-587}"
    kv MAIL_USERNAME "${MAIL_USERNAME:-}"
    kv MAIL_PASSWORD "${MAIL_PASSWORD:-}"
    kv MAIL_ENCRYPTION "${MAIL_ENCRYPTION:-tls}"
    kv MAIL_FROM_ADDRESS "${MAIL_FROM_ADDRESS:-no-reply@peredaranpangan.pom.go.id}"
    kv MAIL_FROM_NAME "${MAIL_FROM_NAME:-${APP_NAME:-PINTeR SMKPO}}"
    kv TELEGRAM_BOT_TOKEN "${TELEGRAM_BOT_TOKEN:-1}"
    kv TELEGRAM_CHAT_ID "${TELEGRAM_CHAT_ID:--1}"
} > "$out"

printf 'server .env written to %s (%s lines)\n' "$out" "$(wc -l < "$out")"
