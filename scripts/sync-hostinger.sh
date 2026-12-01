#!/usr/bin/env bash
# Sync the committed KCAM code to the Hostinger web root, then refresh dependencies and caches.
#
# Usage:
#   scripts/sync-hostinger.sh             build and sync git HEAD, then refresh Composer and caches
#   scripts/sync-hostinger.sh --dry-run   show what would change, touch nothing on the server
#   scripts/sync-hostinger.sh --migrate   also run database migrations on the production database
#
# Only committed code is deployed. Uncommitted changes are reported and left out.
# Server-only files are never uploaded or deleted: .env, the root .htaccess, storage/,
# vendor/ (refreshed by Composer), bootstrap/cache/ and Hostinger's placeholder files.
# Settings come from ~/.config/kcam-deploy/hostinger.env (see deploy/hostinger.env.example).
set -euo pipefail

HERE="$(cd "$(dirname "$0")" && pwd)"
PROJECT="$(cd "$HERE/.." && pwd)"
CONFIG="${KCAM_DEPLOY_CONFIG:-$HOME/.config/kcam-deploy/hostinger.env}"
PHP_CLI=/opt/alt/php84/usr/bin/php
COMPOSER_PHAR=/usr/local/bin/composer

DRY_RUN=0
MIGRATE=0
for arg in "$@"; do
    case "$arg" in
        --dry-run) DRY_RUN=1 ;;
        --migrate) MIGRATE=1 ;;
        -h | --help) sed -n '2,8p' "$0"; exit 0 ;;
        *) echo "Unknown option: $arg" >&2; exit 2 ;;
    esac
done

if [ ! -f "$CONFIG" ]; then
    echo "Missing $CONFIG. Copy deploy/hostinger.env.example there and fill it in." >&2
    exit 1
fi

# Read only the settings this script needs. Passwords in the file are never loaded.
for key in SSH_HOST SSH_PORT SSH_USER SSH_KEY REMOTE_WEB_ROOT APP_DOMAIN; do
    value="$(grep -E "^${key}=" "$CONFIG" | tail -n 1 | cut -d= -f2- || true)"
    if [ -z "$value" ] || [[ "$value" == CHANGE_ME* ]]; then
        echo "Set ${key} in $CONFIG" >&2
        exit 1
    fi
    printf -v "$key" '%s' "${value/#\~/$HOME}"
done

SSH_OPTS=(-i "$SSH_KEY" -p "$SSH_PORT" -o BatchMode=yes -o ConnectTimeout=20)
REMOTE="${SSH_USER}@${SSH_HOST}"
STAGE="$(mktemp -d "${TMPDIR:-/tmp}/kcam-sync.XXXXXX")"
trap 'rm -rf "$STAGE"' EXIT

remote() {
    ssh "${SSH_OPTS[@]}" "$REMOTE" "cd '$REMOTE_WEB_ROOT' && $*"
}

echo "[1/5] Staging committed code (git HEAD)"
if [ -n "$(git -C "$PROJECT" status --porcelain)" ]; then
    echo "      Uncommitted changes are NOT deployed. Only commit $(git -C "$PROJECT" rev-parse --short HEAD) is."
fi
git -C "$PROJECT" archive HEAD | tar -x -C "$STAGE"

echo "[2/5] Building frontend assets"
if [ ! -d "$PROJECT/node_modules" ]; then
    echo "      node_modules is missing. Run npm install in the project first." >&2
    exit 1
fi
ln -s "$PROJECT/node_modules" "$STAGE/node_modules"
(cd "$STAGE" && npm run build --silent)
rm "$STAGE/node_modules"

echo "[3/5] Uploading files to $REMOTE_WEB_ROOT"
RSYNC_FLAGS=(-az --delete --itemize-changes --no-perms --no-owner --no-group)
[ "$DRY_RUN" -eq 1 ] && RSYNC_FLAGS+=(--dry-run)
rsync "${RSYNC_FLAGS[@]}" \
    -e "ssh ${SSH_OPTS[*]}" \
    --exclude=/.env --exclude=/.htaccess --exclude=/default.php --exclude=/kcam \
    --exclude=/storage/ --exclude=/vendor/ --exclude=/bootstrap/cache/ --exclude=/apps/ \
    --exclude=/tests/ --exclude=/node_modules/ --exclude=/.git \
    "$STAGE/" "$REMOTE:$REMOTE_WEB_ROOT/"

if [ "$DRY_RUN" -eq 1 ]; then
    echo "Dry run: nothing changed on the server."
    exit 0
fi

echo "[4/5] Refreshing Composer packages and caches on the server"
remote "$PHP_CLI $COMPOSER_PHAR install --no-dev --optimize-autoloader --no-interaction --quiet"
remote "$PHP_CLI artisan config:clear && $PHP_CLI artisan view:clear"
if [ "$MIGRATE" -eq 1 ]; then
    echo "      Running migrations on the production database"
    remote "$PHP_CLI artisan migrate --force"
fi
remote "$PHP_CLI artisan config:cache && $PHP_CLI artisan view:cache"

echo "[5/5] Checking the live site"
failed=0
for path in / /health; do
    code="$(curl -s -o /dev/null -w '%{http_code}' --max-time 30 "https://${APP_DOMAIN}${path}")"
    echo "      GET ${path} -> ${code}"
    [ "$code" = "200" ] || failed=1
done
if [ "$failed" -eq 1 ]; then
    echo "Site check failed. Read the Laravel log on the server." >&2
    exit 1
fi
echo "Sync complete: https://${APP_DOMAIN}"
