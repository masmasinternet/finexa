@extends('layouts.app')
@section('title', 'Jurnal')
@php use App\Support\Finance; use App\Support\Access; use App\Models\Journal; @endphp
@section('subtitle')Semua jurnal: manual (JU), otomatis dari transaksi kas (J…), dan saldo awal (SA). Hanya yang <b>Diposting</b> masuk buku besar.@endsection
@section('actions')
    @if(Access::canCreateJournal())
        <a href="{{ route('journals.create') }}" class="btn btn-primary btn-sm"><x-icon name="plus" class="w-4 h-4" /> Jurnal Umum Baru</a>
    @endif
@endsection
@section('content')
<div class="flex flex-wrap items-center gap-2">
    @php $tab = fn ($s) => route('journals.index', array_merge(request()->except('page', 'status'), $s ? ['status' => $s] : [])); @endphp
    <div class="seg">
        <a href="{{ $tab(null) }}" class="{{ ! request('status') ? 'active' : '' }}">Semua <span class="opacity-60">{{ $counts->sum() }}</span></a>
        @foreach(Journal::STATUS as $k => $v)
            <a href="{{ $tab($k) }}" class="{{ request('status') === $k ? 'active' : '' }}">{{ $v }} <span class="opacity-60">{{ $counts[$k] ?? 0 }}</span></a>
        @endforeach
    </div>
</div>
<form method="GET" class="card card-body grid grid-cols-2 md:grid-cols-6 gap-3 items-end">
    <input type="hidden" name="status" value="{{ request('status') }}">
    <div class="col-span-2"><label class="label">Cari</label><input name="q" value="{{ request('q') }}" class="input" placeholder="No. jurnal atau keterangan"></div>
    <div><label class="label">Dari</label><input type="date" name="from" value="{{ $from }}" class="input"></div>
    <div><label class="label">Sampai</label><input type="date" name="to" value="{{ $to }}" class="input"></div>
    <div><label class="label">Sumber</label><select name="source" class="input"><option value="">Semua</option>@foreach(Journal::SOURCE as $k => $v)<option value="{{ $k }}" @selected(request('source') === $k)>{{ $v }}</option>@endforeach</select></div>
    @if($companies->isNotEmpty())
        <div><label class="label">Perusahaan</label><select name="company" class="input"><option value="">Semua PT</option>@foreach($companies as $c)<option value="{{ $c->id }}" @selected(request('company') === $c->id)>{{ $c->shortName() }}</option>@endforeach</select></div>
    @else
        <div class="flex gap-2"><button class="btn btn-navy btn-sm flex-1"><x-icon name="search" class="w-4 h-4" /> Terapkan</button></div>
    @endif
    @if($companies->isNotEmpty())<div class="col-span-2 md:col-span-6 flex justify-end"><button class="btn btn-navy btn-sm"><x-icon name="search" class="w-4 h-4" /> Terapkan</button></div>@endif
</form>
<div class="card overflow-hidden">
    <div class="overflow-x-auto">
        <table class="table">
            <thead><tr><th>Tanggal</th><th>No. Jurnal</th>@if($companies->isNotEmpty())<th>PT</th>@endif<th>Keterangan</th><th>Sumber</th><th class="text-right">Total</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @forelse($journals as $j)
                    <tr>
                        <td class="whitespace-nowrap">{{ $j->date->format('d/m/Y') }}</td>
                        <td class="whitespace-nowrap font-semibold text-slate-800"><a href="{{ route('journals.show', $j) }}" class="hover:underline">{{ $j->number }}</a></td>
                        @if($companies->isNotEmpty())<td class="whitespace-nowrap">{{ $j->company->shortName() }}</td>@endif
                        <td class="max-w-md truncate">{{ $j->memo }}</td>
                        <td><span class="fx-src fx-src-{{ $j->source }}">{{ Journal::SOURCE[$j->source] }}</span></td>
                        <td class="num">{{ Finance::num($j->total) }}</td>
                        <td><span class="fx-status fx-st-{{ $j->status }}">{{ Journal::STATUS[$j->status] }}</span></td>
                        <td class="text-right"><a href="{{ route('journals.show', $j) }}" class="btn btn-outline btn-sm">Buka</a></td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-slate-500 py-10">Belum ada jurnal pada rentang ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($journals->hasPages())<div class="px-5 py-3 border-t border-slate-100">{{ $journals->links() }}</div>@endif
</div>
@endsection
