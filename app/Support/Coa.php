<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Bagan akun standar grup (disusun dari bagan akun ISP yang sudah dipakai perusahaan).
 * Satu bagan untuk seluruh perusahaan — setiap baris jurnal mencatat perusahaannya,
 * sehingga tidak ada akun ganda per perusahaan/cabang.
 */
class Coa
{
    public const TYPES = [
        'asset' => 'Aset',
        'liability' => 'Liabilitas',
        'equity' => 'Ekuitas',
        'income' => 'Pendapatan',
        'expense' => 'Beban',
    ];

    /**
     * [kode, nama, jenis, flag]  flag: H = induk/kelompok (tidak bisa diposting), C = kas & bank,
     * I = akun afiliasi (wajib pilih PT lawan), K = akun kontra (saldo normal kebalikan jenisnya).
     */
    public const ACCOUNTS = [
        ['1-0000', 'Aset', 'asset', 'H'],
        ['1-1010', 'Aset Lancar', 'asset', 'H'],
        ['1-1011', 'Kas dan Setara Kas', 'asset', 'H'],
        ['1-1012', 'Kas Tunai', 'asset', 'C'],
        ['1-1013', 'Bank', 'asset', 'C'],
        ['1-1014', 'Kas Kecil', 'asset', 'C'],
        ['1-1015', 'Dompet Digital / Payment Gateway', 'asset', 'C'],
        ['1-1020', 'Piutang', 'asset', 'H'],
        ['1-1021', 'Piutang Usaha', 'asset', ''],
        ['1-1022', 'Piutang Karyawan', 'asset', ''],
        ['1-1023', 'Piutang Afiliasi', 'asset', 'I'],
        ['1-1030', 'Perlengkapan Kantor', 'asset', ''],
        ['1-1040', 'Persediaan Perangkat Jaringan', 'asset', ''],
        ['1-1050', 'Biaya Dibayar Dimuka', 'asset', ''],
        ['1-1060', 'Pajak Dibayar Dimuka', 'asset', 'H'],
        ['1-1061', 'Angsuran PPh 25', 'asset', ''],
        ['1-1062', 'PPN Masukan', 'asset', ''],
        ['1-2010', 'Aset Tidak Lancar', 'asset', 'H'],
        ['1-2011', 'Tanah', 'asset', ''],
        ['1-2012', 'Kendaraan', 'asset', ''],
        ['1-2013', 'Akumulasi Penyusutan Kendaraan', 'asset', 'K'],
        ['1-2014', 'Peralatan', 'asset', ''],
        ['1-2015', 'Akumulasi Penyusutan Peralatan', 'asset', 'K'],
        ['1-2016', 'Inventaris Kantor', 'asset', ''],
        ['1-2017', 'Akumulasi Penyusutan Inventaris Kantor', 'asset', 'K'],
        ['1-2018', 'Gedung', 'asset', ''],
        ['1-2019', 'Akumulasi Penyusutan Gedung', 'asset', 'K'],
        ['1-2020', 'Bangunan Dalam Proses', 'asset', ''],
        ['1-2021', 'Jaringan & Infrastruktur', 'asset', ''],
        ['1-2022', 'Akumulasi Penyusutan Jaringan', 'asset', 'K'],

        ['2-0000', 'Liabilitas', 'liability', 'H'],
        ['2-1010', 'Liabilitas Lancar', 'liability', 'H'],
        ['2-1011', 'Utang Usaha - OPEX', 'liability', ''],
        ['2-1012', 'Utang Usaha - CAPEX', 'liability', ''],
        ['2-1013', 'Uang Muka Penjualan', 'liability', ''],
        ['2-1014', 'Utang Afiliasi', 'liability', 'I'],
        ['2-1015', 'Utang Barang Belum Difaktur (GRNI)', 'liability', ''],
        ['2-1020', 'Kewajiban Jangka Pendek Lainnya', 'liability', 'H'],
        ['2-1021', 'Utang PPh 23', 'liability', ''],
        ['2-1022', 'Pendapatan Diterima Dimuka', 'liability', ''],
        ['2-1023', 'Utang Pemilik', 'liability', ''],
        ['2-1024', 'Utang Gaji Karyawan', 'liability', ''],
        ['2-1030', 'Utang Pajak', 'liability', 'H'],
        ['2-1031', 'Utang PPh Badan', 'liability', ''],
        ['2-1032', 'PPN Keluaran', 'liability', ''],
        ['2-1033', 'Utang PPN', 'liability', ''],
        ['2-1034', 'Utang PPh 21 Karyawan', 'liability', ''],
        ['2-1035', 'Utang PPh Final', 'liability', ''],
        ['2-2010', 'Liabilitas Tidak Lancar', 'liability', 'H'],
        ['2-2011', 'Utang Bank', 'liability', ''],
        ['2-2012', 'Utang Kendaraan', 'liability', ''],
        ['2-2013', 'Utang Jangka Panjang Lainnya', 'liability', ''],

        ['3-0000', 'Ekuitas', 'equity', 'H'],
        ['3-1010', 'Modal Pemilik', 'equity', ''],
        ['3-1011', 'Saldo Laba', 'equity', ''],
        ['3-1012', 'Dividen', 'equity', 'K'],
        ['3-1013', 'Ikhtisar Laba Rugi', 'equity', ''],
        ['3-1014', 'Prive', 'equity', 'K'],
        ['3-1015', 'Ekuitas Saldo Awal', 'equity', ''],

        ['4-0000', 'Pendapatan', 'income', 'H'],
        ['4-1010', 'Pendapatan Operasional', 'income', 'H'],
        ['4-1011', 'Penjualan Perangkat', 'income', ''],
        ['4-1012', 'Pendapatan Jasa', 'income', ''],
        ['4-1013', 'Retur Pendapatan', 'income', 'K'],
        ['4-1014', 'Diskon Penjualan', 'income', 'K'],
        ['4-1015', 'Pendapatan Lainnya', 'income', ''],
        ['4-1016', 'Pendapatan dari Afiliasi', 'income', 'I'],
        ['4-2010', 'Pendapatan Non Operasional', 'income', 'H'],
        ['4-2011', 'Pendapatan Lain-lain', 'income', ''],
        ['4-2012', 'Pendapatan Bunga', 'income', ''],
        ['4-2013', 'Laba Penjualan Aset', 'income', ''],
        ['4-2014', 'Pendapatan Investasi', 'income', ''],
        ['4-2015', 'Pendapatan Non Operasional Lainnya', 'income', ''],

        ['5-0000', 'Beban', 'expense', 'H'],
        ['5-1010', 'Beban Pokok Pendapatan', 'expense', 'H'],
        ['5-1020', 'Pembelian Peralatan Instalasi & Jaringan', 'expense', ''],
        ['5-1030', 'Pembelian Bandwidth, Upstream & Interkoneksi', 'expense', ''],
        ['5-1040', 'Beban Listrik & Utilitas Site', 'expense', ''],
        ['5-1050', 'Beban Jasa Teknisi, Mitra & Subkontraktor', 'expense', ''],
        ['5-1060', 'Retur Pembelian', 'expense', 'K'],
        ['5-1070', 'Diskon Pembelian', 'expense', 'K'],
        ['5-1080', 'Harga Pokok Penjualan', 'expense', ''],
        ['5-2010', 'Beban Operasional', 'expense', 'H'],
        ['5-2011', 'Beban Gaji & Fee', 'expense', ''],
        ['5-2012', 'Beban BBM, Parkir & Tol', 'expense', ''],
        ['5-2013', 'Beban Pemeliharaan Aset', 'expense', ''],
        ['5-2014', 'Beban Konsumsi', 'expense', ''],
        ['5-2015', 'Beban ATK', 'expense', ''],
        ['5-2016', 'Beban Listrik Kantor', 'expense', ''],
        ['5-2017', 'Beban Internet & Telepon', 'expense', ''],
        ['5-2018', 'Beban PDAM', 'expense', ''],
        ['5-2019', 'Beban Perlengkapan Kantor', 'expense', ''],
        ['5-2020', 'Beban Sewa', 'expense', ''],
        ['5-2021', 'Beban BPJS Ketenagakerjaan', 'expense', ''],
        ['5-2022', 'Beban BPJS Kesehatan', 'expense', ''],
        ['5-2023', 'Beban Promosi (Iklan)', 'expense', ''],
        ['5-2024', 'Beban Penyusutan Gedung', 'expense', ''],
        ['5-2025', 'Beban Penyusutan Kendaraan', 'expense', ''],
        ['5-2026', 'Beban Penyusutan Peralatan', 'expense', ''],
        ['5-2027', 'Beban Penyusutan Inventaris Kantor', 'expense', ''],
        ['5-2028', 'Beban Perawatan & Perbaikan Jaringan', 'expense', ''],
        ['5-2029', 'Beban BHP USO', 'expense', ''],
        ['5-2030', 'Beban Lain-lain', 'expense', ''],
        ['5-2031', 'Beban ke Afiliasi', 'expense', 'I'],
        ['5-2032', 'Beban Penyusutan Jaringan', 'expense', ''],
        ['5-2033', 'Beban Pajak & Perizinan', 'expense', ''],
        ['5-2034', 'Beban Transportasi & Perjalanan Dinas', 'expense', ''],
        ['5-3010', 'Beban Non Operasional', 'expense', 'H'],
        ['5-3011', 'Beban Bunga', 'expense', ''],
        ['5-3012', 'Beban Administrasi Bank', 'expense', ''],
        ['5-3013', 'Beban Sumbangan / Sponsor', 'expense', ''],
        ['5-3014', 'Beban Non Operasional Lainnya', 'expense', ''],
    ];

