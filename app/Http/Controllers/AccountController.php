<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Support\Access;
use App\Support\Options;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Bagan akun (kategori) — seragam untuk seluruh grup agar rekap MSA dapat dibandingkan. */
class AccountController extends Controller
{
    public function index(Request $request)
    {
        $q = Account::withCount('transactions')->orderBy('type', 'desc')->orderBy('code');
        if ($t = $request->input('type')) {
            $q->where('type', $t);
        }
        if ($s = trim((string) $request->input('q'))) {
            $q->where(fn ($w) => $w->where('code', 'like', "%$s%")->orWhere('name', 'like', "%$s%")->orWhere('group', 'like', "%$s%"));
        }

        return view('accounts.index', [
            'accounts' => $q->get()->groupBy('type'),
            'groups' => Account::whereNotNull('group')->distinct()->orderBy('group')->pluck('group'),
            'canManage' => Access::canManageAccounts(),
        ]);
    }

    public function store(Request $request)
    {
        abort_unless(Access::canManageAccounts(), 403);
        Account::create($this->validated($request));

        return back()->with('success', 'Akun ditambahkan.');
    }

    public function update(Request $request, Account $account)
    {
        abort_unless(Access::canManageAccounts(), 403);
        $data = $this->validated($request, $account);
        if ($data['type'] !== $account->type && $account->transactions()->exists()) {
            return back()->withErrors(['type' => 'Jenis akun tidak dapat diubah karena sudah dipakai transaksi.']);
        }
        $account->update($data);

        return back()->with('success', 'Akun diperbarui.');
    }

    public function destroy(Account $account)
    {
        abort_unless(Access::canManageAccounts(), 403);
        if ($account->transactions()->exists()) {
            $account->update(['is_active' => false]);

            return back()->with('success', 'Akun sudah dipakai transaksi, jadi dinonaktifkan (tidak dihapus).');
        }
        $account->delete();

        return back()->with('success', 'Akun dihapus.');
    }

    protected function validated(Request $request, ?Account $account = null): array
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:20', Rule::unique('accounts')->ignore($account)],
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::in(array_keys(Options::ACCOUNT_TYPE))],
            'group' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);
        $data['is_active'] = $request->boolean('is_active', true);

        return $data;
    }
}
