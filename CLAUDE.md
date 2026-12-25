# Finexa — catatan untuk Claude (VS Code / Claude Code)

Sistem keuangan grup: Management Satu Atap (MSA, induk, hanya rekap) + PT1–PT4. Laravel 13, PHP 8.3, Tailwind 4 (Vite), Blade, MariaDB di server terpisah. Antarmuka berbahasa Indonesia.

## Konsep wajib (jangan dilanggar)
1. **Database selalu di server terpisah.** Jangan menambah skrip yang memasang MariaDB/Nginx/PHP/firewall.
2. **`.env` hanya diisi lewat `scripts/setup-env.sh`.** Jangan commit `.env`, jangan menaruh nilai rahasia di `.env.example`.
3. **APP_KEY hanya dari `scripts/generate-key.sh`** (bukan `php artisan key:generate`), dan tidak pernah ditulis ke `.env.example` atau file lain di repo.
4. **Semua tabel memakai ULID** (`$table->ulid('id')->primary()`, `foreignUlid`, trait `HasUlids`). Jangan memakai `id()`/`foreignId()`/auto increment. Insert mentah (`DB::table()->insert`) wajib mengisi `'id' => (string) Str::ulid()`. ID adalah string: jangan cast `(int)`, jangan validasi `integer`.
5. Data perusahaan lain harus tetap ditolak walau ID diketahui (cek `company_id` lewat `App\Support\Access`).

## Aturan bisnis singkat
- Hanya transaksi `approved` yang dihitung di saldo/rekap; pindah buku netral.
- Tutup buku harian mengunci tanggal; MSA tidak mencatat transaksi.
- Hak akses lewat `App\Support\Policy::DEFINITIONS` + level pengguna.

## Alur kerja setiap perubahan
1. Ubah kode. Migrasi baru = file baru (jangan mengubah migrasi lama yang sudah dipakai server).
2. Bila mengubah CSS/JS/Blade yang memakai kelas Tailwind baru: `npm run build` dan **commit folder `public/build`** (server tidak punya Node).
3. Naikkan `App\Support\AppInfo::VERSION` dan tambah catatan di README bagian riwayat.
4. Jalankan tes: `php artisan test` (SQLite in-memory, lihat phpunit.xml). Semua harus lolos.
5. Commit dengan pesan berbahasa Indonesia yang jelas, lalu `git push`.
6. Di server: `cd /var/www/finexa && bash scripts/deploy.sh`.

## Perintah berguna
- `php artisan finexa:db-check` — uji koneksi DB.
- Akun contoh: `admin@finexa.local` / `Password123!` (lokal).
