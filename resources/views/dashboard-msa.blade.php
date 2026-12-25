@extends('layouts.app')
@section('title', 'Beranda Management Satu Atap')
@section('subtitle')Rekap keuangan {{ $companies->count() }} perusahaan · {{ $today->translatedFormat('l, d F Y') }}@endsection
@php use App\Support\Finance; use App\Support\Options; use App\Support\Themes; @endphp
@section('actions')
    @if($canConsolidate)
        <a href="{{ route('consolidation.monthly') }}" class="btn btn-outline btn-sm"><x-icon name="table" class="w-4 h-4" /> Rekap Bulanan</a>
        <a href="{{ route('consolidation.export', ['kind' => 'daily']) }}" class="btn btn-outline btn-sm"><x-icon name="download" class="w-4 h-4" /> Unduh Rekap Hari Ini</a>
    @endif
@endsection
@section('content')
@php
    $tIn = $rows->sum('income'); $tOut = $rows->sum('expense');
    $closedCount = $rows->filter(fn ($r) => $r['closed'])->count();
    $mIn = collect($mtd)->sum('in'); $mOut = collect($mtd)->sum('out');
@endphp
<div class="grid grid-cols-1 lg:grid-cols-5 gap-4">
    <div class="fs-balance lg:col-span-2">
        <div class="flex items-center justify-between">
            <span class="text-[11px] font-bold uppercase tracking-[0.12em] text-white/75">Total saldo kas & bank grup</span>
            <x-icon name="layers" class="w-6 h-6 text-white/70" />
        </div>
        <div class="mt-3 text-[32px] lg:text-[36px] font-extrabold tracking-tight tabular-nums">{{ Finance::rupiah($balance) }}</div>
        <div class="mt-5 flex flex-wrap items-center gap-2 text-[11px] font-semibold">
            <span class="rounded-full bg-white/15 px-2.5 py-1">{{ $companies->count() }} perusahaan</span>
            <span class="inline-flex items-center gap-1 rounded-full bg-white/15 px-2.5 py-1"><x-icon name="lock" class="w-3 h-3" /> {{ $closedCount }}/{{ $companies->count() }} tutup buku hari ini</span>
        </div>
    </div>
    <div class="lg:col-span-3 grid grid-cols-2 gap-4">
        @foreach([['Masuk hari ini', $tIn, 'in', 'amt-in', 'bg-teal-50 text-teal-700'], ['Keluar hari ini', $tOut, 'out', 'amt-out', 'bg-orange-50 text-orange-700'], ['Masuk bulan ini', $mIn, 'in', 'text-slate-900', 'bg-slate-100 text-slate-600'], ['Keluar bulan ini', $mOut, 'out', 'text-slate-900', 'bg-slate-100 text-slate-600']] as [$lbl, $val, $ico, $cls, $chip])
            <div class="fs-stat flex items-center gap-3">
                <span class="grid place-items-center w-10 h-10 rounded-lg {{ $chip }}"><x-icon :name="$ico" class="w-5 h-5" /></span>
                <div class="min-w-0"><div class="text-[11.5px] font-medium text-slate-500">{{ $lbl }}</div><div class="text-base sm:text-lg font-extrabold tabular-nums whitespace-nowrap {{ $cls }}">{{ Finance::rupiah($val, true) }}</div></div>
            </div>
        @endforeach
    </div>
</div>

@include('partials.accounting-overview')

