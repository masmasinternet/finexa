# Finexa — Sistem Keuangan Grup (v3.1)

Sistem keuangan harian untuk **Management Satu Atap (MSA)** sebagai perusahaan induk dan 5 perusahaan turunan:
PT Rasi Bintang Perkasa, PT Jaringan Fiberone Indonesia, PT Sinergi Mitra Telekomunikasi (Sigmatel), PT Fiber Store Indonesia, dan PT Antares.
Setiap perusahaan mencatat transaksi kas harian; MSA melihat rekapitulasi seluruh perusahaan setiap hari.

Teknologi sama dengan StarOps: Laravel 13 · PHP 8.3+ · Tailwind 4 · MariaDB/MySQL di **server database terpisah**.

## Fitur v1.0 (master front end & fungsi standar)

**Perusahaan turunan**
- Beranda keuangan: total saldo kas & bank, masuk/keluar hari ini & bulan ini, grafik arus kas 30 hari, saldo per rekening, pengeluaran terbesar.
- Transaksi harian: **Kas Masuk**, **Kas Keluar**, **Pindah Buku** (antar rekening sendiri, tidak dihitung pemasukan/pengeluaran).
  Nomor bukti otomatis `KM/KK/PB-{PT}-{YYYYMM}-0001`, lampiran bukti (foto/PDF), pusat biaya (divisi), filter & ekspor CSV, cetak bukti kas (F4/A4, Unduh PDF).
- Persetujuan: transaksi staf berstatus *Menunggu Persetujuan*; Lead ke atas menyetujui/menolak (alasan wajib), bisa setujui massal.
  Transaksi yang dicatat penyetuju langsung disetujui. **Hanya transaksi disetujui yang masuk saldo & rekap.**
- Kas & Bank: rekening kas tunai / bank / e-wallet dengan saldo awal, buku kas (mutasi + saldo berjalan).
- **Tutup Buku Harian**: mengunci transaksi satu tanggal dan mengirim angkanya ke rekap MSA. Tidak bisa ditutup bila masih ada transaksi menunggu. Buka kembali oleh Manager.
- Laporan: Laporan Kas Harian per rekening (cetak), Arus Kas per Akun per periode (cetak & CSV).

**Management Satu Atap**
- Beranda MSA: total saldo grup, kartu per perusahaan (saldo, masuk/keluar hari ini, status tutup buku), grafik arus kas grup.
- Konsolidasi: **Rekap Harian Grup** (saldo awal, masuk, keluar, saldo akhir, status tutup buku per perusahaan + total grup),
  **Rekap Bulanan** (matriks tanggal × perusahaan), **Rekap per Akun**, **Saldo Kas & Bank Grup**. Semua bisa diekspor CSV.
- Pengguna MSA dapat membuka data tiap perusahaan dalam **mode baca**.
- Bagan Akun (kategori) seragam untuk seluruh grup, dikelola MSA.

**Master** (mengikuti StarOps): Pengguna berjenjang, Struktur Divisi + bagan organisasi, Perusahaan, Logo & Kop, Tema warna per perusahaan, Kebijakan Akses (matriks level, diatur Super Admin).

## Yang baru di v3.1
- **Logo FX FINEXA** (Finance Exchange Accounting): komponen `<x-fx-mark>` dan `<x-fx-logo>`, file `public/images/logo-finexa*.png`, favicon & ikon aplikasi baru. Halaman masuk bergaya identitas FINEXA (filosofi nama + 5 entitas).
- Tampilan lebih berdimensi: bar atas & rel navy, tab dan judul halaman lebih tegas.
- **Bilah info akuntansi** di setiap halaman: periode & statusnya, tahun buku, basis akrual/IDR, PKP, bulan lalu belum ditutup, jurnal draf, menunggu persetujuan, cek debit = kredit.
- **Beranda**: ringkasan akuntansi (laba rugi bulan ini & tahun berjalan, total aset, rasio lancar & DER, posisi keuangan Aset = Liabilitas + Ekuitas, pendapatan vs beban 6 bulan, peta tutup buku 12 bulan, beban terbesar). Beranda MSA: kinerja per perusahaan. Logika di `App\Support\Insight`.
- Nama resmi PT5: **PT Antares Bintang Cemerlang** (migrasi `2027_01_01_000002`).
- v3.1.1: halaman masuk dengan form di tengah, pilih gaya lewat `.env` `FINEXA_LOGIN=gelap|terang|split` (bawaan gelap); daftar entitas di halaman masuk dihapus. v3.1.2: kotak masuk dengan kepala navy, ikon di kolom isian, tombol gradasi, tampilkan password. v3.1.3: latar halaman masuk bervariasi (cahaya, pola titik, watermark FX, gelombang, kartu hiasan bertema akuntansi).

