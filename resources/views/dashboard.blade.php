@extends('layouts.app')
@section('title', 'Beranda Keuangan')
@section('subtitle'){{ $company->name }} · posisi kas & bank per {{ $today->translatedFormat('d F Y') }}@endsection
@php use App\Support\Finance; use App\Support\Options; @endphp
@section('actions')
    <a href="{{ route('reports.daily') }}" class="btn btn-outline btn-sm"><x-icon name="doc" class="w-4 h-4" /> Laporan Kas Harian</a>
@endsection
@section('content')
<div class="grid grid-cols-1 lg:grid-cols-5 gap-4">
    <div class="fs-balance lg:col-span-2">
        <div class="flex items-center justify-between">
            <span class="text-[11px] font-bold uppercase tracking-[0.12em] text-white/75">Total saldo kas & bank</span>
            <x-icon name="bank" class="w-6 h-6 text-white/70" />
        </div>
        <div class="mt-3 text-[32px] lg:text-[36px] font-extrabold tracking-tight tabular-nums">{{ Finance::rupiah($balance) }}</div>
        <div class="mt-5 flex flex-wrap items-center gap-2 text-[11px] font-semibold">
            <span class="rounded-full bg-white/15 px-2.5 py-1">{{ $cash->count() }} rekening aktif</span>
            <span class="inline-flex items-center gap-1 rounded-full bg-white/15 px-2.5 py-1"><x-icon name="lock" class="w-3 h-3" /> {{ $lastClosed ? 'Tutup buku '.$lastClosed->translatedFormat('d M Y') : 'Belum pernah tutup buku' }}</span>
        </div>
    </div>
    <div class="lg:col-span-3 grid grid-cols-2 gap-4">
        @foreach([['Masuk hari ini', $day['income'], 'in', 'amt-in', 'bg-teal-50 text-teal-700'], ['Keluar hari ini', $day['expense'], 'out', 'amt-out', 'bg-orange-50 text-orange-700'], ['Masuk bulan ini', $mtd['in'], 'in', 'text-slate-900', 'bg-slate-100 text-slate-600'], ['Keluar bulan ini', $mtd['out'], 'out', 'text-slate-900', 'bg-slate-100 text-slate-600']] as [$lbl, $val, $ico, $cls, $chip])
            <div class="fs-stat flex items-center gap-3">
                <span class="grid place-items-center w-10 h-10 rounded-lg {{ $chip }}"><x-icon :name="$ico" class="w-5 h-5" /></span>
                <div class="min-w-0"><div class="text-[11.5px] font-medium text-slate-500">{{ $lbl }}</div><div class="text-base sm:text-lg font-extrabold tabular-nums whitespace-nowrap {{ $cls }}">{{ Finance::rupiah($val, true) }}</div></div>
            </div>
        @endforeach
    </div>
</div>

@if($pending || $mine)
<div class="grid sm:grid-cols-2 gap-4">
    @if($pending)
        <a href="{{ route('transactions.approvals') }}" class="rounded-2xl border border-amber-200 bg-amber-50 px-5 py-4 flex items-center gap-3 hover:shadow-md transition">
            <span class="grid place-items-center w-10 h-10 rounded-xl bg-white text-amber-600 ring-1 ring-amber-200"><x-icon name="check" class="w-5 h-5" /></span>
            <span><b class="text-amber-800">{{ $pending }} transaksi</b><span class="block text-xs text-amber-700">menunggu persetujuan Anda</span></span>
            <x-icon name="chevron" class="w-4 h-4 ml-auto -rotate-90 text-amber-500" />
        </a>
    @endif
    @if($mine)
        <a href="{{ route('transactions.index', ['status' => 'rejected']) }}" class="rounded-2xl border border-slate-200 bg-white px-5 py-4 flex items-center gap-3 hover:shadow-md transition">
            <span class="grid place-items-center w-10 h-10 rounded-xl bg-slate-50 text-slate-600 ring-1 ring-slate-200"><x-icon name="edit" class="w-5 h-5" /></span>
            <span><b class="text-navy-900">{{ $mine }} transaksi Anda</b><span class="block text-xs text-slate-500">masih draf / dikembalikan, perlu dilengkapi</span></span>
        </a>
    @endif
</div>
@endif

@include('partials.accounting-overview')

