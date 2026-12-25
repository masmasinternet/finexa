@extends('layouts.print', ['company' => $company])
@php use App\Support\Finance; @endphp
@section('title', 'Laporan Arus Kas '.$company->code)
@section('content')
<h1>LAPORAN ARUS KAS</h1>
<p style="text-align:center; margin: 0 0 14px; font-size: 10pt">{{ $company->name }}<br>Periode {{ $from->translatedFormat('d F Y') }} s/d {{ $to->translatedFormat('d F Y') }}</p>
<table class="tbl">
    <colgroup><col style="width: 18%"><col><col style="width: 26%"></colgroup>
    <tr><th colspan="2">Saldo awal kas & bank</th><td style="text-align:right">{{ Finance::rupiah($opening) }}</td></tr>
    @foreach(['income' => 'PENERIMAAN', 'expense' => 'PENGELUARAN'] as $type => $label)
        <tr><th colspan="3">{{ $label }}</th></tr>
        @foreach($lines[$type] as $l)
            <tr><td>{{ $l['account']->code }}</td><td>{{ $l['account']->name }}</td><td style="text-align:right">{{ Finance::num($l['total']) }}</td></tr>
        @endforeach
        <tr><td></td><td><b>Total {{ strtolower($label) }}</b></td><td style="text-align:right"><b>{{ Finance::rupiah($totals[$type]) }}</b></td></tr>
    @endforeach
    <tr><th colspan="2">Arus kas bersih</th><td style="text-align:right"><b>{{ Finance::rupiah($totals['income'] - $totals['expense']) }}</b></td></tr>
    <tr><th colspan="2">Saldo akhir kas & bank</th><td style="text-align:right"><b>{{ Finance::rupiah($closing) }}</b></td></tr>
</table>
<p style="margin-top: 14px; font-size: 9pt; color: #6b7280">Dicetak {{ now()->translatedFormat('d F Y H:i') }} oleh {{ auth()->user()->name }} · {{ \App\Support\AppInfo::NAME }}</p>
@endsection
