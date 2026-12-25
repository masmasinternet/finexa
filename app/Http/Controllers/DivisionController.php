<?php

namespace App\Http\Controllers;

use App\Models\Division;
use App\Support\Access;
use App\Support\Level;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DivisionController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()->atLeast(Level::LEAD) || ! Access::canWrite(), 403);
        $all = Division::withCount('users')->with(['users' => fn ($q) => $q->whereIn('level', ['manager', 'lead'])->where('is_active', true)])
            ->where('company_id', Access::companyId())->orderBy('name')->get();
        $roots = $all->whereNull('parent_id');
        $tree = $all->groupBy('parent_id');

        $view = \App\Support\ViewMode::resolve($request, 'divisions', ['chart', 'list']);
        $company = Access::company();
        $directors = \App\Models\User::where('company_id', Access::companyId())->where('level', 'director')->where('is_active', true)->orderBy('name')->get();
        $members = \App\Models\User::where('company_id', Access::companyId())->where('is_active', true)->whereNotNull('division_id')
            ->orderByRaw("case level when 'manager' then 1 when 'lead' then 2 when 'senior' then 3 when 'staff' then 4 else 5 end")->orderBy('name')
            ->get(['id', 'name', 'level', 'position', 'division_id'])->groupBy('division_id');

        return view('divisions.index', [
            'roots' => $roots, 'tree' => $tree, 'all' => $all, 'view' => $view, 'company' => $company,
            'directors' => $directors, 'members' => $members,
            'canManage' => $request->user()->atLeast(Level::DIRECTOR) && Access::canWrite(),
        ]);
    }

    public function store(Request $request)
    {
        abort_unless($request->user()->atLeast(Level::DIRECTOR), 403);
        Division::create($this->validated($request) + ['company_id' => Access::companyId()]);

        return back()->with('success', 'Divisi ditambahkan.');
    }

    public function update(Request $request, Division $division)
    {
        abort_unless($request->user()->atLeast(Level::DIRECTOR) && $division->company_id == Access::companyId(), 403);
        $data = $this->validated($request, $division);
        if ($data['parent_id'] && in_array($data['parent_id'], $division->descendantIds())) {
            return back()->withErrors(['parent_id' => 'Induk tidak boleh divisi itu sendiri atau turunannya.']);
        }
        $division->update($data);

        return back()->with('success', 'Divisi diperbarui.');
    }

    public function destroy(Request $request, Division $division)
    {
        abort_unless($request->user()->atLeast(Level::DIRECTOR) && $division->company_id == Access::companyId(), 403);
        if ($division->users()->exists() || $division->children()->exists()) {
            return back()->withErrors(['division' => 'Divisi masih memiliki anggota atau sub-divisi.']);
        }
        $division->delete();

        return back()->with('success', 'Divisi dihapus.');
    }

    protected function validated(Request $request, ?Division $division = null): array
    {
        $cid = Access::companyId();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'alpha_dash', 'max:30', Rule::unique('divisions')->where('company_id', $cid)->ignore($division)],
            'type' => ['required', Rule::in(['department', 'division'])],
            'parent_id' => ['nullable', Rule::exists('divisions', 'id')->where('company_id', $cid)],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);
        $data['code'] = strtoupper($data['code']);
        $data['is_active'] = $request->boolean('is_active', true);

        return $data;
    }
}
