@extends('layouts.app')
@section('title', 'Saldo Kas & Bank Grup')
@php use App\Support\Finance; use App\Support\Options; @endphp
@section('subtitle')Posisi saldo setiap rekening per {{ $date->translatedFormat('d F Y') }}@endsection
@section('content')
<div class="flex flex-wrap items-center gap-3">
    <form method="GET"><input type="date" name="date" value="{{ $date->toDateString() }}" class="input py-1.5! text-sm" data-autosubmit></form>
    @php $grand = $accounts->flatten()->sum('bal'); @endphp
    <div class="ml-auto text-sm text-slate-500">Total grup <b class="text-lg text-navy-900 tabular-nums ml-1">{{ Finance::rupiah($grand) }}</b></div>
</div>
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    @foreach($companies as $c)
        @php $list = $accounts[$c->id] ?? collect(); @endphp
        <div class="card overflow-hidden">
            <div class="card-header"><span class="card-title">{{ $c->name }}</span><span class="font-semibold tabular-nums text-navy-900">{{ Finance::rupiah($list->sum('bal')) }}</span></div>
            <table class="table">
                <tbody>
                @forelse($list as $a)
                    <tr>
                        <td><div class="font-medium text-navy-900">{{ $a->name }}</div><div class="text-[11px] text-slate-500">{{ Options::CASH_TYPE[$a->type] }}{{ $a->account_number ? ' · '.$a->account_number : '' }}</div></td>
                        <td class="num font-medium {{ $a->bal < 0 ? 'text-red-600' : 'text-navy-900' }}">{{ Finance::num($a->bal) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="2" class="text-center py-6 text-slate-500">Belum ada rekening.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    @endforeach
</div>
@endsection
