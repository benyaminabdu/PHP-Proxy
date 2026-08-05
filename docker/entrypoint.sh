#!/bin/sh
set -e

mkdir -p /app/logs
chmod -R 777 /app/logs 2>/dev/null || true

if [ ! -f /app/.env ] && [ -f /app/.env.example ]; then
  cp /app/.env.example /app/.env
fi

exec php -S 0.0.0.0:8080 -t public public/router.php
