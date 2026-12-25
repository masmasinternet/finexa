@extends('layouts.app')
@section('title', 'Rekap Harian Grup')
@php use App\Support\Finance; use App\Support\Options; use App\Support\Themes; @endphp
@section('subtitle')Management Satu Atap · {{ $date->translatedFormat('l, d F Y') }}@endsection
@section('content')
<div class="flex flex-wrap items-center gap-2">
    <a href="{{ route('consolidation.daily', ['date' => $date->copy()->subDay()->toDateString()]) }}" class="btn btn-outline btn-sm">‹ {{ $date->copy()->subDay()->translatedFormat('d M') }}</a>
    <form method="GET"><input type="date" name="date" value="{{ $date->toDateString() }}" class="input py-1.5! text-sm" data-autosubmit></form>
    @if($date->lt(now()->startOfDay()))<a href="{{ route('consolidation.daily', ['date' => $date->copy()->addDay()->toDateString()]) }}" class="btn btn-outline btn-sm">{{ $date->copy()->addDay()->translatedFormat('d M') }} ›</a>@endif
    <span class="badge {{ $total['closed'] === $companies->count() ? Options::badge('closed') : Options::badge('open') }} ml-2"><x-icon name="lock" class="w-3 h-3 mr-1" /> {{ $total['closed'] }}/{{ $companies->count() }} sudah tutup buku</span>
    <a href="{{ route('consolidation.export', ['kind' => 'daily', 'date' => $date->toDateString()]) }}" class="btn btn-outline btn-sm ml-auto"><x-icon name="download" class="w-4 h-4" /> Ekspor CSV</a>
</div>

<div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
    <x-kpi label="Saldo awal grup" :value="Finance::rupiah($total['opening'])" icon="book" />
    <x-kpi label="Kas masuk grup" :value="Finance::rupiah($total['income'])" icon="in" edge="#0d9488" :hint="$total['count'].' transaksi disetujui'" />
    <x-kpi label="Kas keluar grup" :value="Finance::rupiah($total['expense'])" icon="out" edge="#ea580c" :hint="$total['pending'] ? $total['pending'].' transaksi belum disetujui' : 'Semua transaksi sudah diproses'" />
    <x-kpi label="Saldo akhir grup" :value="Finance::rupiah($total['closing'])" icon="layers" :hint="'Bersih '.Finance::rupiah($total['income'] - $total['expense'])" />
</div>

<div class="card overflow-hidden">
    <div class="card-header"><span class="card-title">Rekapitulasi per perusahaan</span><span class="text-xs text-slate-500">Hanya transaksi disetujui · pindah buku antar rekening tidak dihitung</span></div>
    <div class="overflow-x-auto">
    <table class="table">
        <thead><tr><th>Perusahaan</th><th class="text-right">Saldo awal</th><th class="text-right">Masuk</th><th class="text-right">Keluar</th><th class="text-right">Bersih</th><th class="text-right">Saldo akhir</th><th class="text-center">Trx</th><th>Tutup buku</th><th></th></tr></thead>
        <tbody>
        @foreach($rows as $r)
            @php $c = $r['company']; $sw = Themes::LIST[$c->themeKey()]['swatch']; @endphp
            <tr>
                <td><div class="flex items-center gap-2.5"><span class="w-1.5 h-8 rounded-full" style="background: linear-gradient({{ $sw[0] }}, {{ $sw[1] }})"></span><div><div class="font-medium text-navy-900">{{ $c->name }}</div><div class="text-[11px] text-slate-500">{{ $c->code }}</div></div></div></td>
                <td class="num">{{ Finance::num($r['opening']) }}</td>
                <td class="num amt-in">{{ Finance::num($r['income']) }}</td>
                <td class="num amt-out">{{ Finance::num($r['expense']) }}</td>
                <td class="num {{ $r['net'] < 0 ? 'text-red-600' : 'text-navy-900' }}">{{ $r['net'] < 0 ? '−' : '' }}{{ Finance::num(abs($r['net'])) }}</td>
                <td class="num font-semibold text-navy-900">{{ Finance::num($r['closing']) }}</td>
                <td class="text-center">{{ $r['count'] }}@if($r['pending'])<div class="text-[10.5px] text-amber-600">+{{ $r['pending'] }} menunggu</div>@endif</td>
                <td>@if($r['closed'])<span class="badge {{ Options::badge('closed') }}"><x-icon name="lock" class="w-3 h-3 mr-1" />{{ $r['closed']->created_at?->format('H:i') }}</span><div class="text-[10.5px] text-slate-500 mt-0.5">{{ $r['closed']->closer?->name }}</div>
                    @else<span class="badge {{ Options::badge('open') }}">Belum</span>@endif</td>
                <td class="text-right"><form method="POST" action="{{ route('company.switch') }}">@csrf<input type="hidden" name="company_id" value="{{ $c->id }}"><button class="btn btn-outline btn-sm">Buka</button></form></td>
            </tr>
        @endforeach
        </tbody>
        <tfoot><tr><td>TOTAL GRUP</td><td class="num">{{ Finance::num($total['opening']) }}</td><td class="num">{{ Finance::num($total['income']) }}</td><td class="num">{{ Finance::num($total['expense']) }}</td><td class="num">{{ Finance::num($total['income'] - $total['expense']) }}</td><td class="num">{{ Finance::num($total['closing']) }}</td><td class="text-center">{{ $total['count'] }}</td><td colspan="2"></td></tr></tfoot>
    </table>
    </div>
</div>

<div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
    <div class="card xl:col-span-2">
        <div class="card-header"><span class="card-title">Tren 14 hari grup</span></div>
        <div class="card-body"><x-flow-chart :series="$trend" :height="180" /></div>
    </div>
    <div class="card overflow-hidden">
        <div class="card-header"><span class="card-title">Transaksi terbesar hari ini</span></div>
        <div class="divide-y divide-slate-100">
            @forelse($latest as $t)
                <div class="px-6 py-3 flex items-center gap-3">
                    <span class="dot" style="background: {{ Options::tone($t->type) }}"></span>
                    <div class="min-w-0"><div class="text-sm text-navy-900 truncate">{{ $t->description }}</div><div class="text-[11px] text-slate-500">{{ $t->company->shortName() }} · {{ $t->account?->name }}</div></div>
                    <div class="ml-auto whitespace-nowrap text-sm font-semibold tabular-nums {{ $t->type === 'in' ? 'amt-in' : 'amt-out' }}">{{ $t->type === 'in' ? '+' : '−' }}{{ Finance::rupiah($t->amount, true) }}</div>
                </div>
            @empty
                <div class="px-6 py-8 text-sm text-slate-500">Belum ada transaksi disetujui.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection
