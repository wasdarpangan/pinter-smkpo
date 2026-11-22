#!/usr/bin/env bash
# Stops the PINTER SMKPO Docker containers (web + app + redis) started by ./build.sh.
#
# Containers and their network are removed; images are kept for a fast restart.
# storage/ lives on the host, so uploaded files are never deleted, and the
# Redis data volume (pinter-smkpo_redis-data) is kept as well.
#
# Usage: ./stop.sh [--remove-image] [--help]
#   --remove-image  also delete the images used by the services
#                   (pinter-smkpo:local, pinter-smkpo-web:local and redis)
#                   to free disk space

set -euo pipefail

# shellcheck source=scripts/common.sh
source "$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)/scripts/common.sh"

DOWN_ARGUMENTS="--remove-orphans"

for argument in "$@"; do
    case "$argument" in
        --remove-image) DOWN_ARGUMENTS="$DOWN_ARGUMENTS --rmi all" ;;
        --help|-h) print_script_header "$0"; exit 0 ;;
        *) print_script_header "$0"; fail "Unknown option: $argument" ;;
    esac
done

main() {
    local compose_command
    cd "$PROJECT_ROOT"

    require_docker
    compose_command="$(resolve_compose_command)" || fail "Cannot continue without Docker Compose v2 (see above)."

    log_info "Stopping pinter-smkpo containers"
    # HOST_UID/HOST_GID/APP_PORT only silence compose warnings; they do not affect "down".
    # shellcheck disable=SC2086
    HOST_UID="$(id -u)" HOST_GID="$(id -g)" APP_PORT="$(app_port_from_env)" \
        $compose_command --env-file /dev/null down $DOWN_ARGUMENTS
    log_ok "Stopped. Uploaded files remain in $PROJECT_ROOT/storage"
}

main
