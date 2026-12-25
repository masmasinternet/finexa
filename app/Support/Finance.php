<?php

namespace App\Support;

use App\Models\CashAccount;
use App\Models\Company;
use App\Models\DailyClosing;
use App\Models\Transaction;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Perhitungan saldo & rekap. Hanya transaksi berstatus "approved" yang memengaruhi saldo.
 * Pindah buku (transfer) antar rekening satu perusahaan tidak dihitung sebagai pemasukan/pengeluaran.
 */
class Finance
{
    public static function rupiah($v, bool $short = false): string
    {
        $v = (float) $v;
        if ($short && abs($v) >= 1_000_000) {
            $units = [[1_000_000_000_000, 'T'], [1_000_000_000, 'M'], [1_000_000, 'jt']];
            foreach ($units as [$div, $u]) {
                if (abs($v) >= $div) {
                    return ($v < 0 ? '-' : '').'Rp '.rtrim(rtrim(number_format(abs($v) / $div, 1, ',', '.'), '0'), ',').' '.$u;
                }
            }
        }

        return ($v < 0 ? '-' : '').'Rp '.number_format(abs($v), 0, ',', '.');
    }

    public static function num($v): string
    {
        return number_format((float) $v, 0, ',', '.');
    }

    /** Pergerakan bersih rekening-rekening (approved) dalam rentang tanggal (inklusif). */
    public static function movement(array $cashIds, $from = null, $to = null): float
    {
        if (! $cashIds) {
            return 0.0;
        }
        $base = fn () => Transaction::query()->where('status', 'approved')
            ->when($from, fn ($q) => $q->whereDate('date', '>=', Carbon::parse($from)->toDateString()))
            ->when($to, fn ($q) => $q->whereDate('date', '<=', Carbon::parse($to)->toDateString()));

        $in = (clone $base())->where('type', 'in')->whereIn('cash_account_id', $cashIds)->sum('amount');
        $out = (clone $base())->whereIn('type', ['out', 'transfer'])->whereIn('cash_account_id', $cashIds)->sum('amount');
        $tin = (clone $base())->where('type', 'transfer')->whereIn('to_cash_account_id', $cashIds)->sum('amount');

        return (float) $in - (float) $out + (float) $tin;
    }

    public static function cashIds(array|string $companyIds): array
    {
        return CashAccount::whereIn('company_id', (array) $companyIds)->pluck('id')->all();
    }

    /** Saldo seluruh rekening perusahaan pada akhir tanggal $date (null = terkini). */
    public static function balance(array|string $companyIds, $date = null): float
    {
        $ids = (array) $companyIds;

        return (float) CashAccount::whereIn('company_id', $ids)->sum('opening_balance') + self::movement(self::cashIds($ids), null, $date);
    }

    /** Ringkasan satu perusahaan pada satu tanggal. */
    public static function daySummary(Company $company, $date): array
    {
        $d = Carbon::parse($date)->toDateString();
        $closing = DailyClosing::where('company_id', $company->id)->whereDate('date', $d)->first();
        $opening = self::balance($company->id, Carbon::parse($d)->subDay());
        $q = Transaction::where('company_id', $company->id)->whereDate('date', $d);
        $income = (float) (clone $q)->where('status', 'approved')->where('type', 'in')->sum('amount');
        $expense = (float) (clone $q)->where('status', 'approved')->where('type', 'out')->sum('amount');

        return [
            'company' => $company,
            'opening' => $opening,
            'income' => $income,
            'expense' => $expense,
            'net' => $income - $expense,
            'closing' => $opening + $income - $expense,
            'count' => (clone $q)->where('status', 'approved')->count(),
            'pending' => (clone $q)->whereIn('status', ['submitted', 'draft'])->count(),
            'closed' => $closing,
        ];
    }

