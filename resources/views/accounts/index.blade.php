@extends('layouts.app')
@section('title', 'Bagan Akun')
@php use App\Support\Options; @endphp
@section('subtitle')Kategori transaksi yang sama untuk seluruh perusahaan agar dapat direkap oleh Management Satu Atap.@endsection
@section('content')
<div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
    <div class="xl:col-span-2 space-y-6">
        <form method="GET" class="flex flex-wrap gap-2">
            <input name="q" value="{{ request('q') }}" class="input max-w-72" placeholder="Cari kode / nama / kelompok">
            <select name="type" class="input max-w-56" data-autosubmit><option value="">Semua jenis</option>@foreach(Options::ACCOUNT_TYPE as $k => $v)<option value="{{ $k }}" @selected(request('type') === $k)>{{ $v }}</option>@endforeach</select>
            <button class="btn btn-navy">Cari</button>
        </form>
        @foreach(['income', 'expense'] as $type)
            @continue(! isset($accounts[$type]))
            <div class="card overflow-hidden">
                <div class="card-header"><span class="card-title">{{ Options::ACCOUNT_TYPE[$type] }}</span><span class="text-xs text-slate-500">{{ $accounts[$type]->count() }} akun</span></div>
                <table class="table">
                    <thead><tr><th class="w-24">Kode</th><th>Nama akun</th><th>Kelompok</th><th class="text-center">Dipakai</th><th></th></tr></thead>
                    <tbody>
                    @foreach($accounts[$type] as $a)
                        <tr class="{{ $a->is_active ? '' : 'opacity-50' }}">
                            <td class="font-mono text-xs">{{ $a->code }}</td>
                            <td><div class="font-medium text-navy-900">{{ $a->name }}</div>@if($a->description)<div class="text-xs text-slate-500">{{ $a->description }}</div>@endif @unless($a->is_active)<span class="badge bg-slate-100 text-slate-600 ring-slate-200">Nonaktif</span>@endunless</td>
                            <td class="text-xs text-slate-600">{{ $a->group }}</td>
                            <td class="text-center text-xs">{{ $a->transactions_count }}</td>
                            <td class="text-right whitespace-nowrap">@if($canManage)<button type="button" class="btn btn-outline btn-sm" data-toggle="#acc-{{ $a->id }}">Ubah</button>@endif</td>
                        </tr>
                        @if($canManage)
                        <tr id="acc-{{ $a->id }}" class="hidden"><td colspan="5" class="bg-slate-50">
                            <form method="POST" action="{{ route('accounts.update', $a) }}" class="grid sm:grid-cols-6 gap-2 items-end">@csrf @method('PUT')
                                <div><label class="label">Kode</label><input name="code" value="{{ $a->code }}" class="input" required></div>
                                <div class="sm:col-span-2"><label class="label">Nama</label><input name="name" value="{{ $a->name }}" class="input" required></div>
                                <div><label class="label">Jenis</label><select name="type" class="input">@foreach(Options::ACCOUNT_TYPE as $k => $v)<option value="{{ $k }}" @selected($a->type === $k)>{{ $k === 'income' ? 'Pendapatan' : 'Beban' }}</option>@endforeach</select></div>
                                <div class="sm:col-span-2"><label class="label">Kelompok</label><input name="group" value="{{ $a->group }}" class="input" list="acc-groups"></div>
                                <div class="sm:col-span-4"><label class="label">Keterangan</label><input name="description" value="{{ $a->description }}" class="input"></div>
                                <label class="flex items-center gap-2 text-sm pb-2"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" @checked($a->is_active)> Aktif</label>
                                <div class="flex gap-2 justify-end"><button class="btn btn-primary btn-sm">Simpan</button></div>
                            </form>
                            <form method="POST" action="{{ route('accounts.destroy', $a) }}" class="mt-2 text-right">@csrf @method('DELETE')<button class="text-xs text-brand-600 hover:underline" data-confirm="Hapus akun {{ $a->name }}?">Hapus akun</button></form>
                        </td></tr>
                        @endif
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endforeach
    </div>
    <div class="space-y-6">
        @if($canManage)
        <form method="POST" action="{{ route('accounts.store') }}" class="card">@csrf
            <div class="card-header"><span class="card-title">Tambah Akun</span></div>
            <div class="card-body space-y-3">
                <div class="grid grid-cols-3 gap-2"><div><label class="label">Kode *</label><input name="code" class="input" required placeholder="6-1100"></div><div class="col-span-2"><label class="label">Jenis *</label><select name="type" class="input">@foreach(Options::ACCOUNT_TYPE as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div></div>
                <div><label class="label">Nama akun *</label><input name="name" class="input" required></div>
                <div><label class="label">Kelompok</label><input name="group" class="input" list="acc-groups" placeholder="mis. Beban Operasional"></div>
                <div><label class="label">Keterangan</label><input name="description" class="input"></div>
                <button class="btn btn-primary w-full">Tambah</button>
            </div>
        </form>
        @else
        <div class="card card-body text-sm text-slate-500">Bagan akun dikelola oleh Management Satu Atap (level {{ \App\Support\Level::label(\App\Support\Policy::min('master.accounts', \App\Models\Company::holding()?->id)) }} ke atas) agar seragam di semua perusahaan.</div>
        @endif
    </div>
</div>
<datalist id="acc-groups">@foreach($groups as $g)<option value="{{ $g }}">@endforeach</datalist>
@endsection
