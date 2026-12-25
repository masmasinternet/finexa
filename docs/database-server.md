# Server database terpisah untuk Finexa

Finexa tidak memasang database. Siapkan MariaDB 10.6+ / MySQL 8 di server sendiri, lalu isi `DB_HOST` di `.env` dengan IP server itu.

## 1. Izinkan koneksi dari server aplikasi
Di `/etc/mysql/mariadb.conf.d/50-server.cnf`:
```
bind-address = IP_PRIVAT_SERVER_DB      # jangan 0.0.0.0 bila ada IP privat
```
`systemctl restart mariadb`

## 2. Buat database & user khusus IP server aplikasi
```sql
CREATE DATABASE finexa CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'finexa'@'IP_SERVER_APLIKASI' IDENTIFIED BY 'PASSWORD_KUAT';
GRANT ALL PRIVILEGES ON finexa.* TO 'finexa'@'IP_SERVER_APLIKASI';
FLUSH PRIVILEGES;
```
User hanya bisa masuk dari IP server aplikasi. Jangan pakai `'finexa'@'%'`.

## 3. Firewall server DB
Port 3306 hanya untuk IP server aplikasi (lihat `docs/firewall.example.sh`).

## 4. Uji dari server aplikasi
```bash
cd /var/www/finexa && php artisan finexa:db-check
```

## Opsional: SSL ke database
Isi `MYSQL_ATTR_SSL_CA=/path/ca.pem` di `.env` (ditanyakan oleh `scripts/setup-env.sh`).