    public static function normalFor(string $type, bool $contra = false): string
    {
        $n = in_array($type, ['asset', 'expense'], true) ? 'debit' : 'credit';

        return $contra ? ($n === 'debit' ? 'credit' : 'debit') : $n;
    }

    /** Jenis akun dari digit pertama kode (untuk akun lama v2.x). */
    public static function typeFromCode(string $code, ?string $old = null): string
    {
        return match (substr(trim($code), 0, 1)) {
            '1' => 'asset', '2' => 'liability', '3' => 'equity', '4' => 'income',
            '5', '6', '7', '8', '9' => 'expense',
            default => in_array($old, array_keys(self::TYPES), true) ? $old : 'expense',
        };
    }

    /**
     * Pasang/lengkapi bagan akun standar: akun yang kodenya sudah ada tidak diubah namanya,
     * hanya dilengkapi jenis, flag & induknya. Akun lama di luar daftar dipasang di bawah induk jenisnya.
     */
    public static function install(): void
    {
        $now = now();
        $ids = DB::table('accounts')->pluck('id', 'code')->all();
        foreach (self::ACCOUNTS as [$code, $name, $type, $flag]) {
            $attrs = [
                'type' => $type, 'normal' => self::normalFor($type, str_contains($flag, 'K')),
                'is_header' => str_contains($flag, 'H'), 'is_cash' => str_contains($flag, 'C'),
                'is_intercompany' => str_contains($flag, 'I'), 'updated_at' => $now,
            ];
            if (isset($ids[$code])) {
                DB::table('accounts')->where('id', $ids[$code])->update($attrs);
            } else {
                $ids[$code] = (string) Str::ulid();
                DB::table('accounts')->insert($attrs + [
                    'id' => $ids[$code], 'code' => $code, 'name' => $name, 'is_active' => true, 'created_at' => $now,
                ]);
            }
        }
        self::relink();
    }

