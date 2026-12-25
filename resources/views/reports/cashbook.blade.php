@extends('layouts.app')
@section('title', 'Buku Kas / Mutasi Rekening')
@php use App\Support\Finance; use App\Support\Options; @endphp
@section('subtitle')Mutasi transaksi disetujui dengan saldo berjalan.@endsection
@section('content')
<div class="card card-body flex flex-wrap items-end gap-4">
    <form method="GET" class="flex flex-wrap items-end gap-2">
        <div><label class="label">Rekening</label><select name="cash_account_id" class="input py-1.5! text-sm min-w-64">@foreach($cashAccounts as $c)<option value="{{ $c->id }}" @selected($account?->id === $c->id)>{{ $c->label() }}</option>@endforeach</select></div>
        <div><label class="label">Dari</label><input type="date" name="from" value="{{ $from->toDateString() }}" class="input py-1.5! text-sm"></div>
        <div><label class="label">Sampai</label><input type="date" name="to" value="{{ $to->toDateString() }}" class="input py-1.5! text-sm"></div>
        <button class="btn btn-navy btn-sm mb-0.5">Tampilkan</button>
    </form>
</div>
@if($account)
@php $tin = $rows->sum('debit'); $tout = $rows->sum('credit'); @endphp
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
    <x-kpi label="Saldo awal" :value="Finance::rupiah($opening)" icon="book" :hint="'per '.$from->copy()->subDay()->translatedFormat('d M Y')" />
    <x-kpi label="Total masuk" :value="Finance::rupiah($tin)" icon="in" edge="#0d9488" />
    <x-kpi label="Total keluar" :value="Finance::rupiah($tout)" icon="out" edge="#ea580c" />
    <x-kpi label="Saldo akhir" :value="Finance::rupiah($opening + $tin - $tout)" icon="bank" :hint="'per '.$to->translatedFormat('d M Y')" />
</div>
<div class="card overflow-hidden">
    <div class="card-header"><span class="card-title">{{ $account->name }}</span><span class="text-xs text-slate-500">{{ Options::CASH_TYPE[$account->type] }}{{ $account->bank_name ? ' · '.$account->bank_name : '' }}{{ $account->account_number ? ' · '.$account->account_number : '' }}</span></div>
    <div class="overflow-x-auto">
    <table class="table">
        <thead><tr><th>Tanggal</th><th>No. Bukti</th><th>Uraian</th><th>Akun</th><th class="text-right">Masuk</th><th class="text-right">Keluar</th><th class="text-right">Saldo</th></tr></thead>
        <tbody>
            <tr class="bg-slate-50/60"><td colspan="6" class="text-slate-500 italic">Saldo awal</td><td class="num font-semibold">{{ Finance::num($opening) }}</td></tr>
            @forelse($rows as $r)
                <tr>
                    <td class="whitespace-nowrap">{{ $r->date->translatedFormat('d M Y') }}</td>
                    <td><a href="{{ route('transactions.show', $r) }}" class="font-mono text-xs text-brand-600 hover:underline">{{ $r->number }}</a></td>
                    <td>{{ $r->description }}<div class="text-xs text-slate-500">{{ $r->counterparty }}</div></td>
                    <td class="text-xs text-slate-600">{{ $r->type === 'transfer' ? ($r->debit ? 'Pindah dari '.$r->cashAccount?->name : 'Pindah ke '.$r->toCashAccount?->name) : $r->account?->name }}</td>
                    <td class="num amt-in">{{ $r->debit ? Finance::num($r->debit) : '' }}</td>
                    <td class="num amt-out">{{ $r->credit ? Finance::num($r->credit) : '' }}</td>
                    <td class="num font-medium {{ $r->running < 0 ? 'text-red-600' : 'text-navy-900' }}">{{ Finance::num($r->running) }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center py-8 text-slate-500">Tidak ada mutasi pada periode ini.</td></tr>
            @endforelse
        </tbody>
        <tfoot><tr><td colspan="4">Total periode</td><td class="num">{{ Finance::num($tin) }}</td><td class="num">{{ Finance::num($tout) }}</td><td class="num">{{ Finance::num($opening + $tin - $tout) }}</td></tr></tfoot>
    </table>
    </div>
</div>
@else
<div class="card card-body text-slate-500">Belum ada rekening kas / bank.</div>
@endif
@endsection
