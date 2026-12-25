@extends('layouts.app')
@section('title', $title)
@php use App\Support\Finance; use App\Support\Options; use App\Support\Access; @endphp
@section('subtitle'){{ $mode === 'approval' ? 'Transaksi yang menunggu persetujuan. Hanya transaksi disetujui yang masuk saldo & rekap MSA.' : 'Kas masuk, kas keluar, dan pindah buku antar rekening.' }}@endsection
@section('actions')
    @if($mode === 'all')
        <a href="{{ route('transactions.export', request()->query()) }}" class="btn btn-outline btn-sm"><x-icon name="download" class="w-4 h-4" /> Ekspor CSV</a>
        @if(Access::canCreateTx())
            <a href="{{ route('transactions.create', ['type' => 'transfer']) }}" class="btn btn-outline btn-sm"><x-icon name="swap" class="w-4 h-4" /> Pindah Buku</a>
            <a href="{{ route('transactions.create', ['type' => 'in']) }}" class="btn btn-soft btn-sm"><x-icon name="in" class="w-4 h-4" /> Kas Masuk</a>
            <a href="{{ route('transactions.create', ['type' => 'out']) }}" class="btn btn-primary btn-sm"><x-icon name="out" class="w-4 h-4" /> Kas Keluar</a>
        @endif
    @endif
@endsection
@section('content')
<form method="GET" class="card card-body grid grid-cols-2 md:grid-cols-4 xl:grid-cols-8 gap-3 items-end">
    <div class="col-span-2"><label class="label">Cari</label><input name="q" value="{{ request('q') }}" class="input" placeholder="No. bukti, uraian, pihak, referensi"></div>
    <div><label class="label">Dari</label><input type="date" name="from" value="{{ request('from') }}" class="input"></div>
    <div><label class="label">Sampai</label><input type="date" name="to" value="{{ request('to') }}" class="input"></div>
    @if($mode === 'all')
    <div><label class="label">Jenis</label><select name="type" class="input"><option value="">Semua</option>@foreach(Options::TX_TYPE as $k => $v)<option value="{{ $k }}" @selected(request('type') === $k)>{{ $v }}</option>@endforeach</select></div>
    <div><label class="label">Status</label><select name="status" class="input"><option value="">Semua</option>@foreach(Options::TX_STATUS as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach</select></div>
    @endif
    <div><label class="label">Rekening</label><select name="cash_account_id" class="input"><option value="">Semua</option>@foreach($cashAccounts as $c)<option value="{{ $c->id }}" @selected(request('cash_account_id') == $c->id)>{{ $c->name }}</option>@endforeach</select></div>
    <div><label class="label">Akun</label><select name="account_id" class="input"><option value="">Semua</option>@foreach($accounts as $a)<option value="{{ $a->id }}" @selected(request('account_id') == $a->id)>{{ $a->label() }}</option>@endforeach</select></div>
    <div class="col-span-2 md:col-span-4 xl:col-span-8 flex gap-2 justify-end">
        <a href="{{ url()->current() }}" class="btn btn-outline btn-sm">Reset</a>
        <button class="btn btn-navy btn-sm"><x-icon name="search" class="w-4 h-4" /> Terapkan</button>
    </div>
</form>

@if($sum)
<div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
    <x-kpi label="Kas masuk (disetujui, sesuai filter)" :value="Finance::rupiah($sum->tin)" icon="in" edge="#0d9488" />
    <x-kpi label="Kas keluar (disetujui, sesuai filter)" :value="Finance::rupiah($sum->tout)" icon="out" edge="#ea580c" />
    <x-kpi label="Selisih" :value="Finance::rupiah($sum->tin - $sum->tout)" icon="cash" :hint="$sum->n.' transaksi sesuai filter'" />
</div>
@endif

<form method="POST" action="{{ route('transactions.bulk-approve') }}" class="card overflow-hidden">
    @csrf
    @if($mode === 'approval' && $transactions->count())
        <div class="card-header"><span class="card-title">{{ $transactions->total() }} menunggu persetujuan</span>
            <button class="btn btn-primary btn-sm" data-confirm="Setujui semua transaksi yang dicentang?"><x-icon name="check" class="w-4 h-4" /> Setujui yang dicentang</button></div>
    @endif
    <div class="overflow-x-auto">
    <table class="table">
        <thead><tr>
            @if($mode === 'approval')<th class="w-8"><input type="checkbox" onclick="document.querySelectorAll('[name=\'ids[]\']').forEach(c => c.checked = this.checked)"></th>@endif
            <th>Tanggal / No.</th><th>Uraian</th><th>Akun / Rekening</th><th class="text-right">Masuk</th><th class="text-right">Keluar</th><th>Status</th><th>Dicatat</th>
        </tr></thead>
        <tbody>
        @forelse($transactions as $t)
            <tr>
                @if($mode === 'approval')<td><input type="checkbox" name="ids[]" value="{{ $t->id }}"></td>@endif
                <td class="whitespace-nowrap"><div class="text-sm text-navy-900">{{ $t->date->translatedFormat('d M Y') }}</div><a href="{{ route('transactions.show', $t) }}" class="font-mono text-[11px] text-brand-600 hover:underline">{{ $t->number }}</a></td>
                <td class="min-w-56"><a href="{{ route('transactions.show', $t) }}" class="font-medium text-navy-900 hover:underline">{{ $t->description }}</a>
                    <div class="text-xs text-slate-500">{{ $t->counterparty }}{{ $t->reference ? ' · Ref '.$t->reference : '' }}@if($t->attachment_path) · <x-icon name="paperclip" class="w-3 h-3 inline" />@endif</div></td>
                <td class="text-xs"><div class="text-slate-700">{{ $t->type === 'transfer' ? 'Pindah buku' : $t->account?->label() }}</div>
                    <div class="text-slate-500">{{ $t->cashAccount?->name }}{{ $t->type === 'transfer' ? ' → '.$t->toCashAccount?->name : '' }}</div></td>
                <td class="num amt-in font-medium">{{ $t->type === 'in' ? Finance::num($t->amount) : ($t->type === 'transfer' && request('cash_account_id') == $t->to_cash_account_id && request('cash_account_id') ? Finance::num($t->amount) : '') }}</td>
                <td class="num {{ $t->type === 'transfer' ? 'text-sky-700' : 'amt-out' }} font-medium">{{ $t->type === 'out' || ($t->type === 'transfer' && ! (request('cash_account_id') && request('cash_account_id') == $t->to_cash_account_id)) ? Finance::num($t->amount) : '' }}</td>
                <td><x-badge :value="$t->status" :label="Options::TX_STATUS[$t->status]" />@if($t->type === 'transfer')<div class="mt-1"><x-badge value="transfer" label="Pindah buku" /></div>@endif</td>
                <td class="text-xs text-slate-500 whitespace-nowrap">{{ $t->creator?->name }}<div>{{ $t->created_at?->translatedFormat('d M H:i') }}</div></td>
            </tr>
        @empty
            <tr><td colspan="8" class="text-center py-10 text-slate-500">{{ $mode === 'approval' ? 'Tidak ada transaksi yang menunggu persetujuan.' : 'Belum ada transaksi sesuai filter.' }}</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
</form>
{{ $transactions->links() }}
@endsection