    /** Hitung ulang induk tiap akun dari kodenya (akun induk = akun header dengan kode terdekat di atasnya). */
    public static function relink(): void
    {
        $all = DB::table('accounts')->orderBy('code')->get(['id', 'code', 'type', 'is_header', 'name']);
        $headers = $all->where('is_header', true)->values();
        foreach ($all as $a) {
            $parent = self::parentFor($a, $headers);
            DB::table('accounts')->where('id', $a->id)->update([
                'parent_id' => $parent?->id, 'group' => $parent?->name,
            ]);
        }
    }

    protected static function parentFor(object $a, $headers): ?object
    {
        [$p, $rest] = array_pad(explode('-', $a->code, 2), 2, '');
        if ($rest === '0000') {
            return null;
        }
        $best = null;
        $bestDepth = 0;
        foreach ($headers as $h) {
            [$hp, $hr] = array_pad(explode('-', $h->code, 2), 2, '');
            if ($h->id === $a->id || $hp !== $p || $hr === '0000' || strlen($hr) !== 4 || strlen($rest) !== 4) {
                continue;
            }
            // x010 = kelompok besar (mis. 1-1010 Aset Lancar menaungi 1-1xxx); xyz0 = sub-kelompok (1-1020 menaungi 1-102x);
            // xyzN = sub-kelompok berangka (1-1011 Kas & Setara Kas menaungi 1-1012..1-1019).
            if (substr($hr, 1) === '010') {
                $ok = $rest[0] === $hr[0];
                $depth = 1;
            } else {
                $ok = substr($rest, 0, 3) === substr($hr, 0, 3) && $rest > $hr;
                $depth = 2;
            }
            if ($ok && $depth > $bestDepth) {
                [$best, $bestDepth] = [$h, $depth];
            }
        }

        return $best ?? $headers->first(fn ($h) => $h->code === $p.'-0000')
            ?? $headers->first(fn ($h) => $h->code === self::rootFor($a->type));
    }

    public static function rootFor(string $type): string
    {
        return ['asset' => '1', 'liability' => '2', 'equity' => '3', 'income' => '4', 'expense' => '5'][$type].'-0000';
    }
}
