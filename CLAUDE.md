# Finexa — catatan untuk Claude (VS Code / Claude Code)

Sistem keuangan grup: Management Satu Atap (MSA, induk, hanya rekap) + PT1–PT5 (PT5 = Antares). Laravel 13, PHP 8.3, Tailwind 4 (Vite), Blade, MariaDB di server terpisah. Antarmuka berbahasa Indonesia.

## Konsep wajib (jangan dilanggar)
1. **Database selalu di server terpisah.** Jangan menambah skrip yang memasang MariaDB/Nginx/PHP/firewall.
2. **`.env` hanya diisi lewat `scripts/setup-env.sh`.** Jangan commit `.env`, jangan menaruh nilai rahasia di `.env.example`.
3. **APP_KEY hanya dari `scripts/generate-key.sh`** (bukan `php artisan key:generate`), dan tidak pernah ditulis ke `.env.example` atau file lain di repo.
4. **Semua tabel memakai ULID** (`$table->ulid('id')->primary()`, `foreignUlid`, trait `HasUlids`). Jangan memakai `id()`/`foreignId()`/auto increment. Insert mentah (`DB::table()->insert`) wajib mengisi `'id' => (string) Str::ulid()`. ID adalah string: jangan cast `(int)`, jangan validasi `integer`.
5. Data perusahaan lain harus tetap ditolak walau ID diketahui (cek `company_id` lewat `App\Support\Access`).

## Aturan bisnis singkat
- Pembukuan double-entry (v3): `App\Support\Ledger` (jurnal, posting, void, buku besar, neraca saldo), `App\Support\Coa` (bagan akun grup), `App\Support\Settings` (pengaturan 3 tingkat), `App\Support\Menu` (rel ikon kiri + panel ubin berwarna; markup di layouts/app.blade.php, CSS .fx-rail/.fx-panel/.fx-tile). Hanya jurnal `posted` yang dihitung.
- Transaksi kas disetujui → jurnal otomatis lewat `TransactionObserver`. Insert massal transaksi (seeder/impor) wajib diikuti `Ledger::rebuildCashJournals()` atau `php artisan finexa:ledger-sync`.
- Periode bulan yang ditutup (`fiscal_periods`) mengunci transaksi & jurnal (`Finance::isClosed`).
- Hanya transaksi `approved` yang dihitung di saldo/rekap; pindah buku netral.
- Tutup buku harian mengunci tanggal; MSA tidak mencatat transaksi.
- Hak akses lewat `App\Support\Policy::DEFINITIONS` + level pengguna.

## Alur kerja setiap perubahan (konsep branch)
- `main` = versi yang berjalan di server. **Jangan commit atau push langsung ke `main`.**
- Setiap perubahan dibuat di branch baru dari `main` terbaru: `git checkout main && git pull && git checkout -b fitur/<nama>` (atau `perbaikan/<nama>`).
1. Ubah kode. Migrasi baru = file baru (jangan mengubah migrasi lama yang sudah dipakai server).
2. Bila mengubah CSS/JS/Blade yang memakai kelas Tailwind baru: `npm run build` dan **commit folder `public/build`** (server tidak punya Node).
3. Naikkan `App\Support\AppInfo::VERSION` dan tambah catatan di README bagian riwayat.
4. Jalankan tes dengan `php -d memory_limit=1G vendor/bin/phpunit` (SQLite in-memory). Jangan pakai `php artisan test` (bisa macet/terhenti). Semua harus lolos.
5. Commit dengan pesan berbahasa Indonesia, lalu `git push -u origin <branch>`.
6. Pemilik membuat Pull Request ke `main` di GitHub, memeriksa, lalu Merge.
7. Setelah merge, di server: `cd /var/www/finexa && bash scripts/deploy.sh` (hanya menarik `main`).

## Perintah berguna
- `php artisan finexa:db-check` — uji koneksi DB.
- Akun contoh: `admin@finexa.local` / `Password123!` (lokal).