<div class="fx-sec"><span class="fx-sec-title">Kas & bank</span><span class="fx-sec-sub">Transaksi kas yang sudah disetujui</span></div>
<div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
    <div class="card xl:col-span-2">
        <div class="card-header"><span class="card-title">Arus kas 30 hari terakhir</span><a href="{{ route('reports.cashflow') }}" class="text-xs text-brand-600 hover:underline">Arus kas per akun</a></div>
        <div class="card-body"><x-flow-chart :series="$series" /></div>
    </div>
    <div class="card">
        <div class="card-header"><span class="card-title">Saldo per rekening</span><a href="{{ route('cash-accounts.index') }}" class="text-xs text-brand-600 hover:underline">Kelola</a></div>
        <div class="divide-y divide-slate-100">
            @forelse($cash as $a)
                <a href="{{ route('cashbook', ['cash_account_id' => $a->id]) }}" class="flex items-center gap-3 px-6 py-3 hover:bg-navy-50/40">
                    <span class="grid place-items-center w-9 h-9 rounded-xl bg-navy-50 text-navy-600 ring-1 ring-navy-100"><x-icon :name="$a->type === 'cash' ? 'cash' : 'bank'" class="w-4 h-4" /></span>
                    <span class="min-w-0 flex-1"><span class="block text-sm font-medium text-navy-900 truncate">{{ $a->name }}</span><span class="block text-[11px] text-slate-500">{{ Options::CASH_TYPE[$a->type] }}{{ $a->account_number ? ' · '.$a->account_number : '' }}</span></span>
                    <span class="ml-auto whitespace-nowrap text-sm font-semibold tabular-nums {{ $a->bal < 0 ? 'text-red-600' : 'text-navy-900' }}">{{ Finance::rupiah($a->bal) }}</span>
                </a>
            @empty
                <div class="px-6 py-8 text-sm text-slate-500">Belum ada rekening. Tambahkan di menu Kas & Bank.</div>
            @endforelse
        </div>
    </div>
</div>

<div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
    <div class="card xl:col-span-2 overflow-hidden">
        <div class="card-header"><span class="card-title">Transaksi terbaru</span><a href="{{ route('transactions.index') }}" class="text-xs text-brand-600 hover:underline">Semua transaksi</a></div>
        <div class="overflow-x-auto">
        <table class="table">
            <thead><tr><th>Tanggal</th><th>Uraian</th><th>Akun</th><th class="text-right">Nominal</th><th>Status</th></tr></thead>
            <tbody>
            @forelse($recent as $t)
                <tr class="cursor-pointer" onclick="location='{{ route('transactions.show', $t) }}'">
                    <td class="whitespace-nowrap text-xs text-slate-500">{{ $t->date->translatedFormat('d M') }}<div class="font-mono text-[10.5px]">{{ $t->number }}</div></td>
                    <td><div class="font-medium text-navy-900">{{ $t->description }}</div><div class="text-xs text-slate-500">{{ $t->counterparty }}</div></td>
                    <td class="text-xs text-slate-600">{{ $t->type === 'transfer' ? $t->cashAccount?->name.' → '.$t->toCashAccount?->name : $t->account?->name }}</td>
                    <td class="num font-semibold {{ $t->type === 'in' ? 'amt-in' : ($t->type === 'out' ? 'amt-out' : 'text-sky-700') }}">{{ $t->type === 'in' ? '+' : ($t->type === 'out' ? '−' : '⇄ ') }}{{ Finance::num($t->amount) }}</td>
                    <td><x-badge :value="$t->status" :label="Options::TX_STATUS[$t->status]" /></td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-slate-500 py-8">Belum ada transaksi.</td></tr>
            @endforelse
            </tbody>
        </table>
        </div>
    </div>
    <div class="card">
        <div class="card-header"><span class="card-title">Pengeluaran terbesar bulan ini</span></div>
        <div class="card-body space-y-3">
            @php $maxE = max(1, $topExpense->max('total')); @endphp
            @forelse($topExpense as $e)
                <div>
                    <div class="flex justify-between gap-3 text-sm"><span class="truncate text-slate-700">{{ $e->account?->name }}</span><span class="whitespace-nowrap tabular-nums font-medium text-navy-900">{{ Finance::rupiah($e->total, true) }}</span></div>
                    <div class="mt-1 h-2 rounded-full bg-slate-100 overflow-hidden"><span class="block h-full rounded-full bar-out" style="width: {{ round($e->total / $maxE * 100) }}%"></span></div>
                </div>
            @empty
                <p class="text-sm text-slate-500">Belum ada pengeluaran bulan ini.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