## Yang baru di v3.0 (Tahap 1: pembukuan double-entry + tampilan ruang kerja)
- **5 PT**: Antares (PT5) ditambahkan. Status **PKP** per PT (PKP: Rasi Bintang, Sigmatel, Fiber Store; non-PKP: Fiberone, Antares), prefiks dokumen & persentase kepemilikan MSA.
- **Bagan akun grup bertingkat** (aset, liabilitas, ekuitas, pendapatan, beban; akun induk, kas & bank, afiliasi, kontra) — satu untuk semua PT, tanpa akun ganda per cabang.
- **Jurnal Umum** (draf → posting → batal dengan alasan), wajib seimbang, akun afiliasi wajib PT lawan, **Riwayat Jurnal** (jejak audit).
- **Transaksi kas otomatis menjadi jurnal** saat disetujui (`J` + nomor bukti); berubah/ditolak/dihapus → jurnal ikut berubah/batal.
- **Saldo Awal** per PT (kas dari rekening + akun neraca lain, selisih ke 3-1015 Ekuitas Saldo Awal).
- **Buku Besar** (saldo berjalan) dan **Neraca Saldo** (per PT, atau semua PT berdampingan + total grup saat "Semua PT · Konsolidasi"), ekspor CSV.
- **Tutup Buku Bulanan** per PT: Terbuka → Ditutup → Dikunci final; status semua PT untuk MSA.
- **Pengaturan 3 tingkat**: dikunci grup · default grup (PT boleh mengubah, MSA bisa mengunci) · per perusahaan.
- **Tampilan baru** (v3.0.4): rel ikon gelap di kiri; klik ikon modul membuka panel ubin berwarna (hijau = alur bernomor, biru = kontrol/laporan, kuning = master, ungu = lainnya), **tab ruang kerja** (halaman yang dibuka tetap jadi tab), pemilih entitas, cari menu **Ctrl+K**. Mode gelap dihapus (v3.0.3). Huruf: Figtree (v3.0.4).
- Upgrade dari v2.x: migrasi `2027_01_01_000001_finexa_v3_ledger`; data demo sebaiknya `migrate:fresh --seed`. Data asli: `php artisan finexa:ledger-sync --opening`.

## Yang baru di v2.1
- Nama sistem diganti menjadi **Finexa** (sebelumnya FinStar). Folder aplikasi `/var/www/finexa`, database bawaan `finexa`, akun contoh `@finexa.local`, perintah `php artisan finexa:db-check`.

## v2.0.1
- **Update lewat Git, tanpa SCP:** kode diubah di VS Code + Claude, `git push`, lalu di server `bash scripts/deploy.sh`. Panduan: `docs/UPDATE-VSCODE-CLAUDE.md`. `CLAUDE.md` berisi konsep wajib untuk Claude.

## Yang baru di v2.0 (konsep keamanan & instalasi manual)
1. **Database terpisah.** Aplikasi tidak memasang MariaDB. `DB_HOST` wajib diisi IP server database sendiri (lihat `docs/database-server.md`).
2. **Pengisian `.env` lewat skrip tersendiri:** `bash scripts/setup-env.sh` (bisa diulang; nilai lama jadi bawaan, cadangan `.env.bak.*`).
3. **APP_KEY custom:** `bash scripts/generate-key.sh` membuat kunci 32 byte dari `/dev/urandom` server Anda (bukan `artisan key:generate`) dan **hanya** menulis ke `.env`. Menolak menulis ke `.env.example`; kunci tidak ditampilkan (hanya sidik jari). `--own` untuk memakai kunci Anda sendiri, `--rotate` untuk mengganti (kunci lama disimpan di `APP_PREVIOUS_KEYS`), `--check` untuk memeriksa.
4. **ID acak (ULID) di semua tabel**, bukan auto increment. Alamat seperti `/transaksi/1` tidak lagi bisa ditebak (cegah IDOR); akses data perusahaan lain tetap ditolak walau ID diketahui.
5. **Installer tidak menyentuh Nginx/PHP/MariaDB/firewall.** Semua disetup sendiri; contoh ada di `docs/` (`nginx-finexa.conf.example`, `php-finexa.ini.example`, `firewall.example.sh`, `database-server.md`).
   `setup-debian.sh`, `install-server.sh` dan `install.bat` dihapus.

