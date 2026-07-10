#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"

usage() {
  echo "Uso: scripts/restore.sh <database.sql.gz> [private-storage.tar.gz]" >&2
  exit 1
}

DB_BACKUP="${1:-}"
STORAGE_BACKUP="${2:-}"

[ -n "$DB_BACKUP" ] || usage
[ -f "$DB_BACKUP" ] || { echo "Backup de banco não encontrado: $DB_BACKUP" >&2; exit 1; }

if [ -n "$STORAGE_BACKUP" ] && [ ! -f "$STORAGE_BACKUP" ]; then
  echo "Backup de storage não encontrado: $STORAGE_BACKUP" >&2
  exit 1
fi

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

if [ -z "$DB_DATABASE" ] || [ -z "$DB_USERNAME" ]; then
  echo "DB_DATABASE/DB_USERNAME não configurados." >&2
  exit 1
fi

echo "ATENÇÃO: isto irá restaurar o banco '$DB_DATABASE'."
read -r -p "Digite RESTORE para continuar: " CONFIRMATION

if [ "$CONFIRMATION" != "RESTORE" ]; then
  echo "Restauração cancelada."
  exit 1
fi

gzip -dc "$DB_BACKUP" | MYSQL_PWD="$DB_PASSWORD" mysql \
  --host="$DB_HOST" \
  --port="$DB_PORT" \
  --user="$DB_USERNAME" \
  "$DB_DATABASE"

if [ -n "$STORAGE_BACKUP" ]; then
  mkdir -p "$ROOT_DIR/storage/app"
  tar -xzf "$STORAGE_BACKUP" -C "$ROOT_DIR/storage/app"
fi

php "$ROOT_DIR/artisan" optimize:clear
php "$ROOT_DIR/artisan" nephrocore:system-check

echo "Restauração concluída."
