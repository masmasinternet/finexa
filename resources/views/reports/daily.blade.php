@extends('layouts.app')
@section('title', 'Laporan Kas Harian')
@php use App\Support\Finance; use App\Support\Options; @endphp
@section('subtitle'){{ $company->name }} · {{ $date->translatedFormat('l, d F Y') }}@endsection
@section('actions')
    <form method="GET"><input type="date" name="date" value="{{ $date->toDateString() }}" class="input py-1.5! text-sm" data-autosubmit></form>
    <a href="{{ request()->fullUrlWithQuery(['print' => 1, 'date' => $date->toDateString()]) }}" class="btn btn-outline btn-sm"><x-icon name="printer" class="w-4 h-4" /> Cetak / PDF</a>
@endsection
@section('content')
<div class="flex flex-wrap items-center gap-2">
    <a href="{{ route('reports.daily', ['date' => $date->copy()->subDay()->toDateString()]) }}" class="btn btn-outline btn-sm">‹ {{ $date->copy()->subDay()->translatedFormat('d M') }}</a>
    @if($date->lt(now()->startOfDay()))<a href="{{ route('reports.daily', ['date' => $date->copy()->addDay()->toDateString()]) }}" class="btn btn-outline btn-sm">{{ $date->copy()->addDay()->translatedFormat('d M') }} ›</a>@endif
    @if($summary['closed'])<span class="badge {{ Options::badge('closed') }} ml-2"><x-icon name="lock" class="w-3 h-3 mr-1" />Sudah tutup buku · {{ $summary['closed']->closer?->name }}</span>
    @else<span class="badge {{ Options::badge('open') }} ml-2">Belum tutup buku</span>@endif
    @if($summary['pending'])<span class="badge bg-amber-50 text-amber-700 ring-amber-200">{{ $summary['pending'] }} transaksi belum disetujui (tidak dihitung)</span>@endif
</div>
<div class="card overflow-hidden">
    <div class="card-header"><span class="card-title">Posisi per rekening</span></div>
    <div class="overflow-x-auto">
    <table class="table">
        <thead><tr><th>Rekening</th><th class="text-right">Saldo awal</th><th class="text-right">Masuk</th><th class="text-right">Keluar</th><th class="text-right">Pindah buku</th><th class="text-right">Saldo akhir</th></tr></thead>
        <tbody>
        @foreach($accounts as $a)
            <tr>
                <td><div class="font-medium text-navy-900">{{ $a->name }}</div><div class="text-xs text-slate-500">{{ Options::CASH_TYPE[$a->type] }}{{ $a->account_number ? ' · '.$a->account_number : '' }}</div></td>
                <td class="num">{{ Finance::num($a->open) }}</td>
                <td class="num amt-in">{{ $a->in ? Finance::num($a->in) : '–' }}</td>
                <td class="num amt-out">{{ $a->out ? Finance::num($a->out) : '–' }}</td>
                <td class="num text-sky-700">{{ $a->tin - $a->tout ? ($a->tin - $a->tout > 0 ? '+' : '−').Finance::num(abs($a->tin - $a->tout)) : '–' }}</td>
                <td class="num font-semibold text-navy-900">{{ Finance::num($a->close) }}</td>
            </tr>
        @endforeach
        </tbody>
        <tfoot><tr><td>Total</td><td class="num">{{ Finance::num($accounts->sum('open')) }}</td><td class="num">{{ Finance::num($accounts->sum('in')) }}</td><td class="num">{{ Finance::num($accounts->sum('out')) }}</td><td class="num">0</td><td class="num">{{ Finance::num($accounts->sum('close')) }}</td></tr></tfoot>
    </table>
    </div>
</div>
<div class="card overflow-hidden">
    <div class="card-header"><span class="card-title">Rincian transaksi disetujui</span><span class="text-xs text-slate-500">{{ $rows->count() }} transaksi</span></div>
    <div class="overflow-x-auto">
    <table class="table">
        <thead><tr><th>No. Bukti</th><th>Uraian</th><th>Akun</th><th>Rekening</th><th class="text-right">Masuk</th><th class="text-right">Keluar</th></tr></thead>
        <tbody>
        @forelse($rows as $r)
            <tr>
                <td><a href="{{ route('transactions.show', $r) }}" class="font-mono text-xs text-brand-600 hover:underline">{{ $r->number }}</a></td>
                <td>{{ $r->description }}<div class="text-xs text-slate-500">{{ $r->counterparty }}</div></td>
                <td class="text-xs">{{ $r->type === 'transfer' ? 'Pindah buku' : $r->account?->name }}</td>
                <td class="text-xs">{{ $r->cashAccount?->name }}{{ $r->type === 'transfer' ? ' → '.$r->toCashAccount?->name : '' }}</td>
                <td class="num amt-in">{{ $r->type === 'in' ? Finance::num($r->amount) : '' }}</td>
                <td class="num amt-out">{{ $r->type === 'out' ? Finance::num($r->amount) : '' }}</td>
            </tr>
        @empty
            <tr><td colspan="6" class="text-center py-8 text-slate-500">Tidak ada transaksi disetujui pada tanggal ini.</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
</div>
@endsection
