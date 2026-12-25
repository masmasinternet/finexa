@extends('layouts.app')
@section('title', $multi ? 'Neraca Saldo Gabungan' : 'Neraca Saldo')
@php use App\Support\Finance; use App\Support\Coa; $sgn = fn ($a, $v) => $a->normal === 'debit' ? $v : -$v; @endphp
@section('subtitle'){{ $multi ? 'Saldo akhir tiap PT berdampingan + total grup (belum dieliminasi antar-PT — eliminasi di Tahap 2).' : 'Saldo awal, mutasi debit/kredit, dan saldo akhir setiap akun. Akun induk = jumlah akun di bawahnya.' }}@endsection
@section('actions')
    <a href="{{ route('ledger.trial', array_merge(request()->query(), ['format' => 'csv'])) }}" class="btn btn-outline btn-sm"><x-icon name="download" class="w-4 h-4" /> Ekspor CSV</a>
@endsection
@section('content')
<form method="GET" class="card card-body grid grid-cols-2 md:grid-cols-6 gap-3 items-end">
    <div><label class="label">Dari</label><input type="date" name="from" value="{{ $from }}" class="input"></div>
    <div><label class="label">Sampai</label><input type="date" name="to" value="{{ $to }}" class="input"></div>
    @if($allCompanies->isNotEmpty())
        <div><label class="label">Perusahaan</label><select name="company" class="input"><option value="">Semua PT (berdampingan)</option>@foreach($allCompanies as $c)<option value="{{ $c->id }}" @selected(request('company') === $c->id)>{{ $c->shortName() }}</option>@endforeach</select></div>
    @endif
    <label class="flex items-center gap-2 text-sm pb-2.5"><input type="checkbox" name="nol" value="1" @checked($showZero)> Tampilkan akun bersaldo nol</label>
    <div><button class="btn btn-navy btn-sm"><x-icon name="search" class="w-4 h-4" /> Tampilkan</button></div>
</form>

@php $balanced = abs($totals['debit'] - $totals['credit']) < 0.01 && abs($totals['close_d'] - $totals['close_c']) < 0.01; @endphp
<div class="fs-note {{ $balanced ? 'fs-note-ok' : 'fs-note-err' }}">
    <x-icon name="{{ $balanced ? 'check' : 'alert' }}" class="w-4 h-4 shrink-0 mt-0.5" />
    <span>{{ $balanced ? 'Seimbang.' : 'Tidak seimbang — periksa jurnal.' }} Mutasi debit {{ Finance::rupiah($totals['debit']) }} = kredit {{ Finance::rupiah($totals['credit']) }} · saldo akhir debit {{ Finance::rupiah($totals['close_d']) }} = kredit {{ Finance::rupiah($totals['close_c']) }}.</span>
</div>

<div class="card overflow-hidden">
    <div class="overflow-x-auto">
        <table class="table">
            <thead>
                <tr>
                    <th>Akun</th>
                    @if($multi)
                        @foreach($companies as $c)<th class="text-right">{{ $c->shortName() }}</th>@endforeach
                        <th class="text-right">Total grup</th>
                    @else
                        <th class="text-right">Saldo awal</th><th class="text-right">Debit</th><th class="text-right">Kredit</th><th class="text-right">Saldo akhir</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @php $lastType = null; @endphp
                @foreach($rows as $r)
                    @php $a = $r['account']; @endphp
                    <tr class="{{ $a->is_header ? 'fx-tree-h' : '' }}">
                        <td class="whitespace-nowrap" style="padding-left: {{ 1.25 + $r['depth'] * 1.1 }}rem">
                            @if($a->is_header)
                                <span class="font-semibold">{{ $a->code }} · {{ $a->name }}</span>
                            @else
                                <a href="{{ route('ledger.book', array_filter(['account' => $a->id, 'from' => $from, 'to' => $to, 'company' => request('company')])) }}" class="hover:underline"><span class="text-slate-500">{{ $a->code }}</span> {{ $a->name }}</a>
                            @endif
                        </td>
                        @if($multi)
                            @foreach($companies as $c)<td class="num">{{ Finance::num($sgn($a, $r['per'][$c->id]['close'])) }}</td>@endforeach
                            <td class="num font-semibold">{{ Finance::num($sgn($a, $r['total']['close'])) }}</td>
                        @else
                            <td class="num">{{ Finance::num($sgn($a, $r['total']['open'])) }}</td>
                            <td class="num">{{ Finance::num($r['total']['debit']) }}</td>
                            <td class="num">{{ Finance::num($r['total']['credit']) }}</td>
                            <td class="num font-semibold">{{ Finance::num($sgn($a, $r['total']['close'])) }}</td>
                        @endif
                    </tr>
                @endforeach
                @if(! $rows)
                    <tr><td colspan="{{ $multi ? $companies->count() + 2 : 5 }}" class="text-center text-slate-500 py-10">Belum ada saldo pada rentang ini.</td></tr>
                @endif
            </tbody>
            @unless($multi)
                <tfoot><tr><td>Jumlah (akun rincian)</td><td class="num"></td><td class="num">{{ Finance::num($totals['debit']) }}</td><td class="num">{{ Finance::num($totals['credit']) }}</td><td class="num"></td></tr></tfoot>
            @endunless
        </table>
    </div>
</div>
<p class="text-xs text-slate-500">Angka ditampilkan menurut saldo normal akun (aset & beban: debit positif; liabilitas, ekuitas & pendapatan: kredit positif). Pendapatan & beban dihitung dari awal tahun buku.</p>
@endsection
