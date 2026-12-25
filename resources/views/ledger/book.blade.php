@extends('layouts.app')
@section('title', 'Buku Besar')
@php use App\Support\Finance; use App\Support\Coa; use App\Models\Journal; $grouped = $accounts->groupBy('type'); @endphp
@section('subtitle')Mutasi satu akun dengan saldo berjalan. Hanya jurnal yang sudah diposting.@endsection
@section('content')
<form method="GET" class="card card-body grid grid-cols-2 md:grid-cols-6 gap-3 items-end">
    <div class="col-span-2 md:col-span-3"><label class="label">Akun</label>
        <select name="account" class="input" data-autosubmit>
            @foreach(Coa::TYPES as $t => $tl)
                @continue(! isset($grouped[$t]))
                <optgroup label="{{ $tl }}">
                    @foreach($grouped[$t] as $a)<option value="{{ $a->id }}" @disabled($a->is_header) @selected($account?->id === $a->id)>{{ $a->code }} · {{ $a->name }}</option>@endforeach
                </optgroup>
            @endforeach
        </select>
    </div>
    <div><label class="label">Dari</label><input type="date" name="from" value="{{ $from }}" class="input"></div>
    <div><label class="label">Sampai</label><input type="date" name="to" value="{{ $to }}" class="input"></div>
    @if($companies->isNotEmpty())
        <div><label class="label">Perusahaan</label><select name="company" class="input"><option value="">Semua PT</option>@foreach($companies as $c)<option value="{{ $c->id }}" @selected(request('company') === $c->id)>{{ $c->shortName() }}</option>@endforeach</select></div>
    @endif
    <div class="{{ $companies->isNotEmpty() ? 'col-span-2 md:col-span-6 flex justify-end' : '' }}"><button class="btn btn-navy btn-sm"><x-icon name="search" class="w-4 h-4" /> Tampilkan</button></div>
</form>

@if($data)
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="kpi" style="--edge:#94a3b8"><div class="text-xs text-slate-500">Saldo awal</div><div class="text-lg font-bold tabular-nums">{{ Finance::rupiah($data['open']) }}</div></div>
        <div class="kpi" style="--edge:#0d9488"><div class="text-xs text-slate-500">Debit</div><div class="text-lg font-bold tabular-nums">{{ Finance::rupiah($data['debit']) }}</div></div>
        <div class="kpi" style="--edge:#ea580c"><div class="text-xs text-slate-500">Kredit</div><div class="text-lg font-bold tabular-nums">{{ Finance::rupiah($data['credit']) }}</div></div>
        <div class="kpi" style="--edge:var(--color-brand-500)"><div class="text-xs text-slate-500">Saldo akhir ({{ $account->normal === 'debit' ? 'normal debit' : 'normal kredit' }})</div><div class="text-lg font-bold tabular-nums">{{ Finance::rupiah($data['close']) }}</div></div>
    </div>
    <div class="card overflow-hidden">
        <div class="card-header"><span class="card-title">{{ $account->code }} · {{ $account->name }}</span><span class="text-xs text-slate-500">{{ Coa::TYPES[$account->type] }} · {{ $data['rows']->count() }} baris</span></div>
        <div class="overflow-x-auto">
            <table class="table">
                <thead><tr><th>Tanggal</th><th>No. Jurnal</th>@if($multi)<th>PT</th>@endif<th>Keterangan</th><th class="text-right">Debit</th><th class="text-right">Kredit</th><th class="text-right">Saldo</th></tr></thead>
                <tbody>
                    <tr class="fx-tree-h"><td colspan="{{ $multi ? 6 : 5 }}">Saldo awal per {{ \Illuminate\Support\Carbon::parse($from)->format('d/m/Y') }}</td><td class="num">{{ Finance::num($data['open']) }}</td></tr>
                    @forelse($data['rows'] as $r)
                        @php $l = $r['line']; @endphp
                        <tr>
                            <td class="whitespace-nowrap">{{ $l->journal->date->format('d/m/Y') }}</td>
                            <td class="whitespace-nowrap"><a href="{{ route('journals.show', $l->journal) }}" class="font-semibold hover:underline">{{ $l->journal->number }}</a> <span class="fx-src fx-src-{{ $l->journal->source }}">{{ Journal::PREFIX[$l->journal->source] }}</span></td>
                            @if($multi)<td class="whitespace-nowrap">{{ \App\Models\Company::find($l->company_id)?->shortName() }}</td>@endif
                            <td class="max-w-md">{{ $l->description ?: $l->journal->memo }}@if($l->partner)<span class="text-xs text-slate-500"> ↔ {{ $l->partner->shortName() }}</span>@endif</td>
                            <td class="num">{{ (float) $l->debit ? Finance::num($l->debit) : '' }}</td>
                            <td class="num">{{ (float) $l->credit ? Finance::num($l->credit) : '' }}</td>
                            <td class="num font-semibold">{{ Finance::num($r['balance']) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-slate-500 py-8">Tidak ada mutasi pada rentang ini.</td></tr>
                    @endforelse
                </tbody>
                <tfoot><tr><td colspan="{{ $multi ? 4 : 3 }}">Jumlah</td><td class="num">{{ Finance::num($data['debit']) }}</td><td class="num">{{ Finance::num($data['credit']) }}</td><td class="num">{{ Finance::num($data['close']) }}</td></tr></tfoot>
            </table>
        </div>
    </div>
@else
    <div class="fs-note">Pilih akun rincian (bukan akun induk) untuk melihat buku besarnya.</div>
@endif
@endsection
