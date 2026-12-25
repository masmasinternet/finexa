<?php

namespace App\Http\Controllers;

use App\Models\DailyClosing;
use App\Models\Transaction;
use App\Support\Access;
use App\Support\Finance;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** Tutup buku harian: mengunci transaksi satu tanggal & menyimpan angka untuk rekap MSA. */
class ClosingController extends Controller
{
    public function index(Request $request)
    {
        if (Access::activeIsHolding()) {
            return redirect()->route('consolidation.daily');
        }
        $company = Access::company();
        $month = $this->month($request);
        $start = $month->copy()->startOfMonth();
        $end = $month->copy()->endOfMonth()->min(now()->endOfDay());
        $closings = DailyClosing::with('closer')->where('company_id', $company->id)
            ->whereDate('date', '>=', $start->toDateString())->whereDate('date', '<=', $month->copy()->endOfMonth()->toDateString())
            ->get()->keyBy(fn ($c) => $c->date->toDateString());
        $series = $end->gte($start) ? Finance::dailySeries([$company->id], $start, $end) : [];
        $pending = Transaction::where('company_id', $company->id)->whereIn('status', ['submitted', 'draft'])
            ->whereDate('date', '>=', $start->toDateString())->whereDate('date', '<=', $month->copy()->endOfMonth()->toDateString())
            ->selectRaw('date, count(*) as n')->groupBy('date')->pluck('n', 'date')
            ->mapWithKeys(fn ($n, $d) => [Carbon::parse($d)->toDateString() => $n]);

        $days = [];
        $running = Finance::balance($company->id, $start->copy()->subDay());
        foreach ($series as $d => $v) {
            $open = $running;
            $running += $v['in'] - $v['out'];
            $days[$d] = ['opening' => $open, 'in' => $v['in'], 'out' => $v['out'], 'closing' => $running, 'pending' => $pending[$d] ?? 0, 'closed' => $closings[$d] ?? null];
        }
        $days = array_reverse($days, true);
        $selected = $request->input('date') ? Carbon::parse($request->input('date')) : now();

        return view('closings.index', [
            'company' => $company,
            'month' => $month,
            'days' => $days,
            'selected' => $selected,
            'summary' => Finance::daySummary($company, $selected),
            'lastClosed' => Finance::lastClosed($company->id),
        ]);
    }

    public function store(Request $request)
    {
        abort_unless(Access::canClose(), 403);
        $company = Access::company();
        $data = $request->validate([
            'date' => ['required', 'date', 'before_or_equal:today'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);
        $date = Carbon::parse($data['date'])->toDateString();
        if (Finance::isClosed($company->id, $date)) {
            return back()->withErrors(['date' => 'Tanggal ini sudah ditutup.']);
        }
        $pending = Transaction::where('company_id', $company->id)->whereDate('date', $date)->whereIn('status', ['submitted', 'draft'])->count();
        if ($pending) {
            return back()->withErrors(['date' => "Masih ada $pending transaksi draf / menunggu persetujuan pada tanggal tsb. Selesaikan dahulu sebelum tutup buku."]);
        }
        $s = Finance::daySummary($company, $date);
        DailyClosing::create([
            'company_id' => $company->id, 'date' => $date,
            'opening' => $s['opening'], 'income' => $s['income'], 'expense' => $s['expense'], 'closing' => $s['closing'],
            'tx_count' => $s['count'], 'note' => $data['note'] ?? null, 'closed_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Buku tanggal '.Carbon::parse($date)->translatedFormat('d F Y').' ditutup & terkirim ke rekap MSA.');
    }

    public function destroy(DailyClosing $closing)
    {
        abort_unless(Access::canReopen() && $closing->company_id == Access::companyId(), 403);
        $closing->delete();

        return back()->with('success', 'Tanggal '.$closing->date->translatedFormat('d F Y').' dibuka kembali untuk koreksi.');
    }

    protected function month(Request $request): Carbon
    {
        $m = (string) $request->input('month');

        return preg_match('/^\d{4}-\d{2}$/', $m) ? Carbon::createFromFormat('Y-m-d', $m.'-01')->startOfDay() : now()->startOfMonth();
    }
}
