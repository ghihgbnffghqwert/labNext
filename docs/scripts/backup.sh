#!/usr/bin/env bash
# Приклад скрипта резервного копіювання: БД + каталог uploads.
# Налаштуйте DB_* та шляхи під своє середовище. Запускати з cron (наприклад, щодня о 02:00).
# Використання: ./docs/scripts/backup.sh [каталог_для_збереження_копій]

set -e
BACKUP_DIR="${1:-./backups}"
mkdir -p "$BACKUP_DIR"
STAMP=$(date +%Y%m%d_%H%M%S)
PROJECT_ROOT="$(dirname "$0")/../.."
cd "$PROJECT_ROOT"

# Параметри БД (за потреби експортуйте або передайте інакше)
DB_HOST="${DB_HOST:-localhost}"
DB_USER="${DB_USER:-root}"
DB_NAME="${DB_NAME:-lab}"

echo "Резервна копія БД..."
mysqldump -h "$DB_HOST" -u "$DB_USER" -p"${DB_PASS:-}" --single-transaction "$DB_NAME" > "$BACKUP_DIR/db_$STAMP.sql" 2>/dev/null || echo "Пропуск дампу БД (немає доступу або MySQL не використовується)"

echo "Архів uploads..."
tar -czf "$BACKUP_DIR/uploads_$STAMP.tar.gz" -C "$PROJECT_ROOT" uploads 2>/dev/null || true

echo "Готово: $BACKUP_DIR/db_$STAMP.sql, $BACKUP_DIR/uploads_$STAMP.tar.gz"
