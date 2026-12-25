<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\CashAccount;
use App\Models\Company;
use App\Support\Coa;
use Illuminate\Database\Seeder;

/** Bagan akun standar grup (App\Support\Coa) + rekening kas/bank contoh untuk tiap perusahaan turunan. */
class FinanceMasterSeeder extends Seeder
{
    public function run(): void
    {
        Coa::install();
        $gl = Account::pluck('id', 'code');
        $glFor = ['cash' => '1-1014', 'bank' => '1-1013', 'ewallet' => '1-1015'];

        $openDate = now()->subMonthsNoOverflow(2)->startOfMonth()->toDateString();
        $banks = [
            'PT1' => [['KAS', 'Kas Kecil Kantor', 'cash', null, 15_000_000], ['BCA-OPS', 'BCA Operasional', 'bank', 'BCA', 425_000_000], ['BRI-TAG', 'BRI Penerimaan Pelanggan', 'bank', 'BRI', 180_000_000], ['QRIS', 'QRIS / Payment Gateway', 'ewallet', 'Xendit', 12_000_000]],
            'PT2' => [['KAS', 'Kas Kecil Kantor', 'cash', null, 8_000_000], ['MDR-OPS', 'Mandiri Operasional', 'bank', 'Mandiri', 260_000_000], ['BCA-TAG', 'BCA Penerimaan', 'bank', 'BCA', 95_000_000]],
            'PT3' => [['KAS', 'Kas Kecil Kantor', 'cash', null, 10_000_000], ['BNI-OPS', 'BNI Operasional', 'bank', 'BNI', 310_000_000], ['BCA-PRJ', 'BCA Proyek', 'bank', 'BCA', 140_000_000]],
            'PT4' => [['KAS', 'Kas Toko', 'cash', null, 20_000_000], ['BCA-OPS', 'BCA Operasional', 'bank', 'BCA', 155_000_000], ['QRIS', 'QRIS / Marketplace', 'ewallet', 'Midtrans', 25_000_000]],
            'PT5' => [['KAS', 'Kas Kecil Kantor', 'cash', null, 5_000_000], ['BRI-OPS', 'BRI Operasional', 'bank', 'BRI', 350_000_000]],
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
                    'account_id' => $gl[$glFor[$type]] ?? null,
                ]);
            }
        }
    }
}
