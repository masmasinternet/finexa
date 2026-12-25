<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Company;
use App\Support\Access;
use App\Support\Settings;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Pengaturan 3 tingkat.
 * - MSA (holding/Super Admin): mengubah nilai grup (dikunci & default) dan mengunci default agar PT tidak bisa mengganti.
 * - PT: mengganti nilai default yang tidak dikunci + mengisi pengaturan per perusahaan; bisa "kembalikan ke default grup".
 */
class SettingController extends Controller
{
    public function index()
    {
        $company = Access::company();
        $holding = (bool) $company?->is_holding;

        return view('settings.index', [
            'company' => $company, 'holding' => $holding,
            'defs' => Settings::DEFINITIONS,
            'accounts' => Account::postable()->orderBy('code')->get(),
            'canGroup' => Access::canEditGroupSettings(),
            'canCompany' => Access::canEditCompanySettings(),
            'subsidiaries' => Company::subsidiaries(),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'scope' => ['required', 'in:group,company'],
            'values' => ['nullable', 'array'],
            'values.*' => ['nullable', 'string', 'max:500'],
            'locks' => ['nullable', 'array'],
            'reset' => ['nullable', 'string'],
        ]);
        $values = $data['values'] ?? [];

        if ($data['scope'] === 'group') {
            abort_unless(Access::canEditGroupSettings(), 403);
            foreach (Settings::DEFINITIONS as $key => $def) {
                if ($def[0] === 'company' || ! array_key_exists($key, $values)) {
                    continue;
                }
                Settings::set($key, $this->clean($key, $values[$key]));
                if ($def[0] === 'default') {
                    Settings::set('lock.'.$key, ! empty($data['locks'][$key]) ? '1' : '0');
                }
            }

            return back()->with('success', 'Pengaturan grup disimpan dan berlaku untuk seluruh PT.');
        }

        abort_unless(Access::canEditCompanySettings(), 403);
        $cid = Access::companyId();
        if (! empty($data['reset'])) {
            abort_unless(Settings::tier($data['reset']) === 'default', 422);
            Settings::set($data['reset'], null, $cid);

            return back()->with('success', 'Dikembalikan ke default grup.');
        }
        foreach (Settings::DEFINITIONS as $key => $def) {
            if (! array_key_exists($key, $values) || $def[0] === 'group' || ($def[0] === 'default' && Settings::isLocked($key))) {
                continue;
            }
            $v = $this->clean($key, $values[$key]);
            if ($def[0] === 'default' && $v === Settings::groupValue($key)) {
                Settings::set($key, null, $cid); // sama dengan default → tidak perlu override

                continue;
            }
            Settings::set($key, $v, $cid);
        }

        return back()->with('success', 'Pengaturan perusahaan disimpan.');
    }

    protected function clean(string $key, ?string $value): ?string
    {
        $type = Settings::DEFINITIONS[$key][4];
        $value = $value === null ? null : trim($value);
        if (str_starts_with($type, 'account')) {
            $acc = Account::where('code', $value)->first();
            if (! $acc || $acc->is_header) {
                throw ValidationException::withMessages(["values.$key" => Settings::DEFINITIONS[$key][2].': pilih akun rincian yang valid.']);
            }
            if ($type === 'account:cash' && ! $acc->is_cash) {
                throw ValidationException::withMessages(["values.$key" => Settings::DEFINITIONS[$key][2].': harus akun kas & bank.']);
            }
            if ($type === 'account:equity' && $acc->type !== 'equity') {
                throw ValidationException::withMessages(["values.$key" => Settings::DEFINITIONS[$key][2].': harus akun ekuitas.']);
            }
        }

        return match ($type) {
            'bool' => $value === '1' ? '1' : '0',
            'number' => (string) max(0, (int) $value),
            'month' => (string) max(1, min(12, (int) $value)),
            default => $value,
        };
    }
}
