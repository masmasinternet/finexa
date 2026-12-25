@extends('layouts.app')
@section('title', $holding ? 'Status Tutup Buku Grup' : 'Tutup Buku Bulanan')
@php use App\Support\Access; use App\Support\Finance; use App\Models\FiscalPeriod; $months = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des']; @endphp
@section('subtitle'){{ $holding ? 'Bulan yang sudah ditutup di setiap PT. Konsolidasi sebaiknya dibuat setelah semua PT menutup bulannya.' : 'Setelah ditutup, transaksi kas & jurnal bulan tsb terkunci. Dikunci final = tidak bisa dibuka kecuali Super Admin.' }}@endsection
@section('actions')
    <div class="seg">
        <a href="{{ route('periods.index', ['year' => $year - 1]) }}">← {{ $year - 1 }}</a>
        <a class="active">{{ $year }}</a>
        <a href="{{ route('periods.index', ['year' => $year + 1]) }}">{{ $year + 1 }} →</a>
    </div>
@endsection
@section('content')
<div class="card overflow-hidden">
    <div class="overflow-x-auto">
        <table class="table">
            <thead><tr><th>Perusahaan</th>@foreach($months as $m)<th class="text-center px-1!">{{ $m }}</th>@endforeach</tr></thead>
            <tbody>
                @foreach($companies as $c)
                    <tr>
                        <td class="whitespace-nowrap font-semibold">{{ $c->shortName() }} <span class="{{ $c->is_pkp ? 'fx-pkp' : 'fx-nonpkp' }}">{{ $c->is_pkp ? 'PKP' : 'Non' }}</span></td>
                        @foreach($grid[$c->id] as $m => $st)
                            <td class="px-1!"><div class="fx-month fx-month-{{ $st }}" title="{{ FiscalPeriod::STATUS[$st] }}">{{ $st === 'open' ? '·' : ($st === 'locked' ? '🔒' : '✓') }}</div></td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="px-5 py-3 border-t border-slate-100 flex flex-wrap gap-4 text-xs text-slate-500">
        <span class="flex items-center gap-1.5"><span class="fx-month fx-month-open w-6 h-5">·</span> Terbuka</span>
        <span class="flex items-center gap-1.5"><span class="fx-month fx-month-closed w-6 h-5">✓</span> Ditutup</span>
        <span class="flex items-center gap-1.5"><span class="fx-month fx-month-locked w-6 h-5">🔒</span> Dikunci final</span>
    </div>
</div>

@unless($holding)
<div class="card overflow-hidden">
    <div class="card-header"><span class="card-title">Daftar periode {{ $year }}</span></div>
    <div class="overflow-x-auto">
        <table class="table">
            <thead><tr><th>Bulan</th><th>Status</th><th class="text-right">Draf jurnal</th><th class="text-right">Transaksi pending</th><th class="text-right">Mutasi debit</th><th class="text-right">Mutasi kredit</th><th>Ditutup oleh</th><th class="text-right">Aksi</th></tr></thead>
            <tbody>
                @foreach(array_reverse($checks, true) as $m => $chk)
                    @php $st = $grid[Access::companyId()][$m]; $p = $periods[$m] ?? null; $ready = ! $chk['drafts'] && ! $chk['pending']; @endphp
                    <tr>
                        <td class="font-semibold whitespace-nowrap">{{ \Illuminate\Support\Carbon::create($year, $m, 1)->translatedFormat('F Y') }}</td>
                        <td><span class="fx-status fx-st-{{ $st }}">{{ FiscalPeriod::STATUS[$st] }}</span></td>
                        <td class="num {{ $chk['drafts'] ? 'text-amber-700 font-semibold' : '' }}">{{ $chk['drafts'] }}</td>
                        <td class="num {{ $chk['pending'] ? 'text-amber-700 font-semibold' : '' }}">{{ $chk['pending'] }}</td>
                        <td class="num">{{ Finance::num($chk['debit']) }}</td>
                        <td class="num">{{ Finance::num($chk['credit']) }}</td>
                        <td class="text-xs text-slate-500">{{ $p?->closer?->name }}{{ $p?->closed_at ? ' · '.$p->closed_at->format('d/m/Y H:i') : '' }}</td>
                        <td class="text-right whitespace-nowrap">
                            <form method="POST" action="{{ route('periods.update') }}" class="inline-flex gap-1.5">@csrf
                                <input type="hidden" name="year" value="{{ $year }}"><input type="hidden" name="month" value="{{ $m }}">
                                @if($st === 'open' && Access::canClosePeriod())
                                    <button name="action" value="close" class="btn btn-primary btn-sm" @disabled(! $ready) title="{{ $ready ? 'Tutup buku bulan ini' : 'Selesaikan draf & transaksi pending dulu' }}"><x-icon name="lock" class="w-3.5 h-3.5" /> Tutup</button>
                                @endif
                                @if($st === 'closed' && Access::canReopenPeriod())
                                    <button name="action" value="lock" class="btn btn-outline btn-sm" data-confirm="Kunci final? Setelah dikunci hanya Super Admin yang bisa membuka.">Kunci final</button>
                                @endif
                                @if($st !== 'open' && Access::canReopenPeriod() && ($st !== 'locked' || auth()->user()->isSuperAdmin()))
                                    <button name="action" value="reopen" class="btn btn-danger btn-sm" data-confirm="Buka kembali periode ini untuk koreksi?"><x-icon name="unlock" class="w-3.5 h-3.5" /> Buka</button>
                                @endif
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endunless
@endsection
