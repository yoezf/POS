#!/usr/bin/env bash
# Update this server to the latest code:  bash deploy.sh   (from the app folder)
set -euo pipefail
cd "$(dirname "$0")"

git pull --ff-only
composer install --no-dev --optimize-autoloader --no-interaction
php artisan migrate --force
php artisan db:seed --class=RolesSeeder --force
php artisan optimize

for web_user in www www-data; do
    if id "$web_user" >/dev/null 2>&1; then
        chown -R "$web_user:$web_user" storage bootstrap/cache
        break
    fi
done
echo "Selesai."
