<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Company;
use App\Models\Journal;
use App\Models\JournalHistory;
use App\Support\Access;
use App\Support\Ledger;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** Jurnal Umum: daftar, buat/ubah draf, posting, batal (void), riwayat perubahan. */
class JournalController extends Controller
{
    public function index(Request $request)
    {
        Access::applyEntityParam();
        abort_unless(Access::canViewLedger() || Access::canCreateJournal(), 403);
        $ids = Access::ledgerCompanyIds();
        [$from, $to] = $this->range($request);
        $q = Journal::with(['company', 'creator'])->whereIn('company_id', $ids)
            ->whereDate('date', '>=', $from)->whereDate('date', '<=', $to)
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->source, fn ($q, $s) => $q->where('source', $s))
            ->when($request->company && Access::activeIsHolding(), fn ($q) => $q->where('company_id', $request->company))
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('number', 'like', "%$s%")->orWhere('memo', 'like', "%$s%")));
        $counts = Journal::whereIn('company_id', $ids)->whereDate('date', '>=', $from)->whereDate('date', '<=', $to)
            ->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');

        return view('journals.index', [
            'journals' => $q->orderByDesc('date')->orderByDesc('number')->paginate(30)->withQueryString(),
            'from' => $from, 'to' => $to, 'counts' => $counts,
            'companies' => Access::activeIsHolding() ? Company::subsidiaries() : collect(),
        ]);
    }

    public function create()
    {
        abort_unless(Access::canCreateJournal(), 403);

        return view('journals.form', $this->formData(new Journal(['date' => today(), 'source' => 'manual'])));
    }

    public function store(Request $request)
    {
        abort_unless(Access::canCreateJournal(), 403);
        $data = $this->validated($request);
        if ($request->input('action') === 'post') {
            Ledger::cleanLines(Access::company(), $data['lines'], true); // tolak sebelum tersimpan bila belum seimbang
        }
        $journal = Ledger::saveDraft(Access::company(), $data);
        if ($request->input('action') === 'post' && Access::canPostJournal()) {
            Ledger::post($journal);

            return redirect()->route('journals.show', $journal)->with('success', "Jurnal {$journal->number} diposting ke buku besar.");
        }

        return redirect()->route('journals.show', $journal)->with('success', "Draf jurnal {$journal->number} disimpan.");
    }

    public function show(Journal $journal)
    {
        $this->authorizeView($journal);
        $journal->load(['lines.account', 'lines.division', 'lines.partner', 'histories.user', 'creator', 'poster', 'voider', 'company']);

        return view('journals.show', ['journal' => $journal]);
    }

    public function edit(Journal $journal)
    {
        $this->authorizeWrite($journal);
        abort_unless($journal->isEditable(), 403, 'Jurnal ini tidak bisa diubah.');
        if ($journal->source === 'opening') {
            return redirect()->route('opening.edit');
        }

        return view('journals.form', $this->formData($journal->load('lines')));
    }

    public function update(Request $request, Journal $journal)
    {
        $this->authorizeWrite($journal);
        $data = $this->validated($request);
        if ($request->input('action') === 'post') {
            Ledger::cleanLines($journal->company, $data['lines'], true);
        }
        $journal = Ledger::saveDraft($journal->company, $data, $journal);
        if ($request->input('action') === 'post' && Access::canPostJournal()) {
            Ledger::post($journal);

            return redirect()->route('journals.show', $journal)->with('success', "Jurnal {$journal->number} diposting ke buku besar.");
        }

        return redirect()->route('journals.show', $journal)->with('success', 'Draf jurnal diperbarui.');
    }

    public function post(Journal $journal)
    {
        $this->authorizeWrite($journal);
        abort_unless(Access::canPostJournal(), 403);
        Ledger::post($journal);

        return back()->with('success', "Jurnal {$journal->number} diposting ke buku besar.");
    }

    public function void(Request $request, Journal $journal)
    {
        $this->authorizeWrite($journal);
        abort_unless(Access::canVoidJournal(), 403);
        $reason = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:500']])['reason'];
        Ledger::void($journal, $reason);

        return back()->with('success', "Jurnal {$journal->number} dibatalkan. Angkanya tidak lagi dihitung di buku besar.");
    }

    public function destroy(Journal $journal)
    {
        $this->authorizeWrite($journal);
        abort_unless($journal->status === 'draft' && $journal->source === 'manual', 403);
        abort_unless($journal->created_by === auth()->id() || Access::canPostJournal(), 403);
        $journal->delete();

        return redirect()->route('journals.index')->with('success', 'Draf jurnal dihapus.');
    }

    /** Riwayat jurnal: semua perubahan (dibuat, diubah, diposting, dibatalkan). */
    public function history(Request $request)
    {
        Access::applyEntityParam();
        abort_unless(Access::canViewLedger(), 403);
        [$from, $to] = $this->range($request);
        $items = JournalHistory::with(['journal', 'user'])->whereIn('company_id', Access::ledgerCompanyIds())
            ->whereDate('created_at', '>=', $from)->whereDate('created_at', '<=', $to)
            ->when($request->action, fn ($q, $a) => $q->where('action', $a))
            ->latest()->paginate(40)->withQueryString();

        return view('journals.history', compact('items', 'from', 'to'));
    }

    // ------------------------------------------------------------------

    protected function formData(Journal $journal): array
    {
        $lines = $journal->exists ? $journal->lines->map->only(['account_id', 'debit', 'credit', 'description', 'division_id', 'partner_company_id'])->all() : [];
        $lines = old('lines', $lines ?: array_fill(0, 2, []));

        return [
            'journal' => $journal,
            'lines' => array_values($lines),
            'accounts' => Account::where('is_active', true)->orderBy('code')->get(),
            'divisions' => Access::divisions(),
            'partners' => Company::subsidiaries()->where('id', '!=', Access::companyId()),
        ];
    }

    protected function validated(Request $request): array
    {
        return $request->validate([
            'date' => ['required', 'date'],
            'memo' => ['nullable', 'string', 'max:255'],
            'lines' => ['required', 'array', 'min:2', 'max:200'],
            'lines.*.account_id' => ['nullable', 'string', 'exists:accounts,id'],
            'lines.*.debit' => ['nullable', 'string', 'max:30'],
            'lines.*.credit' => ['nullable', 'string', 'max:30'],
            'lines.*.description' => ['nullable', 'string', 'max:255'],
            'lines.*.division_id' => ['nullable', 'string', 'exists:divisions,id'],
            'lines.*.partner_company_id' => ['nullable', 'string', 'exists:companies,id'],
        ]);
    }

    protected function range(Request $request): array
    {
        $from = $request->date('from') ?? now()->startOfMonth();
        $to = $request->date('to') ?? now()->endOfMonth();

        return [Carbon::parse($from)->toDateString(), Carbon::parse($to)->toDateString()];
    }

    protected function authorizeView(Journal $journal): void
    {
        abort_unless(in_array($journal->company_id, Access::ledgerCompanyIds(), true) && (Access::canViewLedger() || Access::canCreateJournal()), 404);
    }

    protected function authorizeWrite(Journal $journal): void
    {
        abort_unless((string) $journal->company_id === (string) Access::companyId() && Access::canCreateJournal(), 403);
    }
}
