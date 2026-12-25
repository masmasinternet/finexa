<?php

namespace App\Http\Controllers;

use App\Models\CashAccount;
use App\Support\Access;
use App\Support\Options;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Rekening kas, bank & e-wallet milik perusahaan aktif. */
class CashAccountController extends Controller
{
    public function index()
    {
        if (Access::activeIsHolding()) {
            return redirect()->route('consolidation.balances');
        }
        $accounts = CashAccount::where('company_id', Access::companyId())->orderBy('code')->get()
            ->each(fn ($a) => $a->setAttribute('bal', $a->balance()));

        return view('cash-accounts.index', [
            'accounts' => $accounts, 'canManage' => Access::canManageCash(),
            'glAccounts' => \App\Models\Account::postable()->where('is_cash', true)->orderBy('code')->get(),
        ]);
    }

    public function store(Request $request)
    {
        abort_unless(Access::canManageCash(), 403);
        CashAccount::create($this->validated($request) + ['company_id' => Access::companyId()]);

        return back()->with('success', 'Rekening ditambahkan.');
    }

    public function update(Request $request, CashAccount $cashAccount)
    {
        abort_unless(Access::canManageCash() && $cashAccount->company_id == Access::companyId(), 403);
        $cashAccount->update($this->validated($request, $cashAccount));

        return back()->with('success', 'Rekening diperbarui.');
    }

    protected function validated(Request $request, ?CashAccount $acc = null): array
    {
        $data = $request->validate([
            'code' => ['required', 'alpha_dash', 'max:20', Rule::unique('cash_accounts')->where('company_id', Access::companyId())->ignore($acc)],
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::in(array_keys(Options::CASH_TYPE))],
            'bank_name' => ['nullable', 'string', 'max:255'],
            'account_number' => ['nullable', 'string', 'max:50'],
            'account_holder' => ['nullable', 'string', 'max:255'],
            'opening_balance' => ['required'],
            'opening_date' => ['required', 'date'],
            'account_id' => ['nullable', Rule::exists('accounts', 'id')->where('is_cash', true)->where('is_header', false)],
        ]);
        $raw = trim((string) $data['opening_balance']);
        $data['opening_balance'] = preg_match('/^-?\d+\.\d{1,2}$/', $raw) ? (float) $raw : (float) str_replace(',', '.', str_replace(['.', ' ', 'Rp'], '', $raw));
        $data['code'] = strtoupper($data['code']);
        $data['is_active'] = $request->boolean('is_active', true);

        return $data;
    }
}
