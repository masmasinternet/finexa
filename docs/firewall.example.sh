#!/usr/bin/env bash
# ======================================================================
#  CONTOH aturan firewall (ufw). TIDAK dijalankan otomatis oleh installer.
#  Baca, sesuaikan IP, lalu jalankan sendiri baris yang diperlukan.
# ======================================================================
PROXY_IP=103.126.84.243     # reverse proxy (port 80)
ADMIN_IP=103.126.87.36      # IP admin (SSH + port 80)
APP_IP=IP_SERVER_APLIKASI   # untuk server database
SSH_PORT=22

# ---------- di SERVER APLIKASI ----------
# ufw default deny incoming
# ufw default allow outgoing
# ufw allow from $ADMIN_IP to any port $SSH_PORT proto tcp
# ufw allow from $PROXY_IP to any port 80 proto tcp
# ufw allow from $ADMIN_IP to any port 80 proto tcp
# ufw enable

# ---------- di SERVER DATABASE ----------
# ufw default deny incoming
# ufw default allow outgoing
# ufw allow from $ADMIN_IP to any port $SSH_PORT proto tcp
# ufw allow from $APP_IP to any port 3306 proto tcp      # hanya server aplikasi
# ufw enable
