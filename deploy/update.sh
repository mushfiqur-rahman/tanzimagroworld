#!/usr/bin/env bash
# Puts the newest code from GitHub live. Run it on the server: bash deploy/update.sh
# With --if-new it does nothing until there is new code, so cron can run it.
# Photos, .env and the database are not in GitHub, so an update never replaces them.
set -Eeuo pipefail

say() { printf '\n%s\n' "$*"; }
stop() { say "Stopped: $*" >&2; exit 1; }
setting() { sed -n "s/^$1=//p" .env | tail -n 1 | tr -d "\"'\r"; }
new_enough() { command -v php >/dev/null && php -r 'exit(PHP_VERSION_ID >= 80401 ? 0 : 1);'; }

# If an update fails, the shop goes back to the code that worked.
go_back() {
    trap - ERR
    say "The update failed. Going back to the version that worked." >&2
    if git reset --quiet --keep "$before" && install && php artisan optimize; then
        php artisan up
        stop "the shop runs the old version again. Read the first error above."
    fi
    stop "the shop still shows the maintenance page. Read the errors above."
}

install() {
    "$(command -v composer2 || command -v composer)" install --no-dev --optimize-autoloader --no-interaction
}

main() {
    cd "$(dirname "${BASH_SOURCE[0]}")/.."

    # Two updates at the same time would get in each other's way.
    if command -v flock >/dev/null; then
        exec 9>storage/framework/update.lock
        flock -n 9 || stop "another update is running."
    fi

    # Hosting companies often keep newer PHP versions here, while "php" is an old one.
    if ! new_enough; then
        for dir in /opt/alt/php85/usr/bin /opt/alt/php84/usr/bin; do
            if [ -x "$dir/php" ]; then PATH="$dir:$PATH"; break; fi
        done
    fi
    new_enough || stop "the shop needs PHP 8.4.1 or newer."

    [ -f .env ] || stop "there is no .env file. Copy .env.hostinger.example to .env and fill it in."
    [ "$(setting APP_ENV)" = production ] || stop "write APP_ENV=production in .env."
    [ "$(setting APP_DEBUG)" = false ] || stop "write APP_DEBUG=false in .env. Otherwise errors show passwords to visitors."
    chmod 600 .env

    before=$(git rev-parse HEAD)
    git fetch --quiet
    if [ "${1:-}" = --if-new ] && [ "$before" = "$(git rev-parse '@{upstream}')" ]; then exit 0; fi

    if [ -f vendor/autoload.php ]; then
        php artisan down --retry=30
        trap go_back ERR
    fi
    git merge --quiet --ff-only '@{upstream}'
    install
    if [ -z "$(setting APP_KEY)" ]; then php artisan key:generate --force; fi
    # Not "artisan storage:link": some hosts do not let PHP make links.
    if [ ! -e public/storage ]; then ln -s ../storage/app/public public/storage; fi
    php artisan migrate --force
    php artisan optimize
    php artisan up
    say "Done. The shop runs version $(git rev-parse --short HEAD)."
}

# One line, so bash has read the whole file before the update changes it.
main "$@"; exit
