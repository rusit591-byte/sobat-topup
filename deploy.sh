#!/usr/bin/env bash
# Perbarui website di server setelah ada perubahan baru di GitHub.
# Jalankan dari folder proyek di server:   bash deploy.sh
set -euo pipefail

cd "$(dirname "$0")"

echo "==> Mode perawatan (pengunjung melihat halaman 'sedang diperbarui')"
php artisan down --retry=30 || true

# Apa pun yang terjadi, website dinyalakan lagi di akhir.
trap 'php artisan up' EXIT

echo "==> Ambil kode terbaru"
git pull --ff-only

echo "==> Pasang library PHP (tanpa paket khusus pengembangan)"
composer install --no-dev --optimize-autoloader --no-interaction

echo "==> Perbarui database"
php artisan migrate --force

echo "==> Bersihkan & bangun ulang cache"
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache

echo "==> Worker antrean memakai kode terbaru"
php artisan queue:restart

echo "==> Selesai"
