@extends('layouts.print', ['company' => $company])
@php use App\Support\Finance; use App\Support\Options; @endphp
@section('title', 'Laporan Kas Harian '.$company->code.' '.$date->format('Y-m-d'))
@section('content')
<h1>LAPORAN KAS HARIAN</h1>
<p style="text-align:center; margin: 0 0 14px; font-size: 10pt">{{ $company->name }}<br>{{ $date->translatedFormat('l, d F Y') }} · {{ $summary['closed'] ? 'Sudah tutup buku' : 'Belum tutup buku' }}</p>
<h2>A. Posisi Rekening</h2>
<table class="tbl">
    <colgroup><col style="width: 28%"><col><col><col><col><col></colgroup>
    <tr><th>Rekening</th><th>Saldo awal</th><th>Masuk</th><th>Keluar</th><th>Pindah buku</th><th>Saldo akhir</th></tr>
    @foreach($accounts as $a)
        <tr><td>{{ $a->name }}</td><td style="text-align:right">{{ Finance::num($a->open) }}</td><td style="text-align:right">{{ Finance::num($a->in) }}</td><td style="text-align:right">{{ Finance::num($a->out) }}</td><td style="text-align:right">{{ Finance::num($a->tin - $a->tout) }}</td><td style="text-align:right">{{ Finance::num($a->close) }}</td></tr>
    @endforeach
    <tr><th>Total</th><th style="text-align:right">{{ Finance::num($accounts->sum('open')) }}</th><th style="text-align:right">{{ Finance::num($accounts->sum('in')) }}</th><th style="text-align:right">{{ Finance::num($accounts->sum('out')) }}</th><th style="text-align:right">0</th><th style="text-align:right">{{ Finance::num($accounts->sum('close')) }}</th></tr>
</table>
<h2>B. Rincian Transaksi</h2>
<table class="tbl">
    <colgroup><col style="width: 22%"><col><col style="width: 16%"><col style="width: 16%"></colgroup>
    <tr><th>No. Bukti</th><th>Uraian</th><th>Masuk</th><th>Keluar</th></tr>
    @forelse($rows as $r)
        <tr><td>{{ $r->number }}</td><td>{{ $r->description }}{{ $r->type === 'transfer' ? ' ('.$r->cashAccount?->name.' → '.$r->toCashAccount?->name.')' : '' }}</td><td style="text-align:right">{{ $r->type === 'in' ? Finance::num($r->amount) : '' }}</td><td style="text-align:right">{{ $r->type === 'out' ? Finance::num($r->amount) : '' }}</td></tr>
    @empty
        <tr><td colspan="4" style="text-align:center">Tidak ada transaksi.</td></tr>
    @endforelse
</table>
<table class="tbl avoid-break" style="margin-top: 18px">
    <tr><th style="text-align:center">Disiapkan oleh</th><th style="text-align:center">Diperiksa oleh</th></tr>
    <tr><td style="height: 70px"></td><td></td></tr>
    <tr><td style="text-align:center">{{ auth()->user()->name }}</td><td style="text-align:center">{{ $summary['closed']?->closer?->name }}</td></tr>
</table>
@endsection
