#!/bin/sh
set -eu

if [ -n "${APP_KEY:-}" ] && [ "${APP_KEY#base64:}" = "$APP_KEY" ]; then
    export APP_KEY="base64:${APP_KEY}"
fi

host="${DB_HOST:-127.0.0.1}"
port="${DB_PORT:-3306}"
attempt=0
until php -r '$s=@fsockopen($argv[1], (int)$argv[2], $errno, $errstr, 2); if ($s) { fclose($s); exit(0); } exit(1);' "$host" "$port"; do
    attempt=$((attempt + 1))
    if [ "$attempt" -ge 60 ]; then
        echo "Database did not become available at ${host}:${port}" >&2
        exit 1
    fi
    sleep 2
done

php artisan migrate --force
php artisan queue:work --tries=1 --timeout=300 --sleep=3 &
php artisan schedule:work &
exec php artisan serve --host=0.0.0.0 --port="${PORT:-10000}"
