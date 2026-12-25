<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\CashAccount;
use App\Models\Transaction;
use App\Support\Access;
use App\Support\Finance;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ReportController extends Controller
{
    /** Buku kas / mutasi per rekening dengan saldo berjalan. */
    public function cashbook(Request $request)
    {
        if ($r = $this->holdingRedirect()) {
            return $r;
        }
        abort_unless(Access::canViewReports(), 403);
        $cashAccounts = CashAccount::where('company_id', Access::companyId())->orderBy('code')->get();
        [$from, $to] = $this->period($request);
        $account = $cashAccounts->firstWhere('id', (string) $request->input('cash_account_id')) ?? $cashAccounts->first();
        $rows = collect();
        $opening = 0;
        if ($account) {
            $opening = $account->balance($from->copy()->subDay());
            $rows = Transaction::with(['account', 'cashAccount', 'toCashAccount'])->where('status', 'approved')
                ->where(fn ($w) => $w->where('cash_account_id', $account->id)->orWhere('to_cash_account_id', $account->id))
                ->whereDate('date', '>=', $from->toDateString())->whereDate('date', '<=', $to->toDateString())
                ->orderBy('date')->orderBy('id')->get();
            $bal = $opening;
            foreach ($rows as $r) {
                $in = ($r->type === 'in' || ($r->type === 'transfer' && $r->to_cash_account_id == $account->id)) ? (float) $r->amount : 0;
                $out = $in ? 0 : (float) $r->amount;
                $bal += $in - $out;
                $r->setAttribute('debit', $in);
                $r->setAttribute('credit', $out);
                $r->setAttribute('running', $bal);
            }
        }

        return view('reports.cashbook', compact('cashAccounts', 'account', 'rows', 'opening', 'from', 'to'));
    }

    /** Laporan arus kas per akun (kategori). */
    public function cashflow(Request $request)
    {
        if ($r = $this->holdingRedirect()) {
            return $r;
        }
        abort_unless(Access::canViewReports(), 403);

        return view($request->boolean('print') ? 'reports.cashflow-print' : 'reports.cashflow', $this->cashflowData($request));
    }

    public function cashflowExport(Request $request)
    {
        abort_unless(Access::canViewReports(), 403);
        $d = $this->cashflowData($request);

        return response()->streamDownload(function () use ($d) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Laporan Arus Kas', $d['company']->name, $d['from']->format('Y-m-d').' s/d '.$d['to']->format('Y-m-d')], ';');
            fputcsv($out, ['Saldo awal', $d['opening']], ';');
            foreach (['income' => 'PENERIMAAN', 'expense' => 'PENGELUARAN'] as $type => $label) {
                fputcsv($out, [$label], ';');
                foreach ($d['lines'][$type] as $l) {
                    fputcsv($out, [$l['account']->code, $l['account']->name, $l['total']], ';');
                }
                fputcsv($out, ['', 'Total '.strtolower($label), $d['totals'][$type]], ';');
            }
            fputcsv($out, ['Arus kas bersih', $d['totals']['income'] - $d['totals']['expense']], ';');
            fputcsv($out, ['Saldo akhir', $d['closing']], ';');
            fclose($out);
        }, 'arus-kas-'.$d['company']->code.'-'.$d['from']->format('Ymd').'-'.$d['to']->format('Ymd').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Laporan kas harian per rekening (bahan rekap harian MSA). */
    public function daily(Request $request)
    {
        if ($r = $this->holdingRedirect()) {
            return $r;
        }
        abort_unless(Access::canViewReports(), 403);
        $company = Access::company();
        $date = $request->input('date') ? Carbon::parse($request->input('date')) : now();
        $d = $date->toDateString();
        $accounts = CashAccount::where('company_id', $company->id)->orderBy('code')->get()->map(function ($a) use ($date, $d) {
            $q = Transaction::where('status', 'approved')->whereDate('date', $d);
            $a->setAttribute('open', $a->balance($date->copy()->subDay()));
            $a->setAttribute('in', (float) (clone $q)->where('cash_account_id', $a->id)->where('type', 'in')->sum('amount'));
            $a->setAttribute('out', (float) (clone $q)->where('cash_account_id', $a->id)->where('type', 'out')->sum('amount'));
            $a->setAttribute('tin', (float) (clone $q)->where('to_cash_account_id', $a->id)->where('type', 'transfer')->sum('amount'));
            $a->setAttribute('tout', (float) (clone $q)->where('cash_account_id', $a->id)->where('type', 'transfer')->sum('amount'));
            $a->setAttribute('close', $a->open + $a->in - $a->out + $a->tin - $a->tout);

            return $a;
        });
        $rows = Transaction::with(['account', 'cashAccount', 'toCashAccount'])->where('company_id', $company->id)
            ->where('status', 'approved')->whereDate('date', $d)->orderBy('type')->orderBy('id')->get();

        return view($request->boolean('print') ? 'reports.daily-print' : 'reports.daily', [
            'company' => $company, 'date' => $date, 'accounts' => $accounts, 'rows' => $rows,
            'summary' => Finance::daySummary($company, $date)
        ]);
    }

    protected function cashflowData(Request $request): array
    {
        $company = Access::company();
        [$from, $to] = $this->period($request);
        // Penerimaan = transaksi kas masuk, pengeluaran = kas keluar (dikelompokkan per akun lawan).
        $by = Finance::totalsByAccountType([$company->id], $from, $to);
        $lines = ['income' => [], 'expense' => []];
        $totals = ['income' => 0.0, 'expense' => 0.0];
        foreach (Account::where('is_header', false)->where('is_cash', false)->orderBy('code')->get() as $a) {
            foreach (['in' => 'income', 'out' => 'expense'] as $tt => $key) {
                $v = $by[$tt][$a->id][$company->id] ?? 0;
                $default = ($key === 'income' && $a->type === 'income') || ($key === 'expense' && $a->type === 'expense');
                if ($v || ($request->boolean('all') && $default)) {
                    $lines[$key][] = ['account' => $a, 'total' => $v];
                    $totals[$key] += $v;
                }
            }
        }
        $opening = Finance::balance($company->id, $from->copy()->subDay());

        return [
            'company' => $company, 'from' => $from, 'to' => $to, 'lines' => $lines, 'totals' => $totals,
            'opening' => $opening, 'closing' => $opening + $totals['income'] - $totals['expense'],
        ];
    }

    /** Periode dari ?from&to, bawaan: awal bulan ini s/d hari ini. */
    protected function period(Request $request): array
    {
        $from = $request->input('from') ? Carbon::parse($request->input('from'))->startOfDay() : now()->startOfMonth();
        $to = $request->input('to') ? Carbon::parse($request->input('to'))->startOfDay() : now()->startOfDay();
        if ($to->lt($from)) {
            [$from, $to] = [$to, $from];
        }

        return [$from, $to];
    }
}
