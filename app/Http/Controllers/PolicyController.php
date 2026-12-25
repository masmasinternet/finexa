<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Support\Access;
use App\Support\Level;
use App\Support\Policy;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Kebijakan akses: dilihat Lead ke atas, diatur Super Admin per perusahaan. */
class PolicyController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()->atLeast(Level::LEAD), 403);
        $cid = Access::companyId();

        return view('policies.index', [
            'groups' => Policy::grouped($cid),
            'levels' => Policy::choices(),
            'company' => Company::find($cid),
            'canEdit' => $request->user()->isSuperAdmin(),
        ]);
    }

    public function update(Request $request)
    {
        abort_unless($request->user()->isSuperAdmin(), 403);
        $cid = Access::companyId();
        if ($request->boolean('reset')) {
            \Illuminate\Support\Facades\DB::table('policies')->where('company_id', $cid)->delete();
            Policy::flush();

            return back()->with('success', 'Kebijakan akses dikembalikan ke pengaturan bawaan.');
        }
        $data = $request->validate([
            'policies' => ['required', 'array'],
            'policies.*' => ['required', Rule::in(array_keys(Policy::choices()))],
        ]);
        $n = 0;
        foreach (array_intersect_key($data['policies'], Policy::DEFINITIONS) as $key => $level) {
            if ($level !== Policy::min($key, $cid)) {
                Policy::set($cid, $key, $level);
                \Illuminate\Support\Facades\DB::table('policies')->where('company_id', $cid)->where('key', $key)->update(['updated_by' => $request->user()->id]);
                $n++;
            }
        }

        return back()->with('success', $n ? $n.' kebijakan diperbarui untuk '.Company::find($cid)?->name.'.' : 'Tidak ada perubahan.');
    }
}
