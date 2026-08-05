#!/bin/sh
set -e

mkdir -p /app/logs /app/storage
chmod -R 777 /app/logs /app/storage 2>/dev/null || true

exec php -S 0.0.0.0:8080 -t public public/router.php
