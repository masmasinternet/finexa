#!/usr/bin/env bash
# ======================================================================
#  Finexa - generator APP_KEY custom (BUKAN `php artisan key:generate`)
#
#  Kunci dibuat di server Anda sendiri dari sumber acak sistem operasi
#  (/dev/urandom, 32 byte = AES-256), lalu HANYA ditulis ke file .env.
#  Kunci tidak pernah ditulis ke .env.example, tidak dicetak ke log,
#  dan tidak ikut dalam paket aplikasi.
#
#  Pemakaian (dari folder aplikasi):
#     bash scripts/generate-key.sh              -> buat kunci acak baru, tulis ke .env
#     bash scripts/generate-key.sh --own        -> masukkan kunci milik Anda sendiri
#                                                  (format base64:..., 32 byte)
#     bash scripts/generate-key.sh --check      -> cek apakah APP_KEY di .env valid
#     bash scripts/generate-key.sh --rotate     -> ganti kunci yang sudah ada
#                                                  (kunci lama disimpan di APP_PREVIOUS_KEYS)
#  Opsi: ENV_FILE=/var/www/finexa/.env bash scripts/generate-key.sh
# ======================================================================
set -euo pipefail
APP_DIR="$(cd "$(dirname "$0")/.." && pwd)"
ENV_FILE=${ENV_FILE:-$APP_DIR/.env}
MODE=${1:-new}

die() { echo "  ! $*" >&2; exit 1; }

case "$(basename "$ENV_FILE")" in
  .env.example|*.example|*.sample|*.dist) die "Menolak menulis kunci ke $(basename "$ENV_FILE"). Kunci hanya boleh di .env." ;;
esac
[ -f "$ENV_FILE" ] || die "File $ENV_FILE belum ada. Jalankan dulu: bash scripts/setup-env.sh"
[ -w "$ENV_FILE" ] || die "File $ENV_FILE tidak bisa ditulis (jalankan sebagai pemilik file / root)."

# Kunci valid = "base64:" + base64 dari tepat 32 byte
valid_key() {
  local k=${1#base64:}
  [ "$1" != "$k" ] || return 1
  local n
  n=$(printf '%s' "$k" | base64 -d 2>/dev/null | wc -c) || return 1
  [ "$n" = "32" ]
}

current_key() { grep -E '^APP_KEY=' "$ENV_FILE" | tail -1 | cut -d= -f2- | tr -d '"' || true; }

make_key() {
  # Sumber acak kernel; tidak memakai artisan / layanan luar.
  if [ -r /dev/urandom ]; then
    printf 'base64:%s' "$(head -c 32 /dev/urandom | base64 | tr -d '\n')"
  elif command -v openssl >/dev/null 2>&1; then
    printf 'base64:%s' "$(openssl rand -base64 32 | tr -d '\n')"
  else
    die "Tidak ada /dev/urandom maupun openssl."
  fi
}

write_key() {
  local key=$1 old
  old=$(current_key)
  local tmp
  tmp=$(mktemp "$(dirname "$ENV_FILE")/.env.tmp.XXXXXX")
  chmod 600 "$tmp"
  if grep -qE '^APP_KEY=' "$ENV_FILE"; then
    awk -v k="$key" 'BEGIN{d=0} /^APP_KEY=/{ if(!d){print "APP_KEY=" k; d=1}; next } {print}' "$ENV_FILE" > "$tmp"
  elif grep -qE '^APP_ENV=' "$ENV_FILE"; then
    awk -v k="$key" '{print} /^APP_ENV=/ && !d {print "APP_KEY=" k; d=1}' "$ENV_FILE" > "$tmp"
  else
    { echo "APP_KEY=$key"; cat "$ENV_FILE"; } > "$tmp"
  fi
  if [ "${2:-}" = "rotate" ] && valid_key "$old"; then
    # Kunci lama tetap bisa membuka data/cookie terenkripsi lama
    local prev
    prev=$(grep -E '^APP_PREVIOUS_KEYS=' "$tmp" | cut -d= -f2- | tr -d '"' || true)
    prev=${prev:+$old,$prev}; prev=${prev:-$old}
    grep -vE '^APP_PREVIOUS_KEYS=' "$tmp" > "$tmp.2"
    awk -v p="$prev" '{print} /^APP_KEY=/{print "APP_PREVIOUS_KEYS=" p}' "$tmp.2" > "$tmp"
    rm -f "$tmp.2"
  fi
  # pertahankan pemilik & izin file .env
  chown --reference="$ENV_FILE" "$tmp" 2>/dev/null || true
  chmod --reference="$ENV_FILE" "$tmp" 2>/dev/null || chmod 640 "$tmp"
  mv -f "$tmp" "$ENV_FILE"
  # cache konfigurasi lama memakai kunci lama
  [ -f "$APP_DIR/bootstrap/cache/config.php" ] && rm -f "$APP_DIR/bootstrap/cache/config.php"
  return 0
}

fingerprint() { printf '%s' "$1" | { sha256sum 2>/dev/null || shasum -a 256; } | cut -c1-12; }

case "$MODE" in
  --check|check)
    k=$(current_key)
    if valid_key "$k"; then echo "APP_KEY valid (sidik jari: $(fingerprint "$k"))."; exit 0; fi
    echo "APP_KEY belum diisi atau tidak valid."; exit 1 ;;
  new|--new)
    k=$(current_key)
    if valid_key "$k"; then
      echo "APP_KEY sudah ada (sidik jari: $(fingerprint "$k")). Tidak diubah."
      echo "Untuk mengganti: bash scripts/generate-key.sh --rotate"
      exit 0
    fi
    key=$(make_key); write_key "$key"
    echo "APP_KEY baru dibuat dari /dev/urandom server ini dan ditulis ke $ENV_FILE"
    echo "Sidik jari: $(fingerprint "$key")  (kunci tidak ditampilkan)" ;;
  --own|own)
    read -rsp "Tempel kunci Anda (format base64:..., 32 byte): " key; echo
    valid_key "$key" || die "Kunci tidak valid. Contoh membuat sendiri di komputer Anda: echo \"base64:\$(head -c 32 /dev/urandom | base64)\""
    write_key "$key" rotate
    echo "Kunci Anda ditulis ke $ENV_FILE (sidik jari: $(fingerprint "$key"))." ;;
  --rotate|rotate)
    echo "PERHATIAN: semua pengguna akan keluar (sesi lama tidak berlaku)."
    read -rp "Ketik GANTI untuk melanjutkan: " ok; [ "$ok" = "GANTI" ] || die "Dibatalkan."
    key=$(make_key); write_key "$key" rotate
    echo "APP_KEY diganti (sidik jari baru: $(fingerprint "$key")). Kunci lama disimpan di APP_PREVIOUS_KEYS." ;;
  -h|--help|help) sed -n 2,19p "$0" ;;
  *) die "Opsi tidak dikenal: $MODE (lihat --help)" ;;
esac
