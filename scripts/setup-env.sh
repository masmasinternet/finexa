#!/usr/bin/env bash
# ======================================================================
#  Finexa - pengisian file .env (terpisah dari installer)
#
#  Menanyakan pengaturan aplikasi, database (server DB TERPISAH) dan email,
#  lalu menulis file .env. Bisa dijalankan ulang kapan saja untuk mengubah
#  nilai; tekan Enter untuk memakai nilai yang sudah ada.
#  APP_KEY TIDAK dibuat di sini -> pakai: bash scripts/generate-key.sh
#
#  Pemakaian (dari folder aplikasi):  bash scripts/setup-env.sh
# ======================================================================
set -euo pipefail
APP_DIR="$(cd "$(dirname "$0")/.." && pwd)"
ENV_FILE=${ENV_FILE:-$APP_DIR/.env}
TEMPLATE=$APP_DIR/.env.example
cd "$APP_DIR"

[ -f "$TEMPLATE" ] || { echo "File .env.example tidak ditemukan."; exit 1; }
if [ ! -f "$ENV_FILE" ]; then
  ( umask 027; cp "$TEMPLATE" "$ENV_FILE" )
  echo "File .env dibuat dari .env.example."
else
  BAK="$ENV_FILE.bak.$(date +%Y%m%d-%H%M%S)"; cp -p "$ENV_FILE" "$BAK"; chmod 600 "$BAK"
  echo "File .env sudah ada; cadangan dibuat (.env.bak.*). Nilai lama menjadi bawaan."
fi

get() { grep -E "^$1=" "$ENV_FILE" | tail -1 | cut -d= -f2- | sed -e 's/^"//' -e 's/"$//' || true; }
set_val() {  # set_val KEY VALUE  (nilai selalu diberi tanda kutip bila berisi spasi/karakter khusus)
  local k=$1 v=$2 line tmp
  if [[ "$v" =~ [[:space:]\#\$\"\'\\] ]] || [ -z "$v" ]; then
    v=${v//\\/\\\\}; v=${v//\"/\\\"}; v=${v//\$/\\\$}; line="$k=\"$v\""
  else
    line="$k=$v"
  fi
  tmp=$(mktemp "$APP_DIR/.env.tmp.XXXXXX")
  if grep -qE "^$k=" "$ENV_FILE"; then
    awk -v k="$k" -v l="$line" 'BEGIN{d=0} index($0, k"=")==1 { if(!d){print l; d=1}; next } {print}' "$ENV_FILE" > "$tmp"
  else
    cat "$ENV_FILE" > "$tmp"; echo "$line" >> "$tmp"
  fi
  chmod --reference="$ENV_FILE" "$tmp" 2>/dev/null || true
  chown --reference="$ENV_FILE" "$tmp" 2>/dev/null || true
  mv -f "$tmp" "$ENV_FILE"
}
ask() {  # ask KEY "Pertanyaan" [bawaan-bila-kosong]
  local k=$1 q=$2 def cur ans
  cur=$(get "$k"); def=${cur:-${3:-}}
  read -rp "$q [${def}]: " ans
  set_val "$k" "${ans:-$def}"
}
ask_secret() {
  local k=$1 q=$2 cur ans
  cur=$(get "$k")
  if [ -n "$cur" ] && [ "$cur" != "null" ]; then
    read -rsp "$q [Enter = tetap]: " ans; echo
  else
    read -rsp "$q: " ans; echo
  fi
  [ -n "$ans" ] && set_val "$k" "$ans" || true
}

echo
echo "== 1. Aplikasi =="
ask APP_URL "URL aplikasi (mis. https://fin.domainanda.id)" "http://localhost"
ask APP_ENV "Mode (production/local)" "production"
[ "$(get APP_ENV)" = "production" ] && set_val APP_DEBUG false

echo
echo "== 2. Database (server DB terpisah) =="
echo "   Isi IP / hostname server database. Aplikasi TIDAK memasang database sendiri."
while :; do
  ask DB_HOST "Host/IP server database" ""
  h=$(get DB_HOST)
  if [ -z "$h" ]; then echo "   ! Host database wajib diisi."; continue; fi
  if [ "$h" = "127.0.0.1" ] || [ "$h" = "localhost" ]; then
    read -rp "   Database di server ini juga (bukan server terpisah)? [y/N]: " yn
    [[ "$yn" =~ ^[yY] ]] || continue
  fi
  break
done
ask DB_PORT "Port database" "3306"
ask DB_DATABASE "Nama database" "finexa"
ask DB_USERNAME "User database" "finexa"
ask_secret DB_PASSWORD "Password database"
read -rp "Koneksi ke DB memakai SSL? Isi path file CA atau kosongkan [$(get MYSQL_ATTR_SSL_CA)]: " ca
[ -n "$ca" ] && set_val MYSQL_ATTR_SSL_CA "$ca"

echo
echo "== 3. Email (lupa password) =="
ask MAIL_MAILER "Pengirim email (smtp / log=tidak dikirim, untuk uji coba)" "log"
if [ "$(get MAIL_MAILER)" = "smtp" ]; then
  ask MAIL_HOST "SMTP host" ""
  ask MAIL_PORT "SMTP port" "587"
  ask MAIL_USERNAME "SMTP user" ""
  ask_secret MAIL_PASSWORD "SMTP password"
  ask MAIL_FROM_ADDRESS "Alamat pengirim" "noreply@domainanda.id"
fi

echo
echo "== 4. Data awal =="
ask DEFAULT_EMAIL_DOMAIN "Domain email akun bawaan (admin@<domain>)" "finexa.local"
ask_secret DEFAULT_PASSWORD "Password awal akun bawaan (kosong = tetap)"
read -rp "Isi data contoh transaksi ±2 bulan? (true/false) [$(get SEED_DEMO)]: " demo
[ -n "$demo" ] && set_val SEED_DEMO "$demo"

chmod 640 "$ENV_FILE" 2>/dev/null || true
echo
echo "== .env tersimpan: $ENV_FILE =="
if grep -qE '^APP_KEY=base64:' "$ENV_FILE"; then
  echo "APP_KEY sudah ada."
else
  echo "Langkah berikut: bash scripts/generate-key.sh   (membuat APP_KEY)"
fi
echo "Lalu: bash install.sh"
