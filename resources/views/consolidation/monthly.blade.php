@extends('layouts.app')
@section('title', 'Rekap Bulanan Grup')
@php use App\Support\Finance; use App\Support\Options; @endphp
@section('subtitle')Kas masuk & keluar harian setiap perusahaan · {{ $month->translatedFormat('F Y') }}@endsection
@section('content')
<div class="flex flex-wrap items-center gap-2">
    <a href="{{ route('consolidation.monthly', ['month' => $month->copy()->subMonthNoOverflow()->format('Y-m')]) }}" class="btn btn-outline btn-sm">‹</a>
    <form method="GET"><input type="month" name="month" value="{{ $month->format('Y-m') }}" class="input py-1.5! text-sm" data-autosubmit></form>
    <a href="{{ route('consolidation.monthly', ['month' => $month->copy()->addMonthNoOverflow()->format('Y-m')]) }}" class="btn btn-outline btn-sm">›</a>
    <span class="text-xs text-slate-500 ml-2 inline-flex items-center gap-1"><x-icon name="lock" class="w-3.5 h-3.5 text-emerald-600" /> = perusahaan sudah tutup buku tanggal tsb</span>
    <a href="{{ route('consolidation.export', ['kind' => 'monthly', 'month' => $month->format('Y-m')]) }}" class="btn btn-outline btn-sm ml-auto"><x-icon name="download" class="w-4 h-4" /> Ekspor CSV</a>
</div>

<div class="grid sm:grid-cols-2 xl:grid-cols-4 gap-4">
    @foreach($companies as $c)
        @php $t = $totals[$c->id]; @endphp
        <x-kpi :label="$c->name" :value="Finance::rupiah($t['in'] - $t['out'], true)" icon="building" :hint="'Masuk '.Finance::rupiah($t['in'], true).' · Keluar '.Finance::rupiah($t['out'], true)" />
    @endforeach
</div>

<div class="card overflow-hidden">
    <div class="overflow-x-auto max-h-[70vh]">
    <table class="table">
        <thead class="sticky top-0 z-10"><tr>
            <th rowspan="2" class="align-bottom">Tanggal</th>
            @foreach($companies as $c)<th colspan="2" class="text-center border-l border-navy-100">{{ $c->shortName() }}</th>@endforeach
            <th colspan="3" class="text-center border-l border-navy-100">Total Grup</th>
        </tr><tr>
            @foreach($companies as $c)<th class="text-right border-l border-navy-100">Masuk</th><th class="text-right">Keluar</th>@endforeach
            <th class="text-right border-l border-navy-100">Masuk</th><th class="text-right">Keluar</th><th class="text-right">Bersih</th>
        </tr></thead>
        <tbody>
        @foreach($matrix as $d => $r)
            @php $dt = \Illuminate\Support\Carbon::parse($d); $future = $dt->isFuture(); @endphp
            <tr class="{{ $dt->isWeekend() ? 'bg-slate-50/60' : '' }} {{ $future ? 'opacity-40' : '' }}">
                <td class="whitespace-nowrap"><a href="{{ route('consolidation.daily', ['date' => $d]) }}" class="hover:underline {{ $dt->isToday() ? 'font-semibold text-brand-600' : 'text-navy-900' }}">{{ $dt->translatedFormat('D d') }}</a></td>
                @foreach($companies as $c)
                    @php $isClosed = in_array($c->id, $closed[$d] ?? []); @endphp
                    <td class="num text-xs amt-in border-l border-slate-100">@if($isClosed)<x-icon name="lock" class="w-3 h-3 inline text-emerald-600 mr-1" />@endif{{ $r[$c->id]['in'] ? Finance::num($r[$c->id]['in']) : '–' }}</td>
                    <td class="num text-xs amt-out">{{ $r[$c->id]['out'] ? Finance::num($r[$c->id]['out']) : '–' }}</td>
                @endforeach
                <td class="num text-xs font-medium border-l border-slate-100">{{ Finance::num($r['in']) }}</td>
                <td class="num text-xs font-medium">{{ Finance::num($r['out']) }}</td>
                <td class="num text-xs font-semibold {{ $r['in'] - $r['out'] < 0 ? 'text-red-600' : 'text-navy-900' }}">{{ Finance::num($r['in'] - $r['out']) }}</td>
            </tr>
        @endforeach
        </tbody>
        <tfoot><tr>
            <td>Total</td>
            @foreach($companies as $c)<td class="num text-xs border-l border-slate-100">{{ Finance::num($totals[$c->id]['in']) }}</td><td class="num text-xs">{{ Finance::num($totals[$c->id]['out']) }}</td>@endforeach
            @php $ti = collect($totals)->sum('in'); $to = collect($totals)->sum('out'); @endphp
            <td class="num text-xs border-l border-slate-100">{{ Finance::num($ti) }}</td><td class="num text-xs">{{ Finance::num($to) }}</td><td class="num text-xs">{{ Finance::num($ti - $to) }}</td>
        </tr></tfoot>
    </table>
    </div>
</div>
@endsection
