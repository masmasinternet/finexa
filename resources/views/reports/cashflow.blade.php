@extends('layouts.app')
@section('title', 'Arus Kas per Akun')
@php use App\Support\Finance; @endphp
@section('subtitle'){{ $company->name }} · {{ $from->translatedFormat('d M Y') }} – {{ $to->translatedFormat('d M Y') }}@endsection
@section('actions')
    <a href="{{ request()->fullUrlWithQuery(['print' => 1]) }}" class="btn btn-outline btn-sm"><x-icon name="printer" class="w-4 h-4" /> Cetak / PDF</a>
    <a href="{{ route('reports.cashflow.export', request()->query()) }}" class="btn btn-outline btn-sm"><x-icon name="download" class="w-4 h-4" /> Ekspor CSV</a>
@endsection
@section('content')
<div class="card card-body">@include('reports._period')</div>
@php $net = $totals['income'] - $totals['expense']; @endphp
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
    <x-kpi label="Saldo awal" :value="Finance::rupiah($opening)" icon="book" />
    <x-kpi label="Total penerimaan" :value="Finance::rupiah($totals['income'])" icon="in" edge="#0d9488" />
    <x-kpi label="Total pengeluaran" :value="Finance::rupiah($totals['expense'])" icon="out" edge="#ea580c" />
    <x-kpi label="Saldo akhir" :value="Finance::rupiah($closing)" icon="bank" :hint="'Arus kas bersih '.Finance::rupiah($net)" />
</div>
<div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
    @foreach(['income' => ['Penerimaan', '#0d9488', 'amt-in'], 'expense' => ['Pengeluaran', '#ea580c', 'amt-out']] as $type => [$label, $color, $cls])
        @php $tot = max(1, $totals[$type]); @endphp
        <div class="card overflow-hidden">
            <div class="card-header"><span class="card-title">{{ $label }}</span><span class="text-sm font-semibold tabular-nums {{ $cls }}">{{ Finance::rupiah($totals[$type]) }}</span></div>
            <table class="table">
                <thead><tr><th>Akun</th><th class="w-2/5">Porsi</th><th class="text-right">Jumlah</th></tr></thead>
                <tbody>
                @forelse($lines[$type] as $l)
                    <tr>
                        <td><div class="font-medium text-navy-900">{{ $l['account']->name }}</div><div class="text-xs text-slate-500">{{ $l['account']->code }} · {{ $l['account']->group }}</div></td>
                        <td><div class="flex items-center gap-2"><div class="h-2 flex-1 rounded-full bg-slate-100 overflow-hidden"><span class="block h-full rounded-full" style="width: {{ round($l['total'] / $tot * 100) }}%; background: {{ $color }}"></span></div><span class="text-[11px] text-slate-500 w-9 text-right">{{ round($l['total'] / $tot * 100) }}%</span></div></td>
                        <td class="num font-medium">{{ Finance::num($l['total']) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="text-center py-8 text-slate-500">Tidak ada {{ strtolower($label) }}.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    @endforeach
</div>
@endsection
