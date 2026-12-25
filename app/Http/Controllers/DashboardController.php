<?php

namespace App\Http\Controllers;

use App\Models\CashAccount;
use App\Models\Company;
use App\Models\Transaction;
use App\Support\Access;
use App\Support\Finance;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $today = now()->startOfDay();
        $monthStart = now()->startOfMonth();

        // Beranda MSA: ringkasan konsolidasi seluruh perusahaan turunan
        if (Access::activeIsHolding()) {
            $companies = Company::subsidiaries();
            $ids = $companies->pluck('id')->all();
            $rows = $companies->map(fn ($c) => Finance::daySummary($c, $today) + ['balance' => Finance::balance($c->id)]);
            $mtd = Finance::totalsByCompany($ids, $monthStart, $today);

            return view('dashboard-msa', [
                'companies' => $companies,
                'rows' => $rows,
                'mtd' => $mtd,
                'series' => Finance::dailySeries($ids, $today->copy()->subDays(29), $today),
                'balance' => array_sum($rows->pluck('balance')->all()),
                'today' => $today,
                'canConsolidate' => Access::canViewConsolidation(),
            ]);
        }

        $company = Access::company();
        $cid = $company->id;
        $tx = Access::transactionsQuery();
        $today_s = Finance::daySummary($company, $today);
        $mtd = Finance::totalsByCompany([$cid], $monthStart, $today)[$cid];
        $cash = CashAccount::where('company_id', $cid)->where('is_active', true)->orderBy('code')->get()
            ->each(fn ($a) => $a->setAttribute('bal', $a->balance()));
        $topExpense = Transaction::query()->selectRaw('account_id, sum(amount) as total')
            ->where('company_id', $cid)->where('status', 'approved')->where('type', 'out')
            ->whereDate('date', '>=', $monthStart->toDateString())->groupBy('account_id')->orderByDesc('total')->limit(5)
            ->with('account')->get();

        return view('dashboard', [
            'company' => $company,
            'today' => $today,
            'day' => $today_s,
            'mtd' => $mtd,
            'balance' => $cash->sum('bal'),
            'cash' => $cash,
            'series' => Finance::dailySeries([$cid], $today->copy()->subDays(29), $today),
            'recent' => (clone $tx)->with(['account', 'cashAccount', 'toCashAccount', 'creator'])->orderByDesc('date')->orderByDesc('id')->limit(8)->get(),
            'pending' => Access::canApproveAny() ? Transaction::where('company_id', $cid)->where('status', 'submitted')->count() : 0,
            'mine' => Transaction::where('company_id', $cid)->where('created_by', auth()->id())->whereIn('status', ['draft', 'rejected'])->count(),
            'topExpense' => $topExpense,
            'lastClosed' => Finance::lastClosed($cid),
        ]);
    }
}
