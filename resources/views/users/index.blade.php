@extends('layouts.app')
@section('title', 'Pengguna')
@php use App\Support\Level; use App\Support\Access; @endphp
@section('content')
@if($pending)
<div class="rounded-2xl border border-amber-200 bg-amber-50/70 px-5 py-3 flex flex-wrap items-center gap-3 mb-4">
    <x-icon name="alert" class="w-5 h-5 text-amber-600" />
    <span class="text-sm text-amber-900"><b>{{ $pending }}</b> akun hasil pendaftaran mandiri menunggu persetujuan Anda.</span>
    <a href="{{ route('users.index', ['status' => 'pending']) }}" class="btn btn-sm btn-outline">Lihat</a>
</div>
@endif
<form class="card card-body grid sm:grid-cols-6 gap-3 items-end">
    <div class="sm:col-span-2"><label class="label">Cari</label><input name="q" value="{{ request('q') }}" class="input" placeholder="Nama / email / jabatan"></div>
    <div><label class="label">Divisi</label><select name="division_id" class="input"><option value="">Semua</option>@foreach($divisions as $d)<option value="{{ $d->id }}" @selected(request('division_id') == $d->id)>{{ $d->parent_id ? '— ' : '' }}{{ $d->name }}</option>@endforeach</select></div>
    <div><label class="label">Jenjang</label><select name="level" class="input"><option value="">Semua</option>@foreach(Level::LABELS as $k => $v)<option value="{{ $k }}" @selected(request('level') === $k)>{{ $v }}</option>@endforeach</select></div>
    <div><label class="label">Status</label><select name="status" class="input"><option value="">Semua</option>@foreach(['active' => 'Aktif', 'pending' => 'Menunggu persetujuan', 'inactive' => 'Nonaktif'] as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach</select></div>
    <div class="flex gap-2"><button class="btn btn-navy flex-1">Filter</button>
        @if(Access::canManageUsers())<a href="{{ route('users.create') }}" class="btn btn-primary">+ User</a>@endif</div>
</form>
<div class="card overflow-x-auto">
    <table class="table">
        <thead><tr><th>Nama</th><th>Jenjang</th><th>Jabatan</th><th>Divisi</th><th>Atasan</th><th>Login terakhir</th><th></th></tr></thead>
        <tbody>
        @foreach($users as $u)
            <tr class="{{ $u->is_active || $u->isPendingActivation() ? '' : 'opacity-50' }}">
                <td><div class="font-medium text-navy-900">{{ $u->name }}</div><div class="text-xs text-slate-500">{{ $u->email }}@if($u->email_verified_at) <span class="text-emerald-600" title="Email terverifikasi">✓</span>@endif</div>@if($u->needsActivation())<span class="badge bg-sky-50 text-sky-700 ring-sky-200 mt-1">Belum aktivasi email</span>@elseif($u->isPendingActivation())<span class="badge bg-amber-50 text-amber-700 ring-amber-200 mt-1">Menunggu persetujuan</span>@endif</td>
                <td><span class="badge {{ $u->rank() <= 2 ? 'bg-brand-50 text-brand-700 ring-brand-100' : ($u->rank() === 3 ? 'bg-accent-50 text-accent-700 ring-accent-100' : 'bg-navy-50 text-navy-700 ring-navy-100') }}">{{ $u->levelLabel() }}</span></td>
                <td class="text-slate-600">{{ $u->position ?? '-' }}</td>
                <td class="text-slate-600">{{ $u->division?->full_name ?? '-' }}</td>
                <td class="text-slate-600">{{ $u->supervisor?->name ?? '-' }}</td>
                <td class="text-xs text-slate-500">{{ $u->last_login_at?->diffForHumans() ?? 'Belum pernah' }}</td>
                <td class="text-right whitespace-nowrap">
                    @if(Access::canManageUser($u))
                        <a href="{{ route('users.edit', $u) }}" class="btn btn-outline btn-sm">Ubah</a>
                        @if(! $u->is_active)
                            <form method="POST" action="{{ route('users.activate', $u) }}" class="inline">@csrf<button class="btn btn-primary btn-sm">Aktifkan</button></form>
                        @endif
                        @if($u->is_active && $u->id !== auth()->id())
                            <form method="POST" action="{{ route('users.destroy', $u) }}" class="inline">@csrf @method('DELETE')<button class="btn btn-danger btn-sm" data-confirm="Nonaktifkan user ini?">Nonaktifkan</button></form>
                        @endif
                    @endif
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
{{ $users->links() }}
@endsection
