<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\CashAccount;
use App\Models\Company;
use App\Support\Access;
use App\Support\Ledger;
use App\Support\Settings;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Saldo awal per PT: satu jurnal "SA" berisi saldo pembukaan semua akun neraca.
 * Kas & bank diambil otomatis dari saldo awal rekening; selisih ke akun Ekuitas Saldo Awal.
 */
class OpeningController extends Controller
{
    public function edit()
    {
        abort_if(Access::activeIsHolding(), 404);
        abort_unless(Access::canViewLedger() || Access::canCreateJournal(), 403);
        $company = Access::company();
        $journal = Ledger::openingJournal($company->id)?->load('lines.account');
        $cash = CashAccount::where('company_id', $company->id)->orderBy('code')->get();
        $equity = Settings::account('ledger.equity_opening_account');
        $cashGl = $cash->map(fn ($c) => Ledger::cashGlAccount($c)?->id)->filter()->unique()->values()->all();

        // Nilai yang sudah diisi (selain kas & penyeimbang), untuk ditampilkan di form
        $entered = [];
        foreach ($journal?->lines ?? [] as $l) {
            if (in_array($l->account_id, $cashGl, true) || $l->account_id === $equity?->id) {
                continue;
            }
            $entered[$l->account_id] = ['debit' => (float) $l->debit, 'credit' => (float) $l->credit, 'partner_company_id' => $l->partner_company_id];
        }
        $accounts = Account::where('is_active', true)->whereIn('type', ['asset', 'liability', 'equity'])->orderBy('code')->get();

        return view('opening.edit', [
            'company' => $company, 'journal' => $journal, 'cash' => $cash, 'accounts' => $accounts, 'entered' => $entered,
            'equity' => $equity, 'cashGl' => $cashGl,
            'date' => $journal?->date ?? ($cash->min('opening_date') ? $cash->min('opening_date')->copy()->subDay() : today()->startOfYear()->subDay()),
            'canEdit' => Access::canCreateJournal() && (! $journal || $journal->status === 'draft'),
            'partners' => Company::subsidiaries()->where('id', '!=', $company->id),
        ]);
    }

    public function update(Request $request)
    {
        abort_unless(Access::canCreateJournal(), 403);
        $company = Access::company();
        $data = $request->validate([
            'date' => ['required', 'date'],
            'entries' => ['nullable', 'array'],
            'entries.*.debit' => ['nullable', 'string', 'max:30'],
            'entries.*.credit' => ['nullable', 'string', 'max:30'],
            'entries.*.partner_company_id' => ['nullable', 'string', 'exists:companies,id'],
        ]);
        $journal = Ledger::openingJournal($company->id);
        if ($journal && $journal->status !== 'draft') {
            throw ValidationException::withMessages(['date' => 'Saldo awal sudah diposting. Batalkan dulu jurnal saldo awal untuk mengubahnya.']);
        }
        $entries = [];
        foreach ($data['entries'] ?? [] as $accountId => $e) {
            $entries[] = ['account_id' => $accountId] + $e;
        }
        $lines = Ledger::openingLines($company, $entries);
        if (count($lines) < 2) {
            throw ValidationException::withMessages(['entries' => 'Isi minimal satu saldo awal (atau saldo awal rekening kas & bank).']);
        }
        $journal = Ledger::saveDraft($company, ['date' => $data['date'], 'memo' => 'Saldo awal '.$company->shortName(), 'source' => 'opening', 'lines' => $lines], $journal);
        if ($request->input('action') === 'post' && Access::canPostJournal()) {
            Ledger::post($journal);

            return redirect()->route('opening.edit')->with('success', 'Saldo awal diposting ke buku besar.');
        }

        return redirect()->route('opening.edit')->with('success', 'Draf saldo awal disimpan.');
    }
}
