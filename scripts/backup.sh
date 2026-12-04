#!/usr/bin/env bash
# Meme Studio — backup.sh (M7, PRD §17: automated DB + file backup at
# least daily, retained at least 7 days, with a tested restore step).
#
# What it backs up:
#   1. The MySQL database (mysqldump, --single-transaction for a
#      consistent snapshot without locking the shop out).
#   2. storage/uploads/ (private shop files) as a tar.gz.
# Where: <project>/backups/<YYYY-MM-DD_HHMMSS>/ (override with BACKUP_DIR).
# Retention: backups older than 7 days are deleted (override with
# RETENTION_DAYS; set to 0 to keep everything). Keep an off-server copy
# of the backups directory — a backup on the same disk does not survive
# a disk failure (see README.md "Backup & restore").
#
# Usage (from the project root, or anywhere — the script finds its root):
#   bash scripts/backup.sh
#   BACKUP_DIR=/var/backups/meme-studio RETENTION_DAYS=14 bash scripts/backup.sh
# Schedule (Windows XAMPP: Task Scheduler running Git Bash; Linux: cron):
#   0 2 * * * /bin/bash /path/to/meme-studio/scripts/backup.sh
# DB credentials come from .env (never from arguments, never echoed).
# Exit code is non-zero on any failure; nothing is deleted on failure.
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
BACKUP_DIR="${BACKUP_DIR:-$ROOT/backups}"
RETENTION_DAYS="${RETENTION_DAYS:-7}"
STAMP="$(date +%Y-%m-%d_%H%M%S)"
DEST="$BACKUP_DIR/$STAMP"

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

command -v mysqldump >/dev/null 2>&1 || { echo "backup: mysqldump not found (MySQL client tools missing)" >&2; exit 1; }
command -v tar >/dev/null 2>&1 || { echo "backup: tar not found" >&2; exit 1; }
[ -f "$ROOT/.env" ] || { echo "backup: $ROOT/.env missing — copy .env.example to .env first" >&2; exit 1; }

mkdir -p "$DEST"
echo "backup: writing to $DEST"

# 1. Database dump. MYSQL_PWD avoids the password on the command line
# (it would otherwise show in the process list).
MYSQL_PWD="$DB_PASS" mysqldump \
    --host="$DB_HOST" --port="$DB_PORT" --user="$DB_USER" \
    --single-transaction --routines --events \
    "$DB_NAME" > "$DEST/database.sql"
gzip -f "$DEST/database.sql"
echo "backup: database dumped ($DB_NAME)"

# 2. Private uploads. storage/uploads/ is the only user-data directory
# outside the DB; public/uploads/ holds no user files (see .gitignore).
if [ -d "$ROOT/storage/uploads" ]; then
    tar -czf "$DEST/uploads.tar.gz" -C "$ROOT/storage" uploads
    echo "backup: uploads archived"
else
    echo "backup: WARNING storage/uploads/ missing — skipping files" >&2
fi

# 3. Manifest (what, when, how big) — the restore script checks it.
{
    echo "meme_studio_backup=$STAMP"
    echo "database=$DB_NAME"
    echo "created=$(date -u +%Y-%m-%dT%H:%M:%SZ)"
    ls -lh "$DEST" | awk '{print "file=" $9 " size=" $5}'
} > "$DEST/MANIFEST.txt"

# 4. Retention: delete backup directories older than RETENTION_DAYS.
if [ "$RETENTION_DAYS" -gt 0 ] 2>/dev/null; then
    find "$BACKUP_DIR" -mindepth 1 -maxdepth 1 -type d -mtime "+$RETENTION_DAYS" -print -exec rm -rf {} + || true
    echo "backup: pruned backups older than $RETENTION_DAYS days"
fi

echo "backup: OK — $DEST"
ls -lh "$DEST"
