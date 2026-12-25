#!/usr/bin/env bash
# ======================================================================
#  Finexa - pembaruan aplikasi yang sudah terpasang (data tetap aman)
#  Pemakaian (sebagai root), dari folder hasil ekstrak versi baru:
#     tar -xzf finexa-v2.0.tar.gz && cd finexa && bash update.sh
#  Skrip ini tidak memasang/mengubah Nginx, PHP, MariaDB atau firewall.
#  Opsional: APP_DIR=/lokasi/lain bash update.sh
# ======================================================================
set -e
SRC="$(cd "$(dirname "$0")" && pwd)"
APP_DIR=${APP_DIR:-/var/www/finexa}

[ "$(id -u)" = "0" ] || { echo "Jalankan sebagai root (su -)."; exit 1; }
[ -f "$APP_DIR/.env" ] || { echo "Instalasi lama tidak ditemukan di $APP_DIR (file .env tidak ada)."; exit 1; }
[ "$SRC" != "$APP_DIR" ] || { echo "Jalankan dari folder ekstrak versi baru, bukan dari $APP_DIR."; exit 1; }

STAMP=$(date +%Y%m%d-%H%M%S)
BACKUP=/root/finexa-backup-$STAMP
mkdir -p "$BACKUP"
echo "== Finexa Update =="

# 1. Cadangan database & kode lama
echo "-- [1/5] Mencadangkan ke $BACKUP ..."
cd "$APP_DIR"
DBH=$(grep '^DB_HOST=' .env | cut -d= -f2- | tr -d '"'); DBP=$(grep '^DB_PORT=' .env | cut -d= -f2- | tr -d '"')
DBN=$(grep '^DB_DATABASE=' .env | cut -d= -f2- | tr -d '"'); DBU=$(grep '^DB_USERNAME=' .env | cut -d= -f2- | tr -d '"')
DBW=$(grep '^DB_PASSWORD=' .env | cut -d= -f2- | tr -d '"')
if command -v mysqldump >/dev/null 2>&1 || command -v mariadb-dump >/dev/null 2>&1; then
  DUMP=$(command -v mariadb-dump || command -v mysqldump)
  MYSQL_PWD="$DBW" "$DUMP" -h"$DBH" -P"${DBP:-3306}" -u"$DBU" --single-transaction --no-tablespaces "$DBN" > "$BACKUP/database.sql" \
    && echo "   Database dicadangkan: $BACKUP/database.sql" \
    || echo "   ! Gagal mencadangkan database (lanjut). Sebaiknya cadangkan manual."
else
  echo "   ! mysqldump tidak ada; lewati cadangan database."
fi
tar -czf "$BACKUP/app.tar.gz" --exclude=./vendor --exclude=./storage/framework -C "$APP_DIR" .
echo "   Kode & file unggahan dicadangkan: $BACKUP/app.tar.gz"

# 2. Salin versi baru (kecuali .env dan storage)
echo "-- [2/5] Menyalin versi baru..."
command -v rsync >/dev/null 2>&1 || { echo "   ! rsync belum terpasang (apt install rsync), lalu ulangi."; exit 1; }
php artisan down --retry=30 >/dev/null 2>&1 || true
rsync -a --delete \
  --exclude='.env' --exclude='.env.bak.*' --exclude='storage/' --exclude='public/storage' \
  "$SRC"/ "$APP_DIR"/
# folder storage baru (bila ada) ditambahkan tanpa menimpa isi lama
rsync -a --ignore-existing "$SRC/storage/" "$APP_DIR/storage/"

# 3. Migrasi database (hanya menambah tabel/kolom baru)
echo "-- [3/5] Memperbarui struktur database..."
cd "$APP_DIR"
php artisan config:clear >/dev/null
bash scripts/generate-key.sh --check >/dev/null || { echo "   ! APP_KEY tidak valid. Jalankan: bash scripts/generate-key.sh"; php artisan up >/dev/null 2>&1; exit 1; }
php artisan finexa:db-check >/dev/null || { echo "   ! Tidak bisa terhubung ke server database (cek DB_* di .env)."; php artisan up >/dev/null 2>&1; exit 1; }
set +e; php artisan finexa:db-check --ids; IDS=$?; set -e
if [ "$IDS" = "2" ]; then
  echo
  echo "   v2.0 memakai ID acak (ULID) di semua tabel. Database lama masih memakai ID angka,"
  echo "   jadi database harus dibuat ulang (SEMUA DATA DIHAPUS, diganti data awal)."
  echo "   Cadangan database lama: $BACKUP/database.sql"
  read -rp "   Ketik RESET untuk membuat ulang database sekarang: " ok
  if [ "$ok" != "RESET" ]; then
    echo "   Dibatalkan. Kode baru sudah tersalin tetapi database belum diubah; aplikasi tetap dalam mode perawatan."
    echo "   Jalankan nanti: cd $APP_DIR && php artisan migrate:fresh --seed --force && php artisan up"
    exit 1
  fi
  php artisan migrate:fresh --seed --force
else
  php artisan migrate --force
fi
php artisan db:seed --class=FinanceMasterSeeder --force >/dev/null 2>&1 || true

# 4. Cache & tautan storage
echo "-- [4/5] Membersihkan cache..."
[ -L public/storage ] && rm -f public/storage   # tautan lama yang salah arah
php artisan storage:link >/dev/null 2>&1 || true
php artisan optimize:clear >/dev/null
php artisan optimize >/dev/null

# 5. Izin folder
echo "-- [5/5] Mengatur izin folder..."
if id www-data >/dev/null 2>&1; then
  chown -R root:www-data "$APP_DIR"
  chown -R www-data:www-data "$APP_DIR/storage" "$APP_DIR/bootstrap/cache"
  chmod 640 "$APP_DIR/.env"
fi
php artisan up >/dev/null 2>&1 || true

echo
echo "== Pembaruan selesai =="
echo "Cadangan tersimpan di $BACKUP"
echo "Bila ada masalah, kembalikan dengan:"
echo "   cd $APP_DIR && tar -xzf $BACKUP/app.tar.gz && mysql -u$DBU -p $DBN < $BACKUP/database.sql"
