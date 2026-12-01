#!/usr/bin/env bash
# Sanad store: Laravel 11 + Filament 3 + Tailwind 3 + Alpine.
# Run from the folder that CONTAINS this sanad-store folder:  bash sanad-store/install.sh
set -euo pipefail

OVERLAY="$(cd "$(dirname "$0")" && pwd)"
APP="${1:-sanad}"

echo "▸ 1/7 Laravel 11"
composer create-project laravel/laravel:"^11.0" "$APP"
cd "$APP"

echo "▸ 2/7 Filament 3"
composer require filament/filament:"^3.2" -W
php artisan filament:install --panels --no-interaction

echo "▸ 3/7 copy Sanad files over the fresh app"
rsync -a --exclude install.sh --exclude README.md "$OVERLAY"/ ./

echo "▸ 4/7 .env (Arabic + Cairo time)"
sed -i.bak \
  -e 's/^APP_NAME=.*/APP_NAME="Sanad"/' \
  -e 's/^APP_LOCALE=.*/APP_LOCALE=ar/' \
  -e 's/^APP_FAKER_LOCALE=.*/APP_FAKER_LOCALE=ar_EG/' .env
grep -q '^APP_TIMEZONE=' .env && sed -i.bak 's#^APP_TIMEZONE=.*#APP_TIMEZONE=Africa/Cairo#' .env || echo 'APP_TIMEZONE=Africa/Cairo' >> .env
grep -q '^FILAMENT_FILESYSTEM_DISK=' .env || echo 'FILAMENT_FILESYSTEM_DISK=public' >> .env
rm -f .env.bak

echo "▸ 5/7 database"
php artisan notifications:table || true
php artisan migrate --seed --force
php artisan storage:link

echo "▸ 6/7 front-end (Tailwind)"
npm install
npm run build

echo "▸ 7/7 create the first dashboard user"
php artisan make:filament-user

echo ""
echo "✓ Done.  php artisan serve  →  store: http://127.0.0.1:8000   dashboard: http://127.0.0.1:8000/admin"
