#!/usr/bin/env bash
# ======================================================================
#  Finexa - installer aplikasi
#
#  Skrip ini TIDAK memasang Nginx, PHP, MariaDB maupun firewall.
#  Server web, PHP-FPM dan server database disiapkan sendiri lebih dulu
#  (contoh konfigurasi ada di folder docs/). Skrip ini hanya:
#    cek PHP & ekstensi -> cek .env & APP_KEY -> uji koneksi DB terpisah
#    -> buat tabel -> data awal -> storage link -> cache -> izin folder.
#
#  Urutan pemakaian (dari folder aplikasi, mis. /var/www/finexa):
#     bash scripts/setup-env.sh      # isi .env (DB, URL, email)
#     bash scripts/generate-key.sh   # APP_KEY custom, hanya ke .env
#     bash install.sh
# ======================================================================
set -euo pipefail
cd "$(dirname "$0")"
APP_DIR=$(pwd)
WEB_USER=${WEB_USER:-www-data}

fail() { echo; echo "  ✗ $*"; exit 1; }
ok()   { echo "  ✓ $*"; }

echo "== Finexa Installer =="

# 1. PHP
echo "-- [1/6] Memeriksa PHP"
command -v php >/dev/null 2>&1 || fail "PHP belum terpasang. Pasang PHP 8.3+ (lihat docs/PANDUAN-SERVER.md)."
[ "$(php -r 'echo PHP_VERSION_ID;')" -ge 80300 ] || fail "PHP $(php -r 'echo PHP_VERSION;') terlalu lama. Butuh 8.3+."
missing=""
for ext in pdo_mysql mbstring openssl tokenizer xml ctype fileinfo curl; do
  php -r "exit(extension_loaded('$ext')?0:1);" || missing="$missing $ext"
done
[ -z "$missing" ] || fail "Ekstensi PHP wajib belum aktif:$missing"
for ext in intl gd zip bcmath; do
  php -r "exit(extension_loaded('$ext')?0:1);" || echo "  ! Ekstensi PHP '$ext' disarankan (tidak wajib)."
done
ok "PHP $(php -r 'echo PHP_VERSION;') dan ekstensi lengkap"

# 2. .env
echo "-- [2/6] Memeriksa .env"
[ -f .env ] || fail "File .env belum ada. Jalankan: bash scripts/setup-env.sh"
dbhost=$(grep -E '^DB_HOST=' .env | cut -d= -f2- | tr -d '"' || true)
[ -n "$dbhost" ] || fail "DB_HOST di .env kosong. Jalankan: bash scripts/setup-env.sh"
ok ".env ada (database di $dbhost)"

# 3. APP_KEY (custom, dibuat oleh scripts/generate-key.sh)
echo "-- [3/6] Memeriksa APP_KEY"
bash scripts/generate-key.sh --check >/dev/null || fail "APP_KEY belum ada / tidak valid. Jalankan: bash scripts/generate-key.sh"
ok "APP_KEY valid"

# 4. Koneksi database
echo "-- [4/6] Menguji koneksi ke server database"
php artisan config:clear >/dev/null 2>&1 || true
if ! php artisan finexa:db-check; then
  fail "Tidak bisa terhubung ke database. Periksa DB_* di .env, GRANT user di server DB, dan firewall port 3306 di server DB."
fi

# 5. Tabel & data awal
echo "-- [5/6] Membuat tabel & data awal"
php artisan migrate --force
if [ "$(php artisan finexa:db-check --users)" = "0" ]; then
  php artisan db:seed --force
  ok "Data awal dibuat"
else
  ok "Data sudah ada, seeder dilewati"
fi

# 6. Storage, cache, izin
echo "-- [6/6] Storage, cache & izin folder"
mkdir -p storage/framework/{cache/data,sessions,views,testing} storage/logs storage/app/public storage/app/private bootstrap/cache
[ -L public/storage ] && rm -f "$APP_DIR/public/storage"
php artisan storage:link >/dev/null 2>&1 || true
php artisan optimize >/dev/null
chmod -R ug+rwX storage bootstrap/cache
if [ "$(id -u)" = "0" ] && id "$WEB_USER" >/dev/null 2>&1; then
  chown -R root:"$WEB_USER" "$APP_DIR"
  chown -R "$WEB_USER":"$WEB_USER" storage bootstrap/cache
  chmod 640 .env
fi
ok "Selesai"

dom=$(grep -E '^DEFAULT_EMAIL_DOMAIN=' .env | cut -d= -f2- | tr -d '"' || true)
echo
echo "== Instalasi aplikasi selesai =="
echo "Login awal : admin@${dom:-finexa.local} (password = DEFAULT_PASSWORD di .env). Segera ganti."
echo "Document root web server: $APP_DIR/public"
echo "Contoh konfigurasi Nginx : docs/nginx-finexa.conf.example"
