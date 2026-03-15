#!/usr/bin/env bash
# Приклад запуску для production: перевірка середовища та запуск через PHP вбудований сервер.
# У реальному production використовуйте Nginx/Apache + PHP-FPM або Docker.
# Використання: ./docs/scripts/start-prod.sh

set -e
cd "$(dirname "$0")/../.."
PORT="${PORT:-8765}"
export APP_ENV=production
echo "Запуск на порту $PORT (APP_ENV=$APP_ENV)"
echo "Для production рекомендовано: Nginx/Apache + PHP-FPM або docker compose up -d"
exec php -S "0.0.0.0:$PORT"
