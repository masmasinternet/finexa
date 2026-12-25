<?php

namespace App\Http\Controllers;

use App\Models\Company;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CompanyController extends Controller
{
    public function switch(Request $request)
    {
        abort_unless(\App\Support\Access::canSwitchCompany($request->user()), 403);
        $id = $request->validate(['company_id' => ['required', 'exists:companies,id']])['company_id'];
        session(['company_id' => (string) $id]);
        \App\Support\Access::flush();

        return redirect()->route('dashboard')->with('success', 'Perusahaan aktif diganti.');
    }

    public function index(Request $request)
    {
        abort_unless($request->user()->isSuperAdmin(), 403);
        $companies = Company::withCount(['users', 'divisions', 'cashAccounts'])->orderByDesc('is_holding')->orderBy('code')->get();

        return view('companies.index', compact('companies'));
    }

    public function store(Request $request)
    {
        abort_unless($request->user()->isSuperAdmin(), 403);
        $company = Company::create($this->validated($request));
        $this->uploads($request, $company);

        return back()->with('success', 'Perusahaan ditambahkan.');
    }

    public function update(Request $request, Company $company)
    {
        abort_unless($request->user()->isSuperAdmin(), 403);
        $company->update($this->validated($request, $company));
        $this->uploads($request, $company);

        return back()->with('success', 'Perusahaan diperbarui.');
    }

    /** Logo & kop surat (gambar penuh satu halaman, mis. PNG/JPG ukuran F4/A4). */
    protected function uploads(Request $request, Company $company): void
    {
        $request->validate([
            'logo' => ['nullable', 'image', 'max:2048'],
            'letterhead' => ['nullable', 'image', 'max:8192'],
            'letterhead_top' => ['nullable', 'integer', 'min:0', 'max:150'],
            'letterhead_bottom' => ['nullable', 'integer', 'min:0', 'max:150'],
        ]);
        foreach (['logo' => 'logo_path', 'letterhead' => 'letterhead_path'] as $field => $col) {
            if ($request->hasFile($field)) {
                if ($company->$col) {
                    \Illuminate\Support\Facades\Storage::disk('public')->delete($company->$col);
                }
                $company->$col = $request->file($field)->store('companies/'.$company->id, 'public');
            }
            if ($request->boolean('remove_'.$field) && $company->$col) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($company->$col);
                $company->$col = null;
            }
        }
        foreach (['letterhead_top', 'letterhead_bottom'] as $f) {
            if ($request->filled($f)) {
                $company->$f = (int) $request->input($f);
            }
        }
        $company->save();
    }

    protected function validated(Request $request, ?Company $company = null): array
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:20', 'alpha_dash', Rule::unique('companies')->ignore($company)],
            'name' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email'],
            'email_domains' => ['nullable', 'string', 'max:255', 'regex:/^\s*@?[a-z0-9.-]+\.[a-z]{2,}(\s*,\s*@?[a-z0-9.-]+\.[a-z]{2,})*\s*$/i'],
            'theme' => ['nullable', Rule::in(array_keys(\App\Support\Themes::LIST))],
            'short_name' => ['nullable', 'string', 'max:40'],
            'npwp' => ['nullable', 'string', 'max:40'],
            'doc_prefix' => ['nullable', 'string', 'max:10', 'alpha_dash'],
            'ownership_pct' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);
        $data['is_pkp'] = $request->boolean('is_pkp');
        $data['ownership_pct'] = $data['ownership_pct'] ?? ($company?->ownership_pct ?? 100);
        $data['doc_prefix'] = isset($data['doc_prefix']) ? strtoupper($data['doc_prefix']) : null;
        $data['is_holding'] = $request->boolean('is_holding');
        $data['theme'] = $data['theme'] ?? ($company?->theme ?? 'rasibintang');
        $data['code'] = strtoupper($data['code']);
        $data['is_active'] = $request->boolean('is_active', true);
        $data['allow_registration'] = false;
        $data['email_domains'] = isset($data['email_domains']) ? strtolower(implode(', ', array_filter(array_map(fn ($d) => ltrim(trim($d), '@'), explode(',', $data['email_domains']))))) : null;

        return $data;
    }
}
