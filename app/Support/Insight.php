<?php

namespace App\Support;

use App\Models\Account;
use App\Models\Journal;
use App\Models\JournalLine;
use App\Models\Transaction;
use Carbon\Carbon;

/**
 * Ringkasan akuntansi untuk beranda & bilah info: posisi neraca, laba rugi,
 * rasio sederhana, status periode dan pekerjaan akuntansi yang tertunda.
 * Hanya jurnal berstatus posted yang dihitung.
 */
class Insight
{
    /** Bilah info ringan untuk setiap halaman (beberapa query kecil). */
    public static function strip(array $companyIds, bool $group = false): array
    {
        $today = now();
        $fy = Ledger::fiscalYearStart($today);
        $periods = Ledger::periodGrid($companyIds, $today->year);
        $openNow = collect($periods)->filter(fn ($m) => ($m[$today->month] ?? 'open') === 'open')->count();
        $prev = $today->copy()->subMonthNoOverflow();
        $prevGrid = $prev->year === $today->year ? $periods : Ledger::periodGrid($companyIds, $prev->year);
        $prevOpen = collect($prevGrid)->filter(fn ($m) => ($m[$prev->month] ?? 'open') === 'open')->count();
        $tot = JournalLine::query()->join('journals', 'journals.id', '=', 'journal_lines.journal_id')
            ->where('journals.status', 'posted')->whereIn('journal_lines.company_id', $companyIds)
            ->selectRaw('coalesce(sum(journal_lines.debit),0) as d, coalesce(sum(journal_lines.credit),0) as c')->first();

        return [
            'period' => $today->translatedFormat('F Y'),
            'period_status' => $openNow === count($companyIds) ? 'open' : ($openNow === 0 ? 'closed' : 'mixed'),
            'open_count' => $openNow,
            'prev_label' => $prev->translatedFormat('F Y'),
            'prev_open' => $prevOpen,
            'fy_label' => $fy->translatedFormat('M Y').' – '.$fy->copy()->addYear()->subDay()->translatedFormat('M Y'),
            'drafts' => Journal::whereIn('company_id', $companyIds)->where('status', 'draft')->count(),
            'pending_tx' => Transaction::whereIn('company_id', $companyIds)->where('status', 'submitted')->count(),
            'balanced' => abs((float) $tot->d - (float) $tot->c) < 0.01,
            'diff' => (float) $tot->d - (float) $tot->c,
            'entities' => count($companyIds),
            'group' => $group,
        ];
    }