    /** Pemasukan & pengeluaran harian (approved) per tanggal untuk beberapa perusahaan. */
    public static function dailySeries(array $companyIds, $from, $to): array
    {
        $from = Carbon::parse($from)->startOfDay();
        $to = Carbon::parse($to)->startOfDay();
        $rows = Transaction::query()
            ->selectRaw('date, type, sum(amount) as total')
            ->whereIn('company_id', $companyIds)->where('status', 'approved')->whereIn('type', ['in', 'out'])
            ->whereDate('date', '>=', $from->toDateString())->whereDate('date', '<=', $to->toDateString())
            ->groupBy('date', 'type')->get();
        $series = [];
        for ($d = $from->copy(); $d->lte($to); $d->addDay()) {
            $series[$d->toDateString()] = ['in' => 0.0, 'out' => 0.0];
        }
        foreach ($rows as $r) {
            $k = Carbon::parse($r->date)->toDateString();
            if (isset($series[$k])) {
                $series[$k][$r->type] = (float) $r->total;
            }
        }

        return $series;
    }

    /** Total per perusahaan per jenis dalam rentang tanggal: [company_id => ['in'=>, 'out'=>]]. */
    public static function totalsByCompany(array $companyIds, $from, $to): array
    {
        $rows = Transaction::query()
            ->selectRaw('company_id, type, sum(amount) as total, count(*) as n')
            ->whereIn('company_id', $companyIds)->where('status', 'approved')->whereIn('type', ['in', 'out'])
            ->whereDate('date', '>=', Carbon::parse($from)->toDateString())->whereDate('date', '<=', Carbon::parse($to)->toDateString())
            ->groupBy('company_id', 'type')->get();
        $out = [];
        foreach ($companyIds as $id) {
            $out[$id] = ['in' => 0.0, 'out' => 0.0, 'n' => 0];
        }
        foreach ($rows as $r) {
            $out[$r->company_id][$r->type] = (float) $r->total;
            $out[$r->company_id]['n'] += (int) $r->n;
        }

        return $out;
    }

    /** Total per akun (kategori) per perusahaan: [account_id => [company_id => total]]. */
    public static function totalsByAccount(array $companyIds, $from, $to): array
    {
        $rows = Transaction::query()
            ->selectRaw('account_id, company_id, sum(amount) as total')
            ->whereIn('company_id', $companyIds)->where('status', 'approved')->whereIn('type', ['in', 'out'])->whereNotNull('account_id')
            ->whereDate('date', '>=', Carbon::parse($from)->toDateString())->whereDate('date', '<=', Carbon::parse($to)->toDateString())
            ->groupBy('account_id', 'company_id')->get();
        $out = [];
        foreach ($rows as $r) {
            $out[$r->account_id][$r->company_id] = (float) $r->total;
        }

        return $out;
    }

    /** Total per jenis transaksi (in/out) per akun per perusahaan: ['in' => [account_id => [company_id => total]], 'out' => …]. */
    public static function totalsByAccountType(array $companyIds, $from, $to): array
    {
        $rows = Transaction::query()
            ->selectRaw('type, account_id, company_id, sum(amount) as total')
            ->whereIn('company_id', $companyIds)->where('status', 'approved')->whereIn('type', ['in', 'out'])->whereNotNull('account_id')
            ->whereDate('date', '>=', Carbon::parse($from)->toDateString())->whereDate('date', '<=', Carbon::parse($to)->toDateString())
            ->groupBy('type', 'account_id', 'company_id')->get();
        $out = ['in' => [], 'out' => []];
        foreach ($rows as $r) {
            $out[$r->type][$r->account_id][$r->company_id] = (float) $r->total;
        }

        return $out;
    }

    /** Apakah tanggal tsb sudah ditutup (tutup buku harian) untuk perusahaan. */
    public static function isClosed(string $companyId, $date): bool
    {
        if (Ledger::isPeriodClosed($companyId, $date)) {
            return true; // tutup buku bulanan
        }

        return DailyClosing::where('company_id', $companyId)->whereDate('date', Carbon::parse($date)->toDateString())->exists();
    }

    /** Tanggal terakhir yang sudah ditutup. */
    public static function lastClosed(string $companyId): ?Carbon
    {
        $d = DailyClosing::where('company_id', $companyId)->max('date');

        return $d ? Carbon::parse($d) : null;
    }

    public static function dbDriver(): string
    {
        return DB::connection()->getDriverName();
    }
}