<div class="card">
    <div class="card-header"><span class="card-title">Kinerja per perusahaan · tahun berjalan</span><a href="{{ route('ledger.trial', ['entitas' => 'grup']) }}" class="text-xs text-brand-600 hover:underline">Neraca saldo gabungan</a></div>
    <div class="overflow-x-auto">
        <table class="table">
            <thead><tr><th>Perusahaan</th><th>Status pajak</th><th class="text-right">Pendapatan</th><th class="text-right">Beban</th><th class="text-right">Laba (rugi)</th><th class="text-right">Margin</th><th class="text-right">Total aset</th><th class="text-right">Liabilitas</th><th class="text-right">Ekuitas</th><th class="text-right">Kas & bank</th></tr></thead>
            <tbody>
                @foreach($perCompany as $p)
                    <tr>
                        <td class="font-semibold text-slate-800">{{ $p['company']->shortName() }}</td>
                        <td><span class="{{ $p['company']->is_pkp ? 'fx-pkp' : 'fx-nonpkp' }}">{{ $p['company']->is_pkp ? 'PKP' : 'Non-PKP' }}</span></td>
                        <td class="text-right tabular-nums">{{ Finance::rupiah($p['revenue'], true) }}</td>
                        <td class="text-right tabular-nums">{{ Finance::rupiah($p['expense'], true) }}</td>
                        <td class="text-right tabular-nums font-bold {{ $p['profit'] < 0 ? 'text-red-600' : 'text-slate-900' }}">{{ Finance::rupiah($p['profit'], true) }}</td>
                        <td class="text-right tabular-nums">{{ $p['margin'] === null ? '–' : number_format($p['margin'], 1, ',', '.').'%' }}</td>
                        <td class="text-right tabular-nums">{{ Finance::rupiah($p['assets'], true) }}</td>
                        <td class="text-right tabular-nums">{{ Finance::rupiah($p['liabilities'], true) }}</td>
                        <td class="text-right tabular-nums">{{ Finance::rupiah($p['equity'], true) }}</td>
                        <td class="text-right tabular-nums">{{ Finance::rupiah($p['cash'], true) }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot><tr>
                <td colspan="2">Total grup (sebelum eliminasi)</td>
                @foreach(['revenue', 'expense', 'profit'] as $k)<td class="text-right tabular-nums">{{ Finance::rupiah($perCompany->sum($k), true) }}</td>@endforeach
                <td class="text-right tabular-nums">{{ $acc['margin'] === null ? '–' : number_format($acc['margin'], 1, ',', '.').'%' }}</td>
                @foreach(['assets', 'liabilities', 'equity', 'cash'] as $k)<td class="text-right tabular-nums">{{ Finance::rupiah($perCompany->sum($k), true) }}</td>@endforeach
            </tr></tfoot>
        </table>
    </div>
</div>

<div class="fx-sec"><span class="fx-sec-title">Kas & bank hari ini</span><span class="fx-sec-sub">Per perusahaan</span></div>
<div class="grid sm:grid-cols-2 xl:grid-cols-4 gap-4">
    @foreach($rows as $r)
        @php $c = $r['company']; $sw = Themes::LIST[$c->themeKey()]['swatch']; @endphp
        <div class="dcard" style="--edge: linear-gradient(180deg, {{ $sw[0] }}, {{ $sw[1] }})">
            <div class="flex items-center gap-3">
                <img src="{{ $c->logoUrl() }}" alt="" class="h-8 w-20 object-contain object-left">
                @if($r['closed'])
                    <span class="badge {{ Options::badge('closed') }} ml-auto"><x-icon name="lock" class="w-3 h-3 mr-1" />Tutup buku</span>
                @else
                    <span class="badge {{ Options::badge('open') }} ml-auto">Belum tutup</span>
                @endif
            </div>
            <div>
                <div class="text-sm font-semibold text-navy-900">{{ $c->name }}</div>
                <div class="text-[11px] text-slate-500">Saldo kas & bank</div>
                <div class="text-xl font-bold text-navy-900 tabular-nums">{{ Finance::rupiah($r['balance']) }}</div>
            </div>
            <div class="grid grid-cols-2 gap-2 text-xs">
                <div class="rounded-xl bg-slate-50 px-3 py-2"><div class="text-slate-500">Masuk hari ini</div><div class="font-semibold amt-in tabular-nums">{{ Finance::rupiah($r['income'], true) }}</div></div>
                <div class="rounded-xl bg-slate-50 px-3 py-2"><div class="text-slate-500">Keluar hari ini</div><div class="font-semibold amt-out tabular-nums">{{ Finance::rupiah($r['expense'], true) }}</div></div>
            </div>
            <div class="flex items-center justify-between text-[11px] text-slate-500">
                <span>{{ $r['count'] }} transaksi{{ $r['pending'] ? ' · '.$r['pending'].' menunggu' : '' }}</span>
                <form method="POST" action="{{ route('company.switch') }}">@csrf<input type="hidden" name="company_id" value="{{ $c->id }}"><button class="text-brand-600 font-medium hover:underline">Buka data ›</button></form>
            </div>
        </div>
    @endforeach
</div>

<div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
    <div class="card xl:col-span-2">
        <div class="card-header"><span class="card-title">Arus kas grup 30 hari terakhir</span><span class="text-xs text-slate-500">Gabungan {{ $companies->count() }} perusahaan · transaksi disetujui</span></div>
        <div class="card-body"><x-flow-chart :series="$series" /></div>
    </div>
    <div class="card overflow-hidden">
        <div class="card-header"><span class="card-title">Bulan berjalan per perusahaan</span></div>
        <table class="table">
            <thead><tr><th>Perusahaan</th><th class="text-right">Masuk</th><th class="text-right">Keluar</th></tr></thead>
            <tbody>
            @foreach($companies as $c)
                <tr><td class="font-medium text-navy-900">{{ $c->shortName() }}</td><td class="num amt-in">{{ Finance::rupiah($mtd[$c->id]['in'], true) }}</td><td class="num amt-out">{{ Finance::rupiah($mtd[$c->id]['out'], true) }}</td></tr>
            @endforeach
            </tbody>
            <tfoot><tr><td>Total grup</td><td class="num">{{ Finance::rupiah($mIn, true) }}</td><td class="num">{{ Finance::rupiah($mOut, true) }}</td></tr></tfoot>
        </table>
    </div>
</div>
@endsection
