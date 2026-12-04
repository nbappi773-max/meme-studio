#!/usr/bin/env bash
# Meme Studio — restore.sh (M7, PRD §17/§19: "backup restore is performed
# once on staging and the restored shop data is verified").
#
# Restores ONE backup directory made by scripts/backup.sh:
#   1. database.sql.gz into the database named in .env (DB_DATABASE).
#   2. uploads.tar.gz over storage/uploads/ (replaces its contents).
#
# DANGER: this OVERWRITES the live database and the live uploads. It is
# meant for staging restores and disaster recovery — never run it against
# production without a fresh backup first (run scripts/backup.sh, then
# restore). The script asks for confirmation unless --force is given.
# It refuses to run without an explicit backup directory, and it refuses
# a directory with no MANIFEST.txt (not one of ours).
#
# Usage (from anywhere):
#   bash scripts/restore.sh backups/2026-12-04_020000
#   bash scripts/restore.sh --force backups/2026-12-04_020000
# After a restore, verify on staging before going live (see
# docs/ACCEPTANCE.md §M7 "Backup restore"): log in as a test shop, check
# customers/jobs/files, and check the Admin dashboard totals.
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
FORCE=0
BACKUP=""

for arg in "$@"; do
    case "$arg" in
        --force) FORCE=1 ;;
        -h|--help)
            echo "Usage: bash scripts/restore.sh [--force] <backup-directory>"
            echo "  <backup-directory> is one backups/<stamp>/ directory from backup.sh."
            exit 0 ;;
        *) BACKUP="$arg" ;;
    esac
done

[ -n "$BACKUP" ] || { echo "restore: missing backup directory — bash scripts/restore.sh <backups/<stamp>>" >&2; exit 1; }
# Allow a relative path from the project root as well as an absolute one.
[ -d "$BACKUP" ] || [ -d "$ROOT/$BACKUP" ] || { echo "restore: no such directory: $BACKUP" >&2; exit 1; }
[ -d "$BACKUP" ] || BACKUP="$ROOT/$BACKUP"
[ -f "$BACKUP/MANIFEST.txt" ] || { echo "restore: $BACKUP has no MANIFEST.txt — refusing (not a backup.sh backup)" >&2; exit 1; }
[ -f "$BACKUP/database.sql.gz" ] || { echo "restore: $BACKUP/database.sql.gz missing" >&2; exit 1; }

# --- Read DB settings from .env (same keys as config/config.php). ---
env_value() {
    local key="$1" file="$ROOT/.env" value=""
    if [ -f "$file" ]; then
        value="$(grep -E "^${key}=" "$file" | tail -n 1 | cut -d= -f2- || true)"
        value="${value%\"}"; value="${value#\"}"
        value="${value%\'}"; value="${value#\'}"
    fi
    printf '%s' "$value"
}

DB_HOST="$(env_value DB_HOST)"; DB_HOST="${DB_HOST:-127.0.0.1}"
DB_PORT="$(env_value DB_PORT)"; DB_PORT="${DB_PORT:-3306}"
DB_NAME="$(env_value DB_DATABASE)"; DB_NAME="${DB_NAME:-meme_studio}"
DB_USER="$(env_value DB_USERNAME)"; DB_USER="${DB_USER:-root}"
DB_PASS="$(env_value DB_PASSWORD)"

command -v mysql >/dev/null 2>&1 || { echo "restore: mysql client not found" >&2; exit 1; }
command -v tar >/dev/null 2>&1 || { echo "restore: tar not found" >&2; exit 1; }

echo "restore: backup   $BACKUP"
echo "restore: database $DB_NAME@$DB_HOST (WILL BE OVERWRITTEN)"
echo "restore: uploads  $ROOT/storage/uploads (WILL BE REPLACED)"
grep '^meme_studio_backup=\|^created=' "$BACKUP/MANIFEST.txt" || true

if [ "$FORCE" -ne 1 ]; then
    printf 'Type RESTORE to confirm: '
    read -r answer
    [ "$answer" = "RESTORE" ] || { echo "restore: aborted (answer was not RESTORE)" >&2; exit 1; }
fi

# 1. Database. The dump was made with --single-transaction; importing it
# replaces every table in DB_NAME (DROP+CREATE per table in the dump).
echo "restore: importing database..."
gunzip -c "$BACKUP/database.sql.gz" | MYSQL_PWD="$DB_PASS" mysql \
    --host="$DB_HOST" --port="$DB_PORT" --user="$DB_USER" "$DB_NAME"
echo "restore: database imported"

# 2. Uploads. Extract into a temp dir first, then swap, so a corrupt
# archive never leaves storage/uploads/ half-replaced.
if [ -f "$BACKUP/uploads.tar.gz" ]; then
    TMP="$(mktemp -d)"
    trap 'rm -rf "$TMP"' EXIT
    tar -xzf "$BACKUP/uploads.tar.gz" -C "$TMP"
    [ -d "$TMP/uploads" ] || { echo "restore: uploads.tar.gz has no uploads/ top directory" >&2; exit 1; }
    rm -rf "$ROOT/storage/uploads"
    mkdir -p "$ROOT/storage"
    mv "$TMP/uploads" "$ROOT/storage/uploads"
    echo "restore: uploads replaced"
else
    echo "restore: WARNING no uploads.tar.gz in backup — files NOT restored" >&2
fi

echo "restore: OK — verify with docs/ACCEPTANCE.md §M7 backup-restore steps before going live."
