#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
BACKUP_DIR="${BACKUP_DIR:-storage/app/private/backups}"
STAMP="$(date +%Y%m%d-%H%M%S)"

if [ -f "$ROOT_DIR/.env" ]; then
  set -a
  # shellcheck disable=SC1091
  source "$ROOT_DIR/.env"
  set +a
fi

DB_HOST="${DB_HOST:-127.0.0.1}"
DB_PORT="${DB_PORT:-3306}"
DB_DATABASE="${DB_DATABASE:-}"
DB_USERNAME="${DB_USERNAME:-}"
DB_PASSWORD="${DB_PASSWORD:-}"

if [[ "$BACKUP_DIR" != /* ]]; then
  BACKUP_DIR="$ROOT_DIR/$BACKUP_DIR"
fi

mkdir -p "$BACKUP_DIR"

if [ -z "$DB_DATABASE" ] || [ -z "$DB_USERNAME" ]; then
  echo "DB_DATABASE/DB_USERNAME não configurados." >&2
  exit 1
fi

MYSQL_PWD="$DB_PASSWORD" mysqldump \
  --host="$DB_HOST" \
  --port="$DB_PORT" \
  --user="$DB_USERNAME" \
  --no-tablespaces \
  --single-transaction \
  --routines \
  --triggers \
  "$DB_DATABASE" | gzip > "$BACKUP_DIR/database-$STAMP.sql.gz"

tar --exclude='private/backups' -czf "$BACKUP_DIR/private-storage-$STAMP.tar.gz" -C "$ROOT_DIR/storage/app" private

sha256sum "$BACKUP_DIR/database-$STAMP.sql.gz" "$BACKUP_DIR/private-storage-$STAMP.tar.gz" > "$BACKUP_DIR/backup-$STAMP.sha256"

cat > "$BACKUP_DIR/backup-$STAMP.manifest" <<MANIFEST
timestamp=$STAMP
database=$DB_DATABASE
database_file=database-$STAMP.sql.gz
storage_file=private-storage-$STAMP.tar.gz
checksum_file=backup-$STAMP.sha256
MANIFEST

find "$BACKUP_DIR" -type f -mtime +"${BACKUP_RETENTION_DAYS:-14}" -delete

echo "Backup concluído em $BACKUP_DIR"
