<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\CashAccount;
use App\Models\Company;
use App\Models\DailyClosing;
use App\Models\Transaction;
use App\Models\User;
use App\Support\Finance;
use App\Support\Ledger;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/** Data contoh transaksi harian ±2 bulan untuk 5 perusahaan (hanya bila tabel transaksi masih kosong). */
class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        if (Transaction::exists()) {
            return;
        }
        mt_srand(20261213);
        $acc = Account::pluck('id', 'code');
        $scale = ['PT1' => 1.0, 'PT2' => 0.6, 'PT3' => 0.8, 'PT4' => 0.45, 'PT5' => 0.25];
        $income = [
            // [kode akun, uraian, pihak, min, max (juta), bobot]
            ['4-1012', 'Pembayaran tagihan internet pelanggan', ['Pelanggan Retail', 'PT Sumber Rejeki', 'CV Maju Jaya', 'Hotel Grand Klaten', 'RS Islam Klaten', 'Pelanggan Rumahan'], 1, 9, 6],
            ['4-1012', 'Biaya pasang baru & aktivasi', ['Pelanggan Baru', 'Perumahan Griya Asri', 'Toko Sinar Abadi'], 0.5, 6, 2],
            ['4-1011', 'Penjualan perangkat (router/ONT)', ['Mitra Reseller', 'Pelanggan Retail'], 1, 12, 1],
            ['4-1015', 'Termin proyek jaringan', ['Pemkab Klaten', 'PT Telkom Akses', 'Dinas Kominfo'], 20, 80, 0.25],
            ['4-1015', 'Sewa backbone / IP transit mitra', ['ISP Mitra Solo', 'ISP Mitra Boyolali'], 8, 40, 0.5],
        ];
        $expense = [
            ['5-1030', 'Pembayaran bandwidth upstream', ['PT Lintas Data Nusantara', 'PT Indonesia Comnets'], 20, 90, 0.25],
            ['5-1020', 'Pembelian material FO & perangkat', ['Toko Kabel Jaya', 'PT Fiber Optik Prima', 'Distributor Router'], 2, 30, 1.2],
            ['5-1050', 'Biaya teknisi instalasi lapangan', ['Tim Teknisi Lapangan', 'Mitra Instalasi'], 0.5, 8, 1.5],
            ['5-2034', 'Transport & uang makan teknisi', ['Karyawan'], 0.15, 2, 2],
            ['5-2012', 'BBM kendaraan operasional', ['SPBU Pertamina'], 0.2, 1.8, 1.5],
            ['5-2015', 'Pembelian ATK & perlengkapan', ['Toko ATK Sentosa'], 0.1, 1.5, 0.6],
            ['5-2028', 'Perbaikan jaringan / penggantian perangkat', ['Tim NOC', 'Vendor Perangkat'], 0.5, 10, 0.8],
            ['5-2023', 'Iklan & promosi media sosial', ['Meta Ads', 'Percetakan Brosur'], 0.5, 6, 0.4],
            ['5-2016', 'Tagihan listrik POP & kantor', ['PLN'], 2, 15, 0.15],
            ['5-3012', 'Biaya administrasi bank', ['Bank'], 0.01, 0.2, 0.3],
        ];
        $monthly = [ // dibayar tanggal tertentu
            [1, '5-2011', 'Pembayaran gaji karyawan', 'Karyawan', 80],
            [10, '5-2021', 'Iuran BPJS karyawan', 'BPJS', 14],
            [5, '5-2020', 'Sewa kantor & tiang', 'Pemilik Gedung / PLN Tiang', 22],
            [15, '5-2033', 'Setoran pajak PPh & PPN', 'Kas Negara', 35],
        ];

        $start = now()->subMonthsNoOverflow(2)->startOfMonth();
        $today = now()->startOfDay();

        foreach (Company::subsidiaries() as $company) {
            $k = $scale[$company->code] ?? 0.5;
            $cash = CashAccount::where('company_id', $company->id)->orderBy('code')->get()->keyBy('code');
            $kas = $cash->first(fn ($c) => $c->type === 'cash');
            $banks = $cash->filter(fn ($c) => $c->type !== 'cash')->values();
            $ops = $banks->first();
            $recv = $banks->get(1) ?? $ops;
            $kasir = User::where('company_id', $company->id)->where('position', 'Kasir')->first() ?? User::where('company_id', $company->id)->first();
            $approver = User::where('company_id', $company->id)->whereIn('level', ['lead', 'manager'])->orderByRaw("case level when 'lead' then 1 else 2 end")->first() ?? $kasir;
            $divs = \App\Models\Division::where('company_id', $company->id)->pluck('id', 'code');
            $seq = [];
            $rows = [];
            $bal = $cash->mapWithKeys(fn ($c) => [$c->id => (float) $c->opening_balance])->all();

            $add = function (Carbon $d, string $type, ?string $code, $cashAcc, $amount, string $desc, ?string $party, $to = null) use (&$rows, &$seq, &$bal, $company, $acc, $kasir, $approver, $today, $divs) {
                $key = $type.$d->format('Ym');
                $seq[$key] = ($seq[$key] ?? 0) + 1;
                $isToday = $d->isSameDay($today);
                $status = $isToday && mt_rand(1, 100) <= 45 ? 'submitted' : 'approved';
                $created = $d->copy()->setTime(mt_rand(8, 16), mt_rand(0, 59));
                $amount = round($amount, -3);
                $bal[$cashAcc->id] += $type === 'in' ? $amount : -$amount;
                if ($to) {
                    $bal[$to->id] += $amount;
                }
                $rows[] = [
                    'id' => (string) \Illuminate\Support\Str::ulid($created), // ULID berurutan waktu
                    'company_id' => $company->id,
                    'number' => Transaction::PREFIX[$type].'-'.$company->code.'-'.$d->format('Ym').'-'.str_pad((string) $seq[$key], 4, '0', STR_PAD_LEFT),
                    'date' => $d->toDateString(), 'type' => $type,
                    'cash_account_id' => $cashAcc->id, 'to_cash_account_id' => $to?->id,
                    'account_id' => $code ? $acc[$code] : null,
                    'division_id' => $type === 'out' ? ($divs[collect(['OPS', 'OPS', 'FINACC', 'SALES', 'HRGA'])->random()] ?? null) : ($divs['SALES'] ?? null),
                    'amount' => $amount, 'description' => $desc, 'counterparty' => $party,
                    'reference' => $type === 'in' ? 'INV-'.$d->format('ymd').'-'.mt_rand(100, 999) : (mt_rand(0, 1) ? 'NOTA-'.mt_rand(1000, 9999) : null),
                    'payment_method' => $cashAcc->type === 'cash' ? 'tunai' : ($cashAcc->type === 'ewallet' ? 'qris' : 'transfer'),
                    'status' => $status, 'created_by' => $kasir?->id,
                    'approved_by' => $status === 'approved' ? $approver?->id : null,
                    'approved_at' => $status === 'approved' ? $created->copy()->addHours(2) : null,
                    'created_at' => $created, 'updated_at' => $created,
                ];
            };
            $pick = function (array $list) {
                $total = array_sum(array_column($list, 5));
                $r = mt_rand() / mt_getrandmax() * $total;
                foreach ($list as $item) {
                    if (($r -= $item[5]) <= 0) {
                        return $item;
                    }
                }

                return end($list);
            };

            for ($d = $start->copy(); $d->lte($today); $d->addDay()) {
                $weekend = $d->isWeekend();
                $nIn = $weekend ? mt_rand(1, 3) : mt_rand(2, 5);
                $nOut = $weekend ? mt_rand(1, 2) : mt_rand(2, 5);
                for ($i = 0; $i < $nIn; $i++) {
                    [$code, $desc, $parties, $min, $max] = $pick($income);
                    $target = $desc === 'Pembayaran tagihan internet pelanggan' && mt_rand(0, 2) === 0 && $cash->has('QRIS') ? $cash['QRIS'] : ($code === '4-1011' && mt_rand(0, 1) ? $kas : $recv);
                    $add($d, 'in', $code, $target, mt_rand((int) ($min * 1000), (int) ($max * 1000)) * 1000 * $k, $desc, $parties[array_rand($parties)]);
                }
                for ($i = 0; $i < $nOut; $i++) {
                    [$code, $desc, $parties, $min, $max] = $pick($expense);
                    $from = in_array($code, ['5-2034', '5-2012', '5-2015']) ? $kas : $ops;
                    $add($d, 'out', $code, $from, mt_rand((int) ($min * 1000), (int) ($max * 1000)) * 1000 * $k, $desc, $parties[array_rand($parties)]);
                }
                foreach ($monthly as [$day, $code, $desc, $party, $amt]) {
                    if ($d->day === $day) {
                        $add($d, 'out', $code, $ops, $amt * 1_000_000 * $k * (0.95 + mt_rand(0, 10) / 100), $desc.' '.$d->translatedFormat('F Y'), $party);
                    }
                }
                // pindah buku: tiap Senin setor penerimaan ke operasional, isi kas kecil tiap Jumat
                // pindah buku: setor penerimaan ke operasional tiap Senin & Kamis (±75% saldo), tarik saldo gateway tiap Rabu
                if (($d->isMonday() || $d->isThursday()) && $recv->id !== $ops->id && $bal[$recv->id] > 20_000_000) {
                    $add($d, 'transfer', null, $recv, floor($bal[$recv->id] * 0.75 / 1_000_000) * 1_000_000, 'Pindah dana penerimaan ke rekening operasional', null, $ops);
                }
                if ($d->isWednesday() && $cash->has('QRIS') && $cash['QRIS']->id !== $recv->id && $bal[$cash['QRIS']->id] > 10_000_000) {
                    $add($d, 'transfer', null, $cash['QRIS'], floor($bal[$cash['QRIS']->id] * 0.8 / 1_000_000) * 1_000_000, 'Penarikan saldo payment gateway ke rekening operasional', null, $ops);
                }
                if ($d->isFriday() && $bal[$kas->id] < 15_000_000) {
                    $add($d, 'transfer', null, $ops, (20 - floor($bal[$kas->id] / 1_000_000)) * 1_000_000, 'Pengisian kas kecil', null, $kas);
                }
            }
            foreach (array_chunk($rows, 200) as $chunk) {
                Transaction::insert($chunk);
            }

            // Buku besar: saldo awal (dari saldo awal rekening) + jurnal otomatis seluruh transaksi kas
            $opening = Ledger::saveDraft($company, [
                'date' => $start->copy()->subDay()->toDateString(), 'memo' => 'Saldo awal '.$company->shortName(), 'source' => 'opening',
                'lines' => Ledger::openingLines($company, []),
            ], null, $approver);
            Ledger::post($opening, $approver);
            Ledger::rebuildCashJournals($company->id);

            // Tutup buku: semua hari sebelum kemarin; kemarin hanya sebagian perusahaan
            $closeUntil = in_array($company->code, ['PT1', 'PT3']) ? $today->copy()->subDay() : $today->copy()->subDays(2);
            for ($d = $start->copy(); $d->lte($closeUntil); $d->addDay()) {
                $s = Finance::daySummary($company, $d);
                DailyClosing::create([
                    'company_id' => $company->id, 'date' => $d->toDateString(),
                    'opening' => $s['opening'], 'income' => $s['income'], 'expense' => $s['expense'], 'closing' => $s['closing'],
                    'tx_count' => $s['count'], 'closed_by' => $approver?->id,
                ]);
            }
        }
    }
}
