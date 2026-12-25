#!/usr/bin/env bash
# ======================================================================
#  Finexa - deploy dari Git (pengganti SCP)
#
#  Dijalankan DI SERVER APLIKASI, di folder hasil `git clone`:
#     cd /var/www/finexa && bash scripts/deploy.sh
#  Opsi:  BRANCH=main  WEB_USER=www-data  SKIP_BACKUP=1
#
#  Langkah: cek folder bersih -> tarik commit terbaru -> composer --no-dev
#  -> (cadangan DB bila ada migrasi baru) -> migrate -> cache -> izin folder.
#  .env dan storage/ tidak pernah disentuh. Tidak mengubah Nginx/PHP/DB/firewall.
# ======================================================================
set -euo pipefail
cd "$(dirname "$0")/.."
APP_DIR=$(pwd)
BRANCH=${BRANCH:-main}
WEB_USER=${WEB_USER:-www-data}

say() { echo "-- $*"; }
fail() { echo "  ✗ $*"; exit 1; }

[ -d .git ] || fail "Folder ini bukan hasil git clone. Lihat docs/UPDATE-VSCODE-CLAUDE.md."
[ -f .env ] || fail "File .env belum ada (bash scripts/setup-env.sh)."
command -v composer >/dev/null 2>&1 || fail "composer belum terpasang di server."
git config --global --add safe.directory "$APP_DIR" 2>/dev/null || true
git config core.fileMode false   # chmod storage/ bukan perubahan kode

# Jangan timpa perubahan yang dibuat langsung di server
if [ -n "$(git status --porcelain --untracked-files=no)" ]; then
  git status --short --untracked-files=no
  fail "Ada file yang diubah langsung di server. Ubah lewat VS Code + git push, lalu di server: git checkout -- . (membuang perubahan server)."
fi

OLD=$(git rev-parse --short HEAD)
say "Menarik versi terbaru ($BRANCH)"
git fetch --quiet origin "$BRANCH"
NEW=$(git rev-parse --short "origin/$BRANCH")
if [ "$OLD" = "$NEW" ] && [ "${FORCE:-}" != "1" ]; then
  echo "  Sudah versi terbaru ($NEW). Tidak ada yang diubah. (FORCE=1 untuk tetap menjalankan)"
  exit 0
fi
git log --oneline "$OLD..origin/$BRANCH" | sed 's/^/   + /' | head -20

php artisan down --retry=15 >/dev/null 2>&1 || true
trap 'php artisan up >/dev/null 2>&1 || true' EXIT

git merge --ff-only --quiet "origin/$BRANCH" || fail "Tidak bisa fast-forward (riwayat berbeda). Hubungi pengembang."

say "Dependensi PHP"
composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader --quiet

say "Memeriksa APP_KEY & database"
bash scripts/generate-key.sh --check >/dev/null || fail "APP_KEY tidak valid (bash scripts/generate-key.sh)."
php artisan config:clear >/dev/null
php artisan finexa:db-check >/dev/null || fail "Tidak bisa terhubung ke server database."
set +e; php artisan finexa:db-check --ids; IDS=$?; set -e
[ "$IDS" = "2" ] && fail "Database masih ID angka (v1.x). Jalankan sekali: bash update.sh dari paket v2.0, atau php artisan migrate:fresh --seed --force."

if php artisan migrate:status --pending 2>/dev/null | grep -q "Pending"; then
  if [ "${SKIP_BACKUP:-}" != "1" ] && command -v mariadb-dump >/dev/null 2>&1; then
    BK=/root/finexa-backup-$(date +%Y%m%d-%H%M%S); mkdir -p "$BK"
    envv() { grep -E "^$1=" .env | cut -d= -f2- | sed -e 's/^"//' -e 's/"$//'; }
    MYSQL_PWD="$(envv DB_PASSWORD)" mariadb-dump -h"$(envv DB_HOST)" -P"$(envv DB_PORT)" -u"$(envv DB_USERNAME)" \
      --single-transaction --no-tablespaces "$(envv DB_DATABASE)" > "$BK/database.sql" \
      && echo "   Cadangan DB sebelum migrasi: $BK/database.sql" \
      || echo "   ! Cadangan DB gagal (lanjut)."
  fi
  say "Migrasi database"
  php artisan migrate --force
fi

say "Cache & izin folder"
mkdir -p storage/framework/{cache/data,sessions,views,testing} storage/logs storage/app/public storage/app/private bootstrap/cache
[ -L public/storage ] || php artisan storage:link >/dev/null 2>&1 || true
php artisan optimize:clear >/dev/null
php artisan optimize >/dev/null
if [ "$(id -u)" = "0" ] && id "$WEB_USER" >/dev/null 2>&1; then
  chown -R "$WEB_USER":"$WEB_USER" storage bootstrap/cache
  chmod 640 .env
fi

echo
echo "== Deploy selesai: $OLD -> $NEW (versi aplikasi $(php -r 'require "vendor/autoload.php"; echo App\Support\AppInfo::VERSION;')) =="
echo "Kembali ke versi sebelumnya bila perlu:"
echo "  git reset --hard $OLD && composer install --no-dev -o -q && php artisan optimize"
echo "  (struktur DB tidak dikembalikan; pulihkan dari cadangan /root/finexa-backup-* bila ada migrasi)"
