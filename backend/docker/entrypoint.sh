#!/bin/sh
# Disiapkan setiap container backend menyala: dependensi, .env, APP_KEY, lalu migrate.
set -e

cd /var/www/html

# Cepat kalau tidak ada yang berubah; menyusul otomatis setelah composer.lock berubah di git pull.
composer install --no-interaction --prefer-dist --no-progress

if [ ! -f .env ]; then
    cp .env.example .env
    echo "backend/.env dibuat dari .env.example"
fi

if ! grep -q '^APP_KEY=base64:' .env; then
    php artisan key:generate --no-interaction
fi

# Database kosong: memuat skema SIMRS dari dump, lalu menjalankan semua migration.
php artisan migrate --force --no-interaction

if [ "${BIGSIRS_SEED_DEMO:-0}" = "1" ]; then
    php artisan db:seed --class=DevelopmentSeeder --no-interaction
fi

exec "$@"
