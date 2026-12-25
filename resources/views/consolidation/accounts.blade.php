@extends('layouts.app')
@section('title', 'Rekap per Akun')
@php use App\Support\Finance; @endphp
@section('subtitle')Penerimaan & pengeluaran per akun di setiap perusahaan · {{ $from->translatedFormat('d M Y') }} – {{ $to->translatedFormat('d M Y') }}@endsection
@section('content')
<div class="card card-body flex flex-wrap items-end gap-3">
    @include('reports._period')
    <a href="{{ route('consolidation.export', ['kind' => 'accounts', 'from' => $from->toDateString(), 'to' => $to->toDateString()]) }}" class="btn btn-outline btn-sm ml-auto mb-0.5"><x-icon name="download" class="w-4 h-4" /> Ekspor CSV</a>
</div>
<div class="card overflow-hidden">
    <div class="overflow-x-auto">
    <table class="table">
        <thead><tr><th>Akun</th>@foreach($companies as $c)<th class="text-right">{{ $c->shortName() }}</th>@endforeach<th class="text-right">Total Grup</th></tr></thead>
        @foreach(['income' => ['Penerimaan', 'amt-in'], 'expense' => ['Pengeluaran', 'amt-out']] as $type => [$label, $cls])
            @php $sub = collect($lines)->filter(fn ($l) => $l['account']->type === $type); @endphp
            <tbody>
                <tr class="bg-navy-50/50"><td colspan="{{ $companies->count() + 2 }}" class="font-semibold text-navy-900 text-xs uppercase tracking-wider">{{ $label }}</td></tr>
                @forelse($sub as $l)
                    <tr>
                        <td><div class="text-navy-900">{{ $l['account']->name }}</div><div class="text-[11px] text-slate-500">{{ $l['account']->code }}</div></td>
                        @foreach($companies as $c)<td class="num text-sm">{{ isset($l['values'][$c->id]) ? Finance::num($l['values'][$c->id]) : '–' }}</td>@endforeach
                        <td class="num font-semibold {{ $cls }}">{{ Finance::num($l['total']) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="{{ $companies->count() + 2 }}" class="text-center text-slate-500 py-6">Tidak ada data.</td></tr>
                @endforelse
                <tr class="font-semibold"><td class="text-navy-900">Total {{ strtolower($label) }}</td>@foreach($companies as $c)<td class="num">{{ Finance::num($sum[$type][$c->id] ?? 0) }}</td>@endforeach<td class="num {{ $cls }}">{{ Finance::num(array_sum($sum[$type])) }}</td></tr>
            </tbody>
        @endforeach
        <tfoot><tr><td>Arus kas bersih</td>@foreach($companies as $c)<td class="num">{{ Finance::num(($sum['income'][$c->id] ?? 0) - ($sum['expense'][$c->id] ?? 0)) }}</td>@endforeach<td class="num">{{ Finance::num(array_sum($sum['income']) - array_sum($sum['expense'])) }}</td></tr></tfoot>
    </table>
    </div>
</div>
@endsection
