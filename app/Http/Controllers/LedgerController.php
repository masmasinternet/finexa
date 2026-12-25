<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Company;
use App\Support\Access;
use App\Support\Coa;
use App\Support\Ledger;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** Buku Besar & Neraca Saldo (per PT, atau semua PT berdampingan saat Konsolidasi aktif). */
class LedgerController extends Controller
{
    public function book(Request $request)
    {
        Access::applyEntityParam();
        abort_unless(Access::canViewLedger(), 403);
        [$from, $to] = $this->range($request);
        $ids = $this->companyIds($request);
        $accounts = Account::where('is_active', true)->orderBy('code')->get();
        $account = $request->account ? $accounts->firstWhere('id', $request->account) : null;
        $account ??= $accounts->firstWhere('code', '1-1013') ?? $accounts->firstWhere('is_header', false);
        $data = $account && ! $account->is_header ? Ledger::ledger($ids, $account, $from, $to) : null;

        return view('ledger.book', [
            'accounts' => $accounts, 'account' => $account, 'data' => $data, 'from' => $from, 'to' => $to,
            'companies' => Access::activeIsHolding() ? Company::subsidiaries() : collect(), 'multi' => count($ids) > 1,
        ]);
    }

    public function trial(Request $request)
    {
        Access::applyEntityParam();
        abort_unless(Access::canViewLedger(), 403);
        [$from, $to] = $this->range($request);
        $data = $this->trialData($request, $from, $to);
        if ($request->query('format') === 'csv') {
            return $this->csv($data, $from, $to);
        }

        return view('ledger.trial', $data + ['from' => $from, 'to' => $to]);
    }

    protected function trialData(Request $request, string $from, string $to): array
    {
        $ids = $this->companyIds($request);
        $companies = Company::whereIn('id', $ids)->orderBy('code')->get();
        $bal = Ledger::balances($ids, $from, $to);
        $accounts = Account::orderBy('code')->get();
        $showZero = $request->boolean('nol');

        // Saldo per akun (rincian) lalu dijumlahkan ke akun induknya.
        $rows = [];
        foreach ($accounts as $a) {
            $per = [];
            foreach ($companies as $c) {
                $per[$c->id] = $bal[$a->id][$c->id] ?? ['open' => 0.0, 'debit' => 0.0, 'credit' => 0.0, 'close' => 0.0];
            }
            $rows[$a->id] = ['account' => $a, 'per' => $per, 'depth' => 0];
        }
        $byParent = $accounts->groupBy('parent_id');
        $sum = function ($id) use (&$sum, &$rows, $byParent, $companies) {
            foreach ($byParent[$id] ?? [] as $child) {
                $sum($child->id);
                foreach ($companies as $c) {
                    foreach (['open', 'debit', 'credit', 'close'] as $k) {
                        $rows[$id]['per'][$c->id][$k] += $rows[$child->id]['per'][$c->id][$k];
                    }
                }
            }
        };
        $depth = function ($a) use ($accounts) {
            $d = 0;
            $p = $a->parent_id;
            while ($p && $d < 6) {
                $d++;
                $p = $accounts->firstWhere('id', $p)?->parent_id;
            }

            return $d;
        };
        foreach ($accounts->whereNull('parent_id') as $root) {
            $sum($root->id);
        }
        foreach ($rows as $id => &$r) {
            $r['depth'] = $depth($r['account']);
            $r['total'] = ['open' => 0.0, 'debit' => 0.0, 'credit' => 0.0, 'close' => 0.0];
            foreach ($r['per'] as $v) {
                foreach ($r['total'] as $k => $_) {
                    $r['total'][$k] += $v[$k];
                }
            }
            $r['empty'] = abs($r['total']['open']) < 0.005 && abs($r['total']['debit']) < 0.005 && abs($r['total']['credit']) < 0.005;
        }
        unset($r);
        if (! $showZero) {
            $rows = array_filter($rows, fn ($r) => ! $r['empty']);
        }

        // Total kontrol dari akun rincian (tanpa induk)
        $totals = ['debit' => 0.0, 'credit' => 0.0, 'close_d' => 0.0, 'close_c' => 0.0, 'open_d' => 0.0, 'open_c' => 0.0];
        $perCo = [];
        foreach ($rows as $r) {
            if ($r['account']->is_header) {
                continue;
            }
            $t = $r['total'];
            $totals['debit'] += $t['debit'];
            $totals['credit'] += $t['credit'];
            $totals[$t['close'] >= 0 ? 'close_d' : 'close_c'] += abs($t['close']);
            $totals[$t['open'] >= 0 ? 'open_d' : 'open_c'] += abs($t['open']);
            foreach ($r['per'] as $cid => $v) {
                $perCo[$cid]['d'] = ($perCo[$cid]['d'] ?? 0) + ($v['close'] > 0 ? $v['close'] : 0);
                $perCo[$cid]['c'] = ($perCo[$cid]['c'] ?? 0) + ($v['close'] < 0 ? -$v['close'] : 0);
            }
        }

        return [
            'rows' => $rows, 'companies' => $companies, 'multi' => count($ids) > 1, 'totals' => $totals, 'perCo' => $perCo,
            'showZero' => $showZero, 'allCompanies' => Access::activeIsHolding() ? Company::subsidiaries() : collect(),
        ];
    }

    protected function csv(array $d, string $from, string $to)
    {
        $name = 'neraca-saldo-'.$from.'-sd-'.$to.'.csv';

        return response()->streamDownload(function () use ($d) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            $head = ['Kode', 'Nama Akun', 'Jenis', 'Induk?'];
            if ($d['multi']) {
                foreach ($d['companies'] as $c) {
                    $head[] = 'Saldo akhir '.$c->shortName();
                }
            }
            array_push($head, 'Saldo awal', 'Debit', 'Kredit', 'Saldo akhir');
            fputcsv($out, $head, ';');
            foreach ($d['rows'] as $r) {
                $a = $r['account'];
                $line = [$a->code, $a->name, Coa::TYPES[$a->type] ?? $a->type, $a->is_header ? 'ya' : ''];
                if ($d['multi']) {
                    foreach ($d['companies'] as $c) {
                        $line[] = round($r['per'][$c->id]['close'], 2);
                    }
                }
                array_push($line, round($r['total']['open'], 2), round($r['total']['debit'], 2), round($r['total']['credit'], 2), round($r['total']['close'], 2));
                fputcsv($out, $line, ';');
            }
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Konsolidasi: boleh disaring ke satu PT lewat ?company=. */
    protected function companyIds(Request $request): array
    {
        $ids = Access::ledgerCompanyIds();
        if ($request->company && in_array($request->company, $ids, true)) {
            return [$request->company];
        }

        return $ids;
    }

    protected function range(Request $request): array
    {
        $from = $request->date('from') ?? Ledger::fiscalYearStart(today());
        $to = $request->date('to') ?? today();

        return [Carbon::parse($from)->toDateString(), Carbon::parse($to)->toDateString()];
    }
}
