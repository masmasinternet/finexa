<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\CashAccount;
use App\Models\Company;
use App\Models\DailyClosing;
use App\Models\Transaction;
use App\Support\Access;
use App\Support\Finance;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** Rekapitulasi Management Satu Atap atas transaksi harian seluruh perusahaan turunan. */
class ConsolidationController extends Controller
{
    public function daily(Request $request)
    {
        abort_unless(Access::canViewConsolidation(), 403);
        $date = $request->input('date') ? Carbon::parse($request->input('date'))->startOfDay() : now()->startOfDay();

        return view('consolidation.daily', $this->dailyData($date));
    }

    public function monthly(Request $request)
    {
        abort_unless(Access::canViewConsolidation(), 403);

        return view('consolidation.monthly', $this->monthlyData($request));
    }

    public function accounts(Request $request)
    {
        abort_unless(Access::canViewConsolidation(), 403);

        return view('consolidation.accounts', $this->accountsData($request));
    }

    public function balances(Request $request)
    {
        abort_unless(Access::canViewConsolidation(), 403);
        $date = $request->input('date') ? Carbon::parse($request->input('date'))->startOfDay() : now()->startOfDay();
        $companies = Company::subsidiaries();
        $accounts = CashAccount::whereIn('company_id', $companies->pluck('id'))->orderBy('company_id')->orderBy('code')->get()
            ->each(fn ($a) => $a->setAttribute('bal', $a->balance($date)))->groupBy('company_id');

        return view('consolidation.balances', compact('date', 'companies', 'accounts'));
    }

    public function export(Request $request)
    {
        abort_unless(Access::canViewConsolidation(), 403);
        $kind = $request->input('kind', 'daily');
        $rows = [];
        if ($kind === 'monthly') {
            $d = $this->monthlyData($request);
            $rows[] = array_merge(['Tanggal'], $d['companies']->flatMap(fn ($c) => [$c->shortName().' Masuk', $c->shortName().' Keluar'])->all(), ['Total Masuk', 'Total Keluar', 'Bersih']);
            foreach ($d['matrix'] as $day => $r) {
                $line = [$day];
                foreach ($d['companies'] as $c) {
                    $line[] = $r[$c->id]['in'];
                    $line[] = $r[$c->id]['out'];
                }
                $rows[] = array_merge($line, [$r['in'], $r['out'], $r['in'] - $r['out']]);
            }
            $file = 'rekap-bulanan-'.$d['month']->format('Y-m');
        } elseif ($kind === 'accounts') {
            $d = $this->accountsData($request);
            $rows[] = array_merge(['Kode', 'Akun', 'Jenis'], $d['companies']->map->shortName()->all(), ['Total']);
            foreach ($d['lines'] as $l) {
                $rows[] = array_merge([$l['account']->code, $l['account']->name, $l['kind'] === 'income' ? 'Penerimaan' : 'Pengeluaran'], $d['companies']->map(fn ($c) => $l['values'][$c->id] ?? 0)->all(), [$l['total']]);
            }
            $file = 'rekap-akun-'.$d['from']->format('Ymd').'-'.$d['to']->format('Ymd');
        } else {
            $date = $request->input('date') ? Carbon::parse($request->input('date')) : now();
            $d = $this->dailyData($date);
            $rows[] = ['Perusahaan', 'Saldo Awal', 'Masuk', 'Keluar', 'Saldo Akhir', 'Jml Transaksi', 'Menunggu', 'Status'];
            foreach ($d['rows'] as $r) {
                $rows[] = [$r['company']->name, $r['opening'], $r['income'], $r['expense'], $r['closing'], $r['count'], $r['pending'], $r['closed'] ? 'Sudah tutup buku' : 'Belum tutup buku'];
            }
            $t = $d['total'];
            $rows[] = ['TOTAL GRUP', $t['opening'], $t['income'], $t['expense'], $t['closing'], $t['count'], $t['pending'], ''];
            $file = 'rekap-harian-'.$date->format('Y-m-d');
        }

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            foreach ($rows as $r) {
                fputcsv($out, $r, ';');
            }
            fclose($out);
        }, $file.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    // ------------------------------------------------------------------

