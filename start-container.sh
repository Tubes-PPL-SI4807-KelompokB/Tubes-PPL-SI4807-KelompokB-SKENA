#!/bin/bash
# Skrip start untuk Railway (Railpack). Sama dengan bawaan Railpack untuk Laravel,
# ditambah: seeder dijalankan sekali saja saat database masih kosong (deploy pertama).
set -e

if [ "$RAILPACK_SKIP_MIGRATIONS" != "true" ]; then
  FRESH_DB=false
  php artisan migrate:status >/dev/null 2>&1 || FRESH_DB=true

  echo "Menjalankan migration ..."
  php artisan migrate --force

  if [ "$FRESH_DB" = "true" ]; then
    echo "Database baru: menjalankan seeder ..."
    php artisan db:seed --force
  fi
fi

php artisan storage:link || true
php artisan optimize:clear
php artisan optimize

echo "Menjalankan server Laravel ..."
docker-php-entrypoint --config /Caddyfile --adapter caddyfile 2>&1
