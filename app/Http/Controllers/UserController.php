<?php

namespace App\Http\Controllers;

use App\Models\Division;
use App\Models\User;
use App\Support\Access;
use App\Support\Level;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $me = $request->user();
        abort_unless($me->atLeast(Level::LEAD) || ! Access::canWrite($me), 403);
        $q = User::with(['division.parent', 'supervisor'])->where('company_id', Access::companyId());
        if (! $me->atLeast(Level::DIRECTOR) && Access::canWrite($me)) {
            $q->whereIn('division_id', Access::divisionIds());
        }
        if ($d = $request->input('division_id')) {
            $q->whereIn('division_id', Division::find($d)?->descendantIds() ?? []);
        }
        if ($l = $request->input('level')) {
            $q->where('level', $l);
        }
        match ($request->input('status')) {
            'pending' => $q->pendingActivation(),
            'active' => $q->where('is_active', true),
            'inactive' => $q->where('is_active', false),
            'unactivated' => $q->whereNull('activated_at'),
            default => null,
        };
        if ($t = trim((string) $request->input('q'))) {
            $q->where(fn ($w) => $w->where('name', 'like', "%$t%")->orWhere('email', 'like', "%$t%")->orWhere('position', 'like', "%$t%"));
        }
        $users = $q->orderByRaw($this->rankOrder())->orderBy('name')->paginate(30)->withQueryString();

        $pending = User::pendingActivation()->where('company_id', Access::companyId())->get()->filter(fn ($u) => Access::canManageUser($u))->count();

        return view('users.index', ['users' => $users, 'divisions' => Access::divisions(), 'pending' => $pending]);
    }

    public function create()
    {
        abort_unless(Access::canManageUsers(), 403);

        return view('users.form', $this->formData(new User(['level' => 'staff', 'is_active' => true])));
    }

    public function store(Request $request)
    {
        abort_unless(Access::canManageUsers(), 403);
        $data = $this->validated($request);
        $data['company_id'] = Access::companyId();
        User::create($data);

        return redirect()->route('users.index')->with('success', 'User ditambahkan.');
    }

    public function edit(User $user)
    {
        abort_unless(Access::canManageUser($user), 403);

        return view('users.form', $this->formData($user));
    }

    public function update(Request $request, User $user)
    {
        abort_unless(Access::canManageUser($user), 403);
        $data = $this->validated($request, $user);
        if ($user->id === $request->user()->id) {
            unset($data['level'], $data['is_active']);
        }
        if (strcasecmp((string) $user->email, (string) $data['email']) !== 0) {
            $user->email_verified_at = null; // email berubah: perlu verifikasi ulang (lewat reset password)
        }
        $user->update($data);

        return redirect()->route('users.index')->with('success', 'User diperbarui.');
    }

    /** Aktifkan akun (mis. hasil pendaftaran mandiri yang menunggu aktivasi). */
    public function activate(Request $request, User $user)
    {
        abort_unless(Access::canManageUser($user), 403);
        $user->update(['is_active' => true]);

        return back()->with('success', "Akun {$user->name} diaktifkan.");
    }

    public function destroy(Request $request, User $user)
    {
        abort_unless(Access::canManageUser($user) && $user->id !== $request->user()->id, 403);
        // Dinonaktifkan, bukan dihapus, agar riwayat transaksi tetap utuh.
        $user->update(['is_active' => false]);

        return back()->with('success', 'User dinonaktifkan.');
    }

    // ------------------------------------------------------------------

    protected function rankOrder(): string
    {
        $cases = collect(Level::RANKS)->map(fn ($r, $l) => "when '$l' then $r")->implode(' ');

        return "case level $cases else 99 end";
    }

    protected function formData(User $user): array
    {
        $me = auth()->user();

        return [
            'user' => $user,
            'levels' => Level::assignableBy($me->level),
            'divisions' => $me->atLeast(Level::DIRECTOR)
                ? Division::with('parent')->where('company_id', Access::companyId())->orderByRaw('coalesce(parent_id, id)')->orderBy('parent_id')->get()
                : Access::divisions(),
            'supervisors' => User::where('company_id', Access::companyId())->where('is_active', true)
                ->whereIn('level', [Level::DIRECTOR, Level::MANAGER, Level::LEAD, Level::SENIOR])
                ->whereKeyNot($user->id ?? 0)->orderByRaw($this->rankOrder())->orderBy('name')->get(),
        ];
    }

    protected function validated(Request $request, ?User $user = null): array
    {
        $me = $request->user();
        $companyId = Access::companyId();
        $divisionIds = $me->atLeast(Level::DIRECTOR) ? Division::where('company_id', $companyId)->pluck('id')->all() : Access::divisionIds();

        $data = $request->validate([
            'name' => [$user ? 'required' : 'nullable', 'string', 'max:255'],
            'email' => ['required', 'email', Rule::unique('users')->ignore($user), function ($attr, $value, $fail) use ($companyId, $user) {
                $company = \App\Models\Company::find($user?->company_id ?? $companyId);
                if ($user && strcasecmp((string) $user->email, (string) $value) === 0) {
                    return; // email lama tidak diubah: tetap boleh disimpan (perbaiki bertahap)
                }
                if ($company && ! $company->acceptsEmail($value)) {
                    $fail('Email harus memakai domain perusahaan: @'.implode(', @', $company->domains()).'.');
                }
            }],
            'phone' => ['nullable', 'string', 'max:50'],
            'level' => [$user?->id === $me->id ? 'nullable' : 'required', Rule::in(array_keys(Level::assignableBy($me->level)))],
            'position' => ['nullable', 'string', 'max:255'],
            'division_id' => ['nullable', Rule::in($divisionIds)],
            'supervisor_id' => ['nullable', Rule::exists('users', 'id')->where('company_id', $companyId)],
            'password' => [$user ? 'nullable' : 'required', 'confirmed', Password::min(8)],
        ]);
        $data['email'] = strtolower($data['email']);
        if (! $user && empty($data['name'])) {
            $data['name'] = ucwords(str_replace(['.', '_', '-'], ' ', strstr($data['email'], '@', true)));
        }
        if (empty($data['password'])) {
            unset($data['password']);
        }
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
