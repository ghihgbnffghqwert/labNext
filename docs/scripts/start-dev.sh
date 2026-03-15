#!/usr/bin/env bash
# Запуск додатку в режимі розробки (вбудований PHP-сервер).
# Використання: з кореня проєкту виконати ./docs/scripts/start-dev.sh або bash docs/scripts/start-dev.sh

set -e
cd "$(dirname "$0")/../.."
PORT="${PORT:-8765}"
echo "Запуск dev-сервера на http://localhost:$PORT"
echo "Зупинити: Ctrl+C"
exec php -S "0.0.0.0:$PORT"
