@extends('layouts.app')
@section('title', 'Rekening Kas & Bank')
@php use App\Support\Finance; use App\Support\Options; @endphp
@section('subtitle'){{ \App\Support\Access::company()?->name }} · saldo awal + transaksi disetujui = saldo terkini.@endsection
@section('content')
@php
    $field = fn ($a = null) => [
        ['code', 'Kode *', $a?->code, 'KAS-01'], ['name', 'Nama rekening *', $a?->name, 'mis. Bank BCA Operasional'],
        ['bank_name', 'Bank / penyedia', $a?->bank_name, 'BCA, Mandiri, BRI, OVO...'], ['account_number', 'No. rekening', $a?->account_number, ''],
        ['account_holder', 'Atas nama', $a?->account_holder, ''],
    ];
@endphp
<div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
    <div class="xl:col-span-2 grid sm:grid-cols-2 gap-4 h-fit">
        @forelse($accounts as $a)
            <div class="card {{ $a->is_active ? '' : 'opacity-60' }}">
                <div class="card-body space-y-3">
                    <div class="flex items-center gap-3">
                        <span class="grid place-items-center w-11 h-11 rounded-xl bg-navy-50 text-navy-600 ring-1 ring-navy-100"><x-icon :name="$a->type === 'cash' ? 'cash' : 'bank'" class="w-5 h-5" /></span>
                        <div class="min-w-0"><div class="font-semibold text-navy-900 truncate">{{ $a->name }}</div><div class="text-xs text-slate-500">{{ $a->code }} · {{ Options::CASH_TYPE[$a->type] }}</div></div>
                        @unless($a->is_active)<span class="badge bg-slate-100 text-slate-600 ring-slate-200 ml-auto">Nonaktif</span>@endunless
                    </div>
                    <div class="text-2xl font-bold tabular-nums {{ $a->bal < 0 ? 'text-red-600' : 'text-navy-900' }}">{{ Finance::rupiah($a->bal) }}</div>
                    <div class="text-xs text-slate-500">{{ $a->bank_name }}{{ $a->account_number ? ' · '.$a->account_number : '' }}{{ $a->account_holder ? ' · a.n. '.$a->account_holder : '' }}<br>Saldo awal {{ Finance::rupiah($a->opening_balance) }} per {{ $a->opening_date->translatedFormat('d M Y') }}@php $gl = \App\Support\Ledger::cashGlAccount($a); @endphp<br>Buku besar: <b>{{ $gl?->code }} {{ $gl?->name }}</b>{{ $a->account_id ? '' : ' (default)' }}</div>
                    <div class="flex gap-2">
                        <a href="{{ route('cashbook', ['cash_account_id' => $a->id]) }}" class="btn btn-soft btn-sm"><x-icon name="book" class="w-4 h-4" /> Mutasi</a>
                        @if($canManage)<button class="btn btn-outline btn-sm" data-toggle="#ca-{{ $a->id }}">Ubah</button>@endif
                    </div>
                </div>
                @if($canManage)
                <form method="POST" action="{{ route('cash-accounts.update', $a) }}" id="ca-{{ $a->id }}" class="hidden p-5 border-t border-slate-100 bg-slate-50 rounded-b-2xl grid grid-cols-2 gap-2">@csrf @method('PUT')
                    @foreach($field($a) as [$n, $l, $v, $ph])<div class="{{ $n === 'name' ? 'col-span-2' : '' }}"><label class="label">{{ $l }}</label><input name="{{ $n }}" value="{{ $v }}" class="input" placeholder="{{ $ph }}" @required(str_ends_with($l, '*'))></div>@endforeach
                    <div><label class="label">Jenis</label><select name="type" class="input">@foreach(Options::CASH_TYPE as $k => $v)<option value="{{ $k }}" @selected($a->type === $k)>{{ $v }}</option>@endforeach</select></div>
                    <div><label class="label">Saldo awal</label><input name="opening_balance" value="{{ Finance::num($a->opening_balance) }}" class="input" data-money="signed"></div>
                    <div><label class="label">Akun buku besar</label><select name="account_id" class="input"><option value="">Default sesuai jenis</option>@foreach($glAccounts as $g)<option value="{{ $g->id }}" @selected($a->account_id === $g->id)>{{ $g->code }} · {{ $g->name }}</option>@endforeach</select></div>
                    <div><label class="label">Per tanggal</label><input type="date" name="opening_date" value="{{ $a->opening_date->toDateString() }}" class="input"></div>
                    <label class="flex items-center gap-2 text-sm col-span-2"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" @checked($a->is_active)> Aktif</label>
                    <button class="btn btn-primary btn-sm col-span-2">Simpan</button>
                </form>
                @endif
            </div>
        @empty
            <div class="card card-body text-slate-500 sm:col-span-2">Belum ada rekening.</div>
        @endforelse
    </div>
    @if($canManage)
    <form method="POST" action="{{ route('cash-accounts.store') }}" class="card h-fit">@csrf
        <div class="card-header"><span class="card-title">Tambah Rekening</span></div>
        <div class="card-body grid grid-cols-2 gap-3">
            @foreach($field() as [$n, $l, $v, $ph])<div class="{{ $n === 'name' ? 'col-span-2' : '' }}"><label class="label">{{ $l }}</label><input name="{{ $n }}" class="input" placeholder="{{ $ph }}" @required(str_ends_with($l, '*'))></div>@endforeach
            <div><label class="label">Jenis</label><select name="type" class="input">@foreach(Options::CASH_TYPE as $k => $v)<option value="{{ $k }}" @selected($k === 'bank')>{{ $v }}</option>@endforeach</select></div>
            <div><label class="label">Saldo awal</label><input name="opening_balance" value="0" class="input" data-money="signed"></div>
            <div><label class="label">Akun buku besar</label><select name="account_id" class="input"><option value="">Default sesuai jenis</option>@foreach($glAccounts as $g)<option value="{{ $g->id }}">{{ $g->code }} · {{ $g->name }}</option>@endforeach</select></div>
            <div class="col-span-2"><label class="label">Saldo awal per tanggal</label><input type="date" name="opening_date" value="{{ now()->startOfMonth()->toDateString() }}" class="input"></div>
            <button class="btn btn-primary col-span-2">Tambah</button>
        </div>
    </form>
    @endif
</div>
@endsection
