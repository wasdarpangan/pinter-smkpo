#!/usr/bin/env bash
# Prepares ~/.ssh/deploy_key and ~/.ssh/known_hosts from CI/CD variables.
#
#   ci-ssh.sh          reads VPS_SSH_KEY and VPS_KNOWN_HOSTS from the environment
#
# Shared by .github/workflows/deploy_staging.yml and .gitlab-ci.yml.
#
# WHY IT ACCEPTS TWO SHAPES. The platforms hand these over differently:
#   - GitHub Actions secrets hold the VALUE itself.
#   - GitLab variables of type "File" hold a PATH to a file with the value.
# Assuming the wrong one writes a file path into the key file. OpenSSH then
# fails with "error in libcrypto: unsupported", which names neither the
# variable nor the real problem, so the mistake is expensive to find. Both
# shapes are therefore accepted.
#
# The value is also normalised: a pasted key easily loses its final newline or
# picks up CR line endings, and both produce that same unhelpful error.
set -euo pipefail

die() { printf 'ERROR: %s\n' "$*" >&2; exit 1; }

# A real path never contains a newline, so a multi-line value can only be
# content. Checking for a file first keeps GitLab's File variables working.
read_value() {
    local raw="${1-}"
    case "$raw" in
        *$'\n'*) printf '%s' "$raw"; return 0 ;;
    esac
    if [ -n "$raw" ] && [ -f "$raw" ]; then
        cat "$raw"
    else
        printf '%s' "$raw"
    fi
}

write_normalised() {
    local value="$1" target="$2" label="$3"
    printf '%s' "$value" | tr -d '\r' > "$target"
    [ -s "$target" ] || die "$label is empty."
    if [ "$(tail -c 1 "$target" | od -An -tx1 | tr -d ' \n')" != "0a" ]; then
        printf '\n' >> "$target"
    fi
    chmod 600 "$target"
}

mkdir -p ~/.ssh && chmod 700 ~/.ssh

write_normalised "$(read_value "${VPS_SSH_KEY:-}")" ~/.ssh/deploy_key VPS_SSH_KEY
# -P '' makes a passphrase-protected key fail here instead of hanging at a
# prompt nobody can answer; such a key cannot work for unattended deploys.
ssh-keygen -y -P '' -f ~/.ssh/deploy_key > /dev/null 2>&1 \
    || die "VPS_SSH_KEY is not a usable private key. Paste the whole key, BEGIN and END lines included, with no passphrase."

write_normalised "$(read_value "${VPS_KNOWN_HOSTS:-}")" ~/.ssh/known_hosts VPS_KNOWN_HOSTS

printf 'SSH ready: key fingerprint %s, %s known host line(s)\n' \
    "$(ssh-keygen -y -P '' -f ~/.ssh/deploy_key | ssh-keygen -lf - | awk '{print $2}')" \
    "$(grep -c . ~/.ssh/known_hosts)"
