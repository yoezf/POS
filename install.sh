#!/usr/bin/env bash
# Install Hormone Growth on a server, from the app folder:
#   1. Create an empty MySQL database and user for this business.
#   2. cp .env.example .env   then fill APP_URL, DB_DATABASE, DB_USERNAME, DB_PASSWORD.
#   3. bash install.sh --username=pemilik
# The owner password is printed at the end (or pass --password=...).
# Updates later: bash deploy.sh
set -euo pipefail
cd "$(dirname "$0")"

if [ ! -f .env ]; then
    cp .env.example .env
    echo "File .env dibuat dari .env.example. Isi APP_URL dan data database di .env, lalu jalankan lagi: bash install.sh"
    exit 1
fi

composer install --no-dev --optimize-autoloader --no-interaction

# A key per business: sessions and anything encrypted are tied to it.
if ! grep -qE '^APP_KEY=base64:' .env; then
    php artisan key:generate --force
fi

php artisan pos:install "$@"
php artisan optimize

for web_user in www www-data; do
    if id "$web_user" >/dev/null 2>&1; then
        chown -R "$web_user:$web_user" storage bootstrap/cache
        break
    fi
done
chmod -R ug+rwX storage bootstrap/cache

echo
echo "Langkah terakhir: jadwalkan cadangan harian. Tambahkan baris ini ke cron (aaPanel: Cron > Shell Script, tiap menit):"
echo "  * * * * * cd $(pwd) && php artisan schedule:run >> /dev/null 2>&1"
