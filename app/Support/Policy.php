<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Kebijakan akses (policy) yang dapat diatur Super Admin per perusahaan.
 * Setiap policy = level MINIMUM yang boleh melakukan aksi tersebut (level di atasnya otomatis boleh).
 */
class Policy
{
    /**
     * key => [modul, nama aksi, keterangan cakupan, level default]
     */
    public const DEFINITIONS = [
        // Cakupan data
        'data.company_wide' => ['Cakupan Data', 'Melihat & mengelola data seluruh divisi', 'Semua divisi di perusahaan (pengguna, pusat biaya).', Level::DIRECTOR],
        'data.subdivisions' => ['Cakupan Data', 'Melihat data divisi sendiri beserta sub-divisinya', 'Di bawah level ini hanya melihat divisinya sendiri.', Level::LEAD],

        // Pengguna
        'users.manage' => ['Pengguna', 'Menambah & mengubah pengguna', 'Hanya untuk pengguna berlevel lebih rendah, di divisi dalam cakupannya.', Level::MANAGER],

        // Transaksi
        'trx.create' => ['Transaksi Harian', 'Mencatat kas masuk, kas keluar & pindah buku', 'Transaksi baru berstatus "Menunggu Persetujuan".', Level::STAFF],
        'trx.view_company' => ['Transaksi Harian', 'Melihat semua transaksi perusahaan', 'Di bawah level ini hanya melihat transaksi yang dicatatnya sendiri.', Level::STAFF],
        'trx.approve' => ['Transaksi Harian', 'Menyetujui / menolak transaksi', 'Transaksi yang dicatat pengguna ini langsung disetujui.', Level::LEAD],
        'trx.delete' => ['Transaksi Harian', 'Menghapus transaksi yang sudah disetujui', 'Hanya untuk tanggal yang belum ditutup. Pencatat selalu boleh menghapus draf/ajuannya.', Level::MANAGER],

        // Tutup buku
        'closing.close' => ['Tutup Buku Harian', 'Menutup buku harian', 'Mengunci transaksi tanggal tsb & mengirim angka ke rekap MSA.', Level::LEAD],
        'closing.reopen' => ['Tutup Buku Harian', 'Membuka kembali tanggal yang sudah ditutup', 'Untuk koreksi; rekap MSA ikut berubah.', Level::MANAGER],

        // Pembukuan (v3)
        'journal.create' => ['Pembukuan', 'Membuat & mengubah draf jurnal umum', 'Termasuk saldo awal. Draf belum memengaruhi buku besar.', Level::STAFF],
        'journal.post' => ['Pembukuan', 'Memposting jurnal ke buku besar', 'Jurnal harus seimbang (debit = kredit) dan periodenya masih terbuka.', Level::LEAD],
        'journal.void' => ['Pembukuan', 'Membatalkan jurnal yang sudah diposting', 'Wajib alasan; jurnal tetap tersimpan dengan status Dibatalkan.', Level::MANAGER],
        'period.close' => ['Pembukuan', 'Menutup buku bulanan', 'Setelah ditutup, transaksi & jurnal bulan tsb tidak bisa diubah.', Level::MANAGER],
        'period.reopen' => ['Pembukuan', 'Membuka kembali / mengunci periode bulanan', 'Periode yang dikunci final hanya bisa dibuka Super Admin.', Level::DIRECTOR],
        'settings.company' => ['Pengaturan', 'Mengubah pengaturan perusahaan', 'Mengubah nilai yang boleh disesuaikan per perusahaan (tidak dikunci grup).', Level::MANAGER],

        // Master & laporan
        'cash.manage' => ['Master Keuangan', 'Mengelola rekening kas & bank', 'Tambah/ubah rekening dan saldo awal perusahaan.', Level::MANAGER],
        'master.accounts' => ['Master Keuangan', 'Mengelola bagan akun (kategori) grup', 'Hanya pengguna MSA; berlaku untuk seluruh perusahaan.', Level::MANAGER],
        'reports.view' => ['Laporan', 'Melihat buku kas, laporan harian & arus kas', 'Laporan perusahaan aktif, termasuk ekspor CSV & cetak.', Level::STAFF],
        'consolidation.view' => ['Konsolidasi MSA', 'Melihat rekap konsolidasi seluruh perusahaan', 'Hanya berlaku untuk pengguna Management Satu Atap (diatur di perusahaan MSA).', Level::STAFF],
    ];


    protected static array $cache = [];

    /** Level yang dapat dipilih (Super Admin tidak termasuk karena selalu boleh). */
    public static function choices(): array
    {
        return array_diff_key(Level::LABELS, [Level::SUPER_ADMIN => true]);
    }

    public static function min(string $key, ?string $companyId = null): string
    {
        $companyId ??= Access::companyId();
        $values = self::values($companyId);
        $v = $values[$key] ?? null;

        return $v && isset(Level::RANKS[$v]) ? $v : (self::DEFINITIONS[$key][3] ?? Level::SUPER_ADMIN);
    }

    public static function values(?string $companyId): array
    {
        $k = (string) $companyId;
        if (! array_key_exists($k, self::$cache)) {
            self::$cache[$k] = Schema::hasTable('policies')
                ? DB::table('policies')->where('company_id', $companyId)->pluck('value', 'key')->all()
                : [];
        }

        return self::$cache[$k];
    }

    public static function set(string $companyId, string $key, string $level): void
    {
        $q = DB::table('policies')->where('company_id', $companyId)->where('key', $key);
        if ($q->exists()) {
            $q->update(['value' => $level, 'updated_at' => now()]);
        } else {
            DB::table('policies')->insert([
                'id' => (string) \Illuminate\Support\Str::ulid(), 'company_id' => $companyId, 'key' => $key,
                'value' => $level, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        self::flush();
    }

    public static function flush(): void
    {
        self::$cache = [];
    }

    /** Daftar policy dikelompokkan per modul. */
    public static function grouped(?string $companyId = null): array
    {
        $out = [];
        foreach (self::DEFINITIONS as $key => [$module, $label, $scope, $default]) {
            $out[$module][$key] = ['label' => $label, 'scope' => $scope, 'default' => $default, 'value' => self::min($key, $companyId)];
        }

        return $out;
    }
}
