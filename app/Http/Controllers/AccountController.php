<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Support\Access;
use App\Support\Coa;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Bagan akun bertingkat — satu untuk seluruh grup, dikelola MSA. */
class AccountController extends Controller
{
    public function index(Request $request)
    {
        $q = Account::withCount(['transactions', 'lines'])->orderBy('code');
        if ($t = $request->input('type')) {
            $q->where('type', $t);
        }
        if ($s = trim((string) $request->input('q'))) {
            $q->where(fn ($w) => $w->where('code', 'like', "%$s%")->orWhere('name', 'like', "%$s%"));
        }
        $all = $q->get();
        $depth = [];
        $parents = Account::pluck('parent_id', 'id');
        foreach ($all as $a) {
            $d = 0;
            $p = $a->parent_id;
            while ($p && $d < 6) {
                $d++;
                $p = $parents[$p] ?? null;
            }
            $depth[$a->id] = $d;
        }

        return view('accounts.index', [
            'accounts' => $all->groupBy('type'),
            'depth' => $depth,
            'headers' => Account::where('is_header', true)->orderBy('code')->get(),
            'canManage' => Access::canManageAccounts(),
        ]);
    }

    public function store(Request $request)
    {
        abort_unless(Access::canManageAccounts(), 403);
        Account::create($this->validated($request));
        Coa::relink();

        return back()->with('success', 'Akun ditambahkan.');
    }

    public function update(Request $request, Account $account)
    {
        abort_unless(Access::canManageAccounts(), 403);
        $data = $this->validated($request, $account);
        $used = $account->transactions()->exists() || $account->lines()->exists();
        if ($used && ($data['type'] !== $account->type || $data['is_header'] !== $account->is_header)) {
            return back()->withErrors(['type' => 'Jenis / status induk akun tidak dapat diubah karena sudah dipakai transaksi atau jurnal.']);
        }
        $account->update($data);
        Coa::relink();

        return back()->with('success', 'Akun diperbarui.');
    }

    public function destroy(Account $account)
    {
        abort_unless(Access::canManageAccounts(), 403);
        if ($account->transactions()->exists() || $account->lines()->exists() || $account->children()->exists()) {
            $account->update(['is_active' => false]);

            return back()->with('success', 'Akun sudah dipakai (atau punya sub-akun), jadi dinonaktifkan, tidak dihapus.');
        }
        $account->delete();

        return back()->with('success', 'Akun dihapus.');
    }

    protected function validated(Request $request, ?Account $account = null): array
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:20', 'regex:/^[1-9]-\d{4}$/', Rule::unique('accounts')->ignore($account)],
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::in(array_keys(Coa::TYPES))],
            'description' => ['nullable', 'string', 'max:1000'],
        ], ['code.regex' => 'Format kode: X-XXXX, mis. 5-2035.']);
        $data['is_active'] = $request->boolean('is_active', true);
        $data['is_header'] = $request->boolean('is_header');
        $data['is_cash'] = ! $data['is_header'] && $data['type'] === 'asset' && $request->boolean('is_cash');
        $data['is_intercompany'] = ! $data['is_header'] && $request->boolean('is_intercompany');
        $data['normal'] = Coa::normalFor($data['type'], $request->boolean('contra'));

        return $data;
    }
}
