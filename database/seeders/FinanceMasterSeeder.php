<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\CashAccount;
use App\Models\Company;
use Illuminate\Database\Seeder;

/** Bagan akun standar grup + rekening kas/bank contoh untuk tiap perusahaan turunan. */
class FinanceMasterSeeder extends Seeder
{
    public const ACCOUNTS = [
        // [kode, nama, jenis, kelompok]
        ['4-1100', 'Pendapatan Layanan Internet', 'income', 'Pendapatan Usaha'],
        ['4-1200', 'Pendapatan Instalasi & Aktivasi', 'income', 'Pendapatan Usaha'],
        ['4-1300', 'Penjualan Perangkat & Material', 'income', 'Pendapatan Usaha'],
        ['4-1400', 'Pendapatan Proyek & Kemitraan', 'income', 'Pendapatan Usaha'],
        ['4-1500', 'Sewa Jaringan / Backbone', 'income', 'Pendapatan Usaha'],
        ['4-9100', 'Pendapatan Bunga & Jasa Giro', 'income', 'Penerimaan Lain'],
        ['4-9900', 'Penerimaan Lain-lain', 'income', 'Penerimaan Lain'],
        ['3-1000', 'Setoran Modal / Pinjaman Pemegang Saham', 'income', 'Penerimaan Pendanaan'],
        ['5-1100', 'Pembelian Bandwidth / Upstream', 'expense', 'Harga Pokok Layanan'],
        ['5-1200', 'Pembelian Perangkat & Material', 'expense', 'Harga Pokok Layanan'],
        ['5-1300', 'Biaya Instalasi & Pekerjaan Lapangan', 'expense', 'Harga Pokok Layanan'],
        ['6-1100', 'Gaji & Tunjangan Karyawan', 'expense', 'Beban Karyawan'],
        ['6-1200', 'BPJS Kesehatan & Ketenagakerjaan', 'expense', 'Beban Karyawan'],
        ['6-2100', 'Sewa Kantor, Tiang & Tower', 'expense', 'Beban Operasional'],
        ['6-2200', 'Listrik & Air', 'expense', 'Beban Operasional'],
        ['6-2300', 'Transportasi & Perjalanan Dinas', 'expense', 'Beban Operasional'],
        ['6-2400', 'BBM & Perawatan Kendaraan', 'expense', 'Beban Operasional'],
        ['6-2500', 'ATK & Perlengkapan Kantor', 'expense', 'Beban Operasional'],
        ['6-2600', 'Pemeliharaan Jaringan', 'expense', 'Beban Operasional'],
        ['6-2700', 'Marketing & Promosi', 'expense', 'Beban Operasional'],
        ['6-3100', 'Pajak (PPh, PPN, PBB)', 'expense', 'Beban Umum & Administrasi'],
        ['6-3200', 'Biaya Administrasi Bank', 'expense', 'Beban Umum & Administrasi'],
        ['6-3300', 'Perizinan, Legal & Notaris', 'expense', 'Beban Umum & Administrasi'],
        ['6-9900', 'Pengeluaran Lain-lain', 'expense', 'Beban Umum & Administrasi'],
        ['1-5000', 'Pembelian Aset Tetap', 'expense', 'Pengeluaran Investasi'],
        ['2-1000', 'Pembayaran Pinjaman / Angsuran', 'expense', 'Pengeluaran Pendanaan'],
    ];

    public function run(): void
    {
        foreach (self::ACCOUNTS as [$code, $name, $type, $group]) {
            Account::firstOrCreate(['code' => $code], ['name' => $name, 'type' => $type, 'group' => $group, 'is_active' => true]);
        }

        $openDate = now()->subMonthsNoOverflow(2)->startOfMonth()->toDateString();
        $banks = [
            'PT1' => [['KAS', 'Kas Kecil Kantor', 'cash', null, 15_000_000], ['BCA-OPS', 'BCA Operasional', 'bank', 'BCA', 425_000_000], ['BRI-TAG', 'BRI Penerimaan Pelanggan', 'bank', 'BRI', 180_000_000], ['QRIS', 'QRIS / Payment Gateway', 'ewallet', 'Xendit', 12_000_000]],
            'PT2' => [['KAS', 'Kas Kecil Kantor', 'cash', null, 8_000_000], ['MDR-OPS', 'Mandiri Operasional', 'bank', 'Mandiri', 260_000_000], ['BCA-TAG', 'BCA Penerimaan', 'bank', 'BCA', 95_000_000]],
            'PT3' => [['KAS', 'Kas Kecil Kantor', 'cash', null, 10_000_000], ['BNI-OPS', 'BNI Operasional', 'bank', 'BNI', 310_000_000], ['BCA-PRJ', 'BCA Proyek', 'bank', 'BCA', 140_000_000]],
            'PT4' => [['KAS', 'Kas Toko', 'cash', null, 20_000_000], ['BCA-OPS', 'BCA Operasional', 'bank', 'BCA', 155_000_000], ['QRIS', 'QRIS / Marketplace', 'ewallet', 'Midtrans', 25_000_000]],
        ];
        foreach ($banks as $code => $list) {
            $company = Company::where('code', $code)->first();
            if (! $company) {
                continue;
            }
            $n = (int) substr($code, 2); // PT1 -> 1 (nomor rekening contoh)
            foreach ($list as $i => [$c, $name, $type, $bank, $open]) {
                CashAccount::firstOrCreate(['company_id' => $company->id, 'code' => $c], [
                    'name' => $name, 'type' => $type, 'bank_name' => $bank,
                    'account_number' => $type === 'bank' ? sprintf('%03d-%07d', 100 + $n * 10 + $i, 1234567 + $n * 7919 + $i * 104729) : null,
                    'account_holder' => $type === 'bank' ? $company->name : null,
                    'opening_balance' => $open, 'opening_date' => $openDate, 'is_active' => true,
                ]);
            }
        }
    }
}
