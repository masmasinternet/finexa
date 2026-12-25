# Update Finexa lewat VS Code + Claude (tanpa SCP)

Alurnya: **ubah kode di Mac (VS Code + Claude) → `git push` ke GitHub privat → di server `bash scripts/deploy.sh`**.
Server menarik kode sendiri dari GitHub; tidak ada lagi upload file.

## Sekali saja: persiapan

### 1. Mac
- Pasang VS Code, Git (`xcode-select --install`), PHP 8.3 + Composer + Node (`brew install php composer node`).
- Di VS Code pasang ekstensi **Claude Code** (Anthropic), lalu login dengan akun Claude.
- Buat repo **privat** di GitHub, mis. `finexa`.

### 2. Masukkan kode ke repo (di Mac)
```bash
cd ~/Projects && tar -xzf ~/Downloads/finexa-v2.1.tar.gz && cd finexa
rm -rf vendor && composer install && npm install
# .env lokal di Mac memakai SQLite (database produksi tetap di server DB)
cp .env.example .env && sed -i '' -e 's/^DB_CONNECTION=.*/DB_CONNECTION=sqlite/' -e '/^DB_DATABASE=/d' .env
touch database/database.sqlite && bash scripts/generate-key.sh && php artisan migrate --seed
git init -b main && git add . && git commit -m "Finexa v2.1"
git remote add origin git@github.com:AKUN_ANDA/finexa.git
git push -u origin main
```
Buka folder ini di VS Code (`code .`). Claude otomatis membaca `CLAUDE.md` berisi konsep wajib (DB terpisah, ULID, APP_KEY custom, dll.).

### 3. Server aplikasi: kunci baca-saja (deploy key)
```bash
apt install -y git composer          # bila belum ada
ssh-keygen -t ed25519 -N "" -f /root/.ssh/finexa_deploy -C "finexa-server"
cat /root/.ssh/finexa_deploy.pub
```
Salin isinya ke GitHub → repo `finexa` → Settings → Deploy keys → Add (jangan centang *Allow write access*).
```bash
cat >> /root/.ssh/config <<'CFG'
Host github-finexa
  HostName github.com
  User git
  IdentityFile /root/.ssh/finexa_deploy
  IdentitiesOnly yes
CFG
ssh -T github-finexa        # jawab "yes"; muncul "successfully authenticated"
```
Firewall server cukup mengizinkan keluar (bawaan ufw: allow outgoing).

### 4. Server aplikasi: pasang dari Git
**Instalasi baru:**
```bash
cd /var/www && git clone github-finexa:AKUN_ANDA/finexa.git finexa && cd finexa
composer install --no-dev -o
bash scripts/setup-env.sh && bash scripts/generate-key.sh && bash install.sh
```
**Sudah terpasang v2.0 dari tar.gz** (data & .env tetap):
```bash
cd /var/www/finexa
git init -b main && git remote add origin github-finexa:AKUN_ANDA/finexa.git
git fetch origin && git reset --hard origin/main      # .env & storage tidak tersentuh
bash scripts/deploy.sh FORCE=1
```

## Setiap update
1. Di VS Code, minta Claude, mis.: *"Tambahkan kolom keterangan di laporan kas harian, lalu tes dan commit"*.
2. Periksa hasilnya di Mac (`php artisan serve`), lalu **push** (tombol Sync di VS Code, atau `git push`).
3. Di server:
```bash
cd /var/www/finexa && bash scripts/deploy.sh
```
`deploy.sh` menarik commit terbaru, `composer install`, mencadangkan DB bila ada migrasi baru, migrasi, lalu membersihkan cache. `.env` dan `storage/` tidak pernah disentuh.

## Opsi lain: Claude langsung di server (VS Code Remote-SSH)
VS Code → ekstensi **Remote - SSH** → sambung ke `root@IP_SERVER` (hanya bisa dari IP 103.126.87.36). Claude Code bisa berjalan di sana dan mengubah file langsung.
Tidak disarankan untuk server produksi: perubahan tidak tercatat di Git dan `deploy.sh` akan menolak berjalan selama ada file yang diubah di server.

## Bila ada masalah
- Kembali ke versi sebelumnya: `git reset --hard <commit-lama> && composer install --no-dev -o -q && php artisan optimize` (pesan `deploy.sh` menampilkan commit lamanya).
- Cadangan DB sebelum migrasi: `/root/finexa-backup-<tanggal>/database.sql`.