> **Dari v1.x ke v2.0 database harus dibuat ulang** (ID berubah dari angka ke ULID). `update.sh` mendeteksinya, mencadangkan database lama, lalu meminta Anda mengetik `RESET` sebelum membuat ulang.

## Riwayat
### v1.5
- Fitur **aktivasi akun dan pendaftaran mandiri dihapus**. Admin membuat akun dengan email + password, akun langsung bisa dipakai. Lupa password lewat kode email tetap ada.

### v1.4
- Logo FIN diganti menjadi tulisan FIN saja (font Audiowide, huruf I emas), tanpa bintang.

### v1.3
- Logo baru **FIN** (bintang + FIN). Halaman masuk menjadi **portal utama MSA**; setelah login, pengguna langsung diarahkan ke perusahaan tempat akunnya didaftarkan (akun di perusahaan nonaktif tidak bisa masuk).

### v1.2
- Tampilan: **sidebar kiri** dengan grup menu buka/tutup dan tombol **Ciutkan menu** (atau Ctrl+B) menjadi ikon saja; di HP menjadi laci menu.
- Akun memakai **email perusahaan** untuk login (aktivasi email dihapus di v1.5).
  **Lupa password** dengan kode email tetap tersedia.
  Atur domain email per perusahaan di Master › Perusahaan. Isi pengaturan SMTP (`MAIL_*`) di `.env` agar email terkirim.
- Contoh firewall (hanya SSH & 80, terbatas IP); sejak v2.0 berupa contoh di `docs/firewall.example.sh`.

## Akun contoh (password: `Password123!`, login dengan `username@finexa.local`, mis. `admin@finexa.local`)
| Username | Perusahaan | Peran |
|---|---|---|
| admin | MSA | Super Admin (semua perusahaan) |
| direktur.msa / manajer.msa / staf.msa | MSA | Rekap konsolidasi |
| agha (Manager), nessa (Lead), mashitoh & dina (Staff) | PT Rasi Bintang Perkasa | Keuangan |
| direktur.pt2..pt4, manajer.pt2..pt4, akuntan.pt2..pt4, kasir.pt2..pt4 | PT2–PT4 | Keuangan |

Ganti password setelah instalasi. Password awal = `DEFAULT_PASSWORD` di `.env`. Data contoh (±2 bulan transaksi) dapat dimatikan dengan `SEED_DEMO=false` sebelum instalasi.

## Instalasi baru (server sudah disiapkan sendiri)
Prasyarat yang Anda siapkan sendiri: PHP 8.3+ & PHP-FPM (ekstensi pdo_mysql, mbstring, xml, curl, zip, gd, intl, bcmath), Nginx, dan server database terpisah.

```bash
# di server aplikasi
cd /var/www && tar -xzf /root/finexa-v2.0.tar.gz && cd finexa
bash scripts/setup-env.sh       # isi URL, DB (IP server DB), email
bash scripts/generate-key.sh    # APP_KEY custom -> .env
bash install.sh                 # cek PHP & DB, buat tabel, data awal, izin folder
```
Lalu pasang konfigurasi Nginx dari `docs/nginx-finexa.conf.example` dan PHP dari `docs/php-finexa.ini.example`.
Uji koneksi DB kapan saja: `php artisan finexa:db-check`.

## Pembaruan versi berikutnya
```bash
cd /root && rm -rf finexa && tar -xzf finexa-v2.x.tar.gz && cd finexa && bash update.sh
```
`update.sh` mencadangkan database & file ke `/root/finexa-backup-<tanggal>`, menyalin versi baru tanpa menyentuh `.env` dan `storage`, lalu migrasi. Tidak mengubah Nginx/PHP/firewall.

## Catatan desain
- Transaksi dicatat per perusahaan; perusahaan induk (MSA) tidak mencatat transaksi, hanya rekap.
- Rekap MSA dihitung langsung dari transaksi disetujui; status "Tutup buku" menunjukkan angka hari itu sudah final.
- Pindah buku antar rekening dalam satu perusahaan tidak menambah pemasukan/pengeluaran.
- Bukti transaksi disimpan privat di `storage/app/private/bukti/` (tidak dapat diakses langsung lewat URL).
