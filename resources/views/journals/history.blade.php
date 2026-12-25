@extends('layouts.app')
@section('title', 'Riwayat Jurnal')
@php use App\Models\JournalHistory; use App\Support\Finance; @endphp
@section('subtitle')Jejak audit: setiap jurnal dibuat, diubah, diposting, atau dibatalkan tercatat di sini dan tidak bisa dihapus dari aplikasi.@endsection
@section('content')
<form method="GET" class="card card-body grid grid-cols-2 md:grid-cols-5 gap-3 items-end">
    <div><label class="label">Dari</label><input type="date" name="from" value="{{ $from }}" class="input"></div>
    <div><label class="label">Sampai</label><input type="date" name="to" value="{{ $to }}" class="input"></div>
    <div><label class="label">Aksi</label><select name="action" class="input"><option value="">Semua</option>@foreach(JournalHistory::ACTION as $k => $v)<option value="{{ $k }}" @selected(request('action') === $k)>{{ $v }}</option>@endforeach</select></div>
    <div><button class="btn btn-navy btn-sm"><x-icon name="search" class="w-4 h-4" /> Terapkan</button></div>
</form>
<div class="card overflow-hidden">
    <div class="overflow-x-auto">
        <table class="table">
            <thead><tr><th>Waktu</th><th>Jurnal</th><th>Aksi</th><th>Oleh</th><th class="text-right">Nilai</th><th>Catatan</th></tr></thead>
            <tbody>
                @forelse($items as $h)
                    @php $snap = $h->snapshot ?? []; $tot = collect($snap['lines'] ?? [])->sum('debit'); @endphp
                    <tr>
                        <td class="whitespace-nowrap">{{ $h->created_at->format('d/m/Y H:i') }}</td>
                        <td class="whitespace-nowrap font-semibold">@if($h->journal)<a href="{{ route('journals.show', $h->journal) }}" class="hover:underline">{{ $h->journal->number }}</a>@else — @endif</td>
                        <td><span class="fx-status {{ ['created' => 'fx-st-draft', 'updated' => 'fx-st-draft', 'posted' => 'fx-st-posted', 'voided' => 'fx-st-void'][$h->action] ?? '' }}">{{ JournalHistory::ACTION[$h->action] ?? $h->action }}</span></td>
                        <td>{{ $h->user?->name ?? 'Sistem' }}</td>
                        <td class="num">{{ Finance::num($tot) }}</td>
                        <td class="text-slate-600 max-w-sm">{{ $h->note }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-slate-500 py-10">Belum ada riwayat pada rentang ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($items->hasPages())<div class="px-5 py-3 border-t border-slate-100">{{ $items->links() }}</div>@endif
</div>
@endsection