    protected function dailyData(Carbon $date): array
    {
        $companies = Company::subsidiaries();
        $rows = $companies->map(fn ($c) => Finance::daySummary($c, $date))->all();
        $total = ['opening' => 0, 'income' => 0, 'expense' => 0, 'closing' => 0, 'count' => 0, 'pending' => 0, 'closed' => 0];
        foreach ($rows as $r) {
            foreach (['opening', 'income', 'expense', 'closing', 'count', 'pending'] as $k) {
                $total[$k] += $r[$k];
            }
            $total['closed'] += $r['closed'] ? 1 : 0;
        }
        $ids = $companies->pluck('id')->all();
        $trendFrom = $date->copy()->subDays(13);
        $trend = Finance::dailySeries($ids, $trendFrom, $date);
        $latest = Transaction::with(['company', 'account'])->whereIn('company_id', $ids)->where('status', 'approved')
            ->whereDate('date', $date->toDateString())->orderByDesc('amount')->limit(10)->get();

        return compact('date', 'companies', 'rows', 'total', 'trend', 'latest');
    }

    protected function monthlyData(Request $request): array
    {
        $m = (string) $request->input('month');
        $month = preg_match('/^\d{4}-\d{2}$/', $m) ? Carbon::createFromFormat('Y-m-d', $m.'-01')->startOfDay() : now()->startOfMonth();
        $end = $month->copy()->endOfMonth()->startOfDay();
        $companies = Company::subsidiaries();
        $ids = $companies->pluck('id')->all();
        $data = Transaction::query()->selectRaw('company_id, date, type, sum(amount) as total')
            ->whereIn('company_id', $ids)->where('status', 'approved')->whereIn('type', ['in', 'out'])
            ->whereDate('date', '>=', $month->toDateString())->whereDate('date', '<=', $end->toDateString())
            ->groupBy('company_id', 'date', 'type')->get();
        $matrix = [];
        for ($d = $month->copy(); $d->lte($end); $d->addDay()) {
            $row = ['in' => 0.0, 'out' => 0.0];
            foreach ($ids as $id) {
                $row[$id] = ['in' => 0.0, 'out' => 0.0];
            }
            $matrix[$d->toDateString()] = $row;
        }
        foreach ($data as $r) {
            $k = Carbon::parse($r->date)->toDateString();
            $matrix[$k][$r->company_id][$r->type] += (float) $r->total;
            $matrix[$k][$r->type] += (float) $r->total;
        }
        $closed = DailyClosing::whereIn('company_id', $ids)->whereDate('date', '>=', $month->toDateString())->whereDate('date', '<=', $end->toDateString())
            ->get()->groupBy(fn ($c) => $c->date->toDateString())->map(fn ($g) => $g->pluck('company_id')->all());
        $totals = Finance::totalsByCompany($ids, $month, $end);

        return compact('month', 'companies', 'matrix', 'closed', 'totals');
    }

    protected function accountsData(Request $request): array
    {
        $from = $request->input('from') ? Carbon::parse($request->input('from'))->startOfDay() : now()->startOfMonth();
        $to = $request->input('to') ? Carbon::parse($request->input('to'))->startOfDay() : now()->startOfDay();
        $companies = Company::subsidiaries();
        $by = Finance::totalsByAccountType($companies->pluck('id')->all(), $from, $to);
        $lines = [];
        $sum = ['income' => array_fill_keys($companies->pluck('id')->all(), 0.0), 'expense' => array_fill_keys($companies->pluck('id')->all(), 0.0)];
        $accounts = Account::where('is_header', false)->where('is_cash', false)->orderBy('code')->get();
        foreach (['in' => 'income', 'out' => 'expense'] as $tt => $kind) {
            foreach ($accounts as $a) {
                $values = $by[$tt][$a->id] ?? [];
                if (! $values && ! ($request->boolean('all') && $a->type === $kind)) {
                    continue;
                }
                foreach ($values as $cid => $v) {
                    $sum[$kind][$cid] = ($sum[$kind][$cid] ?? 0) + $v;
                }
                $lines[] = ['account' => $a, 'kind' => $kind, 'values' => $values, 'total' => array_sum($values)];
            }
        }

        return compact('from', 'to', 'companies', 'lines', 'sum');
    }
}