    /** Posisi keuangan & laba rugi per tanggal (default hari ini). */
    public static function snapshot(array $companyIds, $date = null): array
    {
        $to = Carbon::parse($date ?? now())->startOfDay();
        $fy = Ledger::fiscalYearStart($to);
        $m0 = $to->copy()->startOfMonth();
        $acc = Account::query()->get(['id', 'code', 'type', 'is_cash'])->keyBy('id');

        $sum = function (array $bal, string $key) use ($acc) {
            $t = ['asset' => 0.0, 'liability' => 0.0, 'equity' => 0.0, 'income' => 0.0, 'expense' => 0.0, 'cash' => 0.0, 'cur_asset' => 0.0, 'cur_liab' => 0.0];
            foreach ($bal as $aid => $byCo) {
                $a = $acc[$aid] ?? null;
                if (! $a) {
                    continue;
                }
                $v = array_sum(array_column($byCo, $key));
                $t[$a->type] = ($t[$a->type] ?? 0) + $v;
                if ($a->is_cash) {
                    $t['cash'] += $v;
                }
                if (str_starts_with($a->code, '1-1')) {
                    $t['cur_asset'] += $v;
                }
                if (str_starts_with($a->code, '2-1')) {
                    $t['cur_liab'] += $v;
                }
            }

            return $t;
        };

        $ytd = $sum(Ledger::balances($companyIds, $fy, $to), 'close');
        $mtdBal = Ledger::balances($companyIds, $m0, $to);
        $mIn = $mEx = 0.0;
        foreach ($mtdBal as $aid => $byCo) {
            $a = $acc[$aid] ?? null;
            if ($a?->type === 'income') {
                $mIn += array_sum(array_column($byCo, 'credit')) - array_sum(array_column($byCo, 'debit'));
            } elseif ($a?->type === 'expense') {
                $mEx += array_sum(array_column($byCo, 'debit')) - array_sum(array_column($byCo, 'credit'));
            }
        }

        $revenue = -$ytd['income'];
        $expense = $ytd['expense'];
        $profit = $revenue - $expense;
        $assets = $ytd['asset'];
        $liab = -$ytd['liability'];
        $equity = -$ytd['equity'] + $profit;

        return [
            'date' => $to, 'fy_start' => $fy,
            'assets' => $assets, 'liabilities' => $liab, 'equity' => $equity, 'cash' => $ytd['cash'],
            'revenue' => $revenue, 'expense' => $expense, 'profit' => $profit,
            'margin' => $revenue > 0 ? $profit / $revenue * 100 : null,
            'm_revenue' => $mIn, 'm_expense' => $mEx, 'm_profit' => $mIn - $mEx,
            'current_ratio' => -$ytd['cur_liab'] > 0.5 ? $ytd['cur_asset'] / -$ytd['cur_liab'] : null,
            'der' => $equity > 0.5 ? $liab / $equity : null,
            'check' => $assets - ($liab + $equity),
        ];
    }

    /** Pendapatan vs beban per bulan (n bulan terakhir). */
    public static function monthly(array $companyIds, int $months = 6): array
    {
        $out = [];
        $types = Account::whereIn('type', ['income', 'expense'])->pluck('type', 'id');
        for ($i = $months - 1; $i >= 0; $i--) {
            $m0 = now()->startOfMonth()->subMonthsNoOverflow($i);
            $m1 = $m0->copy()->endOfMonth();
            $rows = JournalLine::query()->join('journals', 'journals.id', '=', 'journal_lines.journal_id')
                ->where('journals.status', 'posted')->whereIn('journal_lines.company_id', $companyIds)
                ->whereIn('journal_lines.account_id', $types->keys())
                ->whereBetween('journals.date', [$m0->toDateString(), $m1->toDateString()])
                ->selectRaw('journal_lines.account_id, sum(journal_lines.debit) as d, sum(journal_lines.credit) as c')
                ->groupBy('journal_lines.account_id')->get();
            $in = $ex = 0.0;
            foreach ($rows as $r) {
                if ($types[$r->account_id] === 'income') {
                    $in += $r->c - $r->d;
                } else {
                    $ex += $r->d - $r->c;
                }
            }
            $out[] = ['label' => $m0->translatedFormat('M y'), 'in' => $in, 'out' => $ex, 'profit' => $in - $ex];
        }

        return $out;
    }

    /** Beban terbesar tahun berjalan (dari buku besar). */
    public static function topExpenses(array $companyIds, int $limit = 5): array
    {
        $fy = Ledger::fiscalYearStart(now())->toDateString();
        $rows = JournalLine::query()->join('journals', 'journals.id', '=', 'journal_lines.journal_id')
            ->join('accounts', 'accounts.id', '=', 'journal_lines.account_id')
            ->where('journals.status', 'posted')->whereIn('journal_lines.company_id', $companyIds)
            ->where('accounts.type', 'expense')->whereDate('journals.date', '>=', $fy)
            ->selectRaw('accounts.code, accounts.name, sum(journal_lines.debit) - sum(journal_lines.credit) as total')
            ->groupBy('accounts.code', 'accounts.name')->orderByDesc('total')->limit($limit)->get();

        return $rows->map(fn ($r) => ['code' => $r->code, 'name' => $r->name, 'total' => (float) $r->total])->all();
    }
}
