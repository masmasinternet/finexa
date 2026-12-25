@extends('layouts.print', ['company' => $t->company])
@php use App\Support\Finance; use App\Support\Options; @endphp
@section('title', 'Bukti '.$t->number)
@section('content')
<h1>BUKTI {{ strtoupper(Options::TX_TYPE[$t->type]) }}</h1>
<p style="text-align:center; margin: 0 0 14px; font-size: 10pt">No. {{ $t->number }}</p>
<table class="tbl">
    <colgroup><col style="width: 34%"><col></colgroup>
    <tr><th>Tanggal</th><td>{{ $t->date->translatedFormat('d F Y') }}</td></tr>
    @if($t->type === 'transfer')
        <tr><th>Dari rekening</th><td>{{ $t->cashAccount?->label() }}</td></tr>
        <tr><th>Ke rekening</th><td>{{ $t->toCashAccount?->label() }}</td></tr>
    @else
        <tr><th>{{ $t->type === 'in' ? 'Diterima dari' : 'Dibayar kepada' }}</th><td>{{ $t->counterparty ?: '—' }}</td></tr>
        <tr><th>{{ $t->type === 'in' ? 'Diterima di rekening' : 'Dibayar dari rekening' }}</th><td>{{ $t->cashAccount?->label() }}</td></tr>
        <tr><th>Akun</th><td>{{ $t->account?->label() }}</td></tr>
    @endif
    <tr><th>Uraian</th><td>{{ $t->description }}</td></tr>
    <tr><th>Referensi</th><td>{{ $t->reference ?: '—' }}{{ $t->payment_method ? ' · '.Options::PAYMENT_METHOD[$t->payment_method] : '' }}</td></tr>
    <tr><th>Jumlah</th><td><b style="font-size: 13pt">{{ Finance::rupiah($t->amount) }}</b></td></tr>
    <tr><th>Status</th><td>{{ Options::TX_STATUS[$t->status] }}</td></tr>
</table>
<table class="tbl avoid-break" style="margin-top: 18px; text-align: center">
    <tr><th style="text-align:center">Dibuat oleh</th><th style="text-align:center">Disetujui oleh</th><th style="text-align:center">{{ $t->type === 'in' ? 'Penyetor' : 'Penerima' }}</th></tr>
    <tr><td style="height: 70px"></td><td></td><td></td></tr>
    <tr><td style="text-align:center">{{ $t->creator?->name }}</td><td style="text-align:center">{{ $t->approver?->name }}</td><td style="text-align:center">{{ $t->counterparty }}</td></tr>
</table>
@endsection
