<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\FiscalPeriod;
use App\Support\Access;
use App\Support\Ledger;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Tutup buku bulanan per PT (open → closed → locked) + status seluruh PT untuk MSA. */
class PeriodController extends Controller
{
    public function index(Request $request)
    {
        Access::applyEntityParam();
        abort_unless(Access::canViewLedger() || Access::canClosePeriod(), 403);
        $year = (int) ($request->input('year') ?: now()->year);
        $holding = Access::activeIsHolding();
        $companies = $holding ? Company::subsidiaries() : collect([Access::company()]);
        $grid = Ledger::periodGrid($companies->pluck('id')->all(), $year);
        $checks = [];
        $periods = collect();
        if (! $holding) {
            $cid = Access::companyId();
            for ($m = 1; $m <= 12; $m++) {
                if ($year < now()->year || $m <= now()->month || $year < now()->year) {
                    $checks[$m] = Ledger::closeChecklist($cid, $year, $m);
                }
            }
            $periods = FiscalPeriod::with('closer')->where('company_id', $cid)->where('year', $year)->get()->keyBy('month');
        }

        return view('periods.index', compact('year', 'holding', 'companies', 'grid', 'checks', 'periods'));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'year' => ['required', 'integer', 'min:2000', 'max:2100'],
            'month' => ['required', 'integer', 'min:1', 'max:12'],
            'action' => ['required', 'in:close,reopen,lock'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);
        $cid = Access::companyId();
        $u = $request->user();
        $period = FiscalPeriod::firstOrNew(['company_id' => $cid, 'year' => $data['year'], 'month' => $data['month']]);
        $status = $period->status ?? 'open';

        if ($data['action'] === 'close') {
            abort_unless(Access::canClosePeriod(), 403);
            $chk = Ledger::closeChecklist($cid, $data['year'], $data['month']);
            if ($chk['drafts'] || $chk['pending']) {
                throw ValidationException::withMessages(['month' => "Belum bisa ditutup: masih ada {$chk['drafts']} draf jurnal dan {$chk['pending']} transaksi kas belum disetujui di bulan ini."]);
            }
            if ($status !== 'open') {
                throw ValidationException::withMessages(['month' => 'Periode ini sudah ditutup.']);
            }
            $period->fill(['status' => 'closed', 'note' => $data['note'] ?? null, 'closed_by' => $u->id, 'closed_at' => now()])->save();
            $msg = 'Buku bulan ini ditutup. Transaksi & jurnal pada bulan tsb terkunci.';
        } elseif ($data['action'] === 'lock') {
            abort_unless(Access::canReopenPeriod(), 403);
            if ($status !== 'closed') {
                throw ValidationException::withMessages(['month' => 'Tutup buku dulu sebelum dikunci final.']);
            }
            $period->fill(['status' => 'locked', 'closed_by' => $u->id, 'closed_at' => now()])->save();
            $msg = 'Periode dikunci final.';
        } else {
            abort_unless(Access::canReopenPeriod(), 403);
            if ($status === 'locked' && ! $u->isSuperAdmin()) {
                throw ValidationException::withMessages(['month' => 'Periode terkunci final hanya bisa dibuka Super Admin.']);
            }
            $period->fill(['status' => 'open', 'note' => trim(($period->note ? $period->note."\n" : '').'Dibuka kembali '.now()->format('d/m/Y H:i').' oleh '.$u->name.(! empty($data['note']) ? ': '.$data['note'] : '')), 'closed_by' => null, 'closed_at' => null])->save();
            $msg = 'Periode dibuka kembali untuk koreksi.';
        }

        return back()->with('success', $msg);
    }
}
