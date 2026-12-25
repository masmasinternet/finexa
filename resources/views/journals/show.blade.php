@extends('layouts.app')
@section('title', 'Jurnal '.$journal->number)
@php use App\Support\Finance; use App\Support\Access; use App\Models\Journal; use App\Models\JournalHistory; $own = (string) $journal->company_id === (string) Access::companyId(); @endphp
@section('subtitle'){{ $journal->company->name }} · {{ Journal::SOURCE[$journal->source] }}@endsection
@section('actions')
    <a href="{{ route('journals.index') }}" class="btn btn-outline btn-sm">Daftar Jurnal</a>
    @if($journal->source === 'cash' && $journal->transaction)
        <a href="{{ route('transactions.show', $journal->transaction) }}" class="btn btn-outline btn-sm"><x-icon name="cash" class="w-4 h-4" /> Transaksi {{ $journal->transaction->number }}</a>
    @endif
    @if($own && $journal->isEditable() && Access::canCreateJournal())
        <a href="{{ $journal->source === 'opening' ? route('opening.edit') : route('journals.edit', $journal) }}" class="btn btn-outline btn-sm"><x-icon name="edit" class="w-4 h-4" /> Ubah</a>
    @endif
    @if($own && $journal->status === 'draft' && Access::canPostJournal())
        <form method="POST" action="{{ route('journals.post', $journal) }}">@csrf<button class="btn btn-primary btn-sm"><x-icon name="check" class="w-4 h-4" /> Posting</button></form>
    @endif
    @if($own && $journal->status === 'posted' && $journal->source !== 'cash' && Access::canVoidJournal())
        <button class="btn btn-danger btn-sm" data-toggle="#void-form"><x-icon name="x" class="w-4 h-4" /> Batalkan</button>
    @endif
@endsection
@section('content')
@if($journal->status === 'void')
    <div class="fs-note fs-note-err"><x-icon name="alert" class="w-4 h-4 shrink-0 mt-0.5" /><span>Jurnal ini <b>dibatalkan</b> {{ $journal->voided_at?->format('d/m/Y H:i') }} oleh {{ $journal->voider?->name ?? 'sistem' }}. Alasan: {{ $journal->void_reason }}</span></div>
@endif
<form method="POST" action="{{ route('journals.void', $journal) }}" id="void-form" class="hidden card card-body space-y-3">@csrf
    <label class="label">Alasan pembatalan *</label>
    <textarea name="reason" rows="2" class="input" required minlength="5" placeholder="mis. Salah akun, diganti jurnal JU-…"></textarea>
    <div class="flex justify-end"><button class="btn btn-danger btn-sm">Batalkan jurnal</button></div>
</form>
<div class="grid lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 fx-doc overflow-hidden">
        <div class="fx-doc-head">
            <div><div class="label">No. Jurnal</div><div class="font-bold text-slate-900">{{ $journal->number }}</div></div>
            <div><div class="label">Tanggal</div><div class="font-semibold">{{ $journal->date->translatedFormat('d F Y') }}</div></div>
            <div><div class="label">Status</div><span class="fx-status fx-st-{{ $journal->status }}">{{ Journal::STATUS[$journal->status] }}</span></div>
            <div><div class="label">Total</div><div class="font-bold tabular-nums">{{ Finance::rupiah($journal->total) }}</div></div>
            <div class="sm:col-span-4"><div class="label">Keterangan</div><div>{{ $journal->memo ?: '—' }}</div></div>
        </div>
        <div class="overflow-x-auto">
            <table class="fx-grid">
                <thead><tr><th class="w-10 text-center">#</th><th>Akun</th><th>Uraian</th><th>Divisi / PT lawan</th><th class="text-right">Debit</th><th class="text-right">Kredit</th></tr></thead>
                <tbody>
                    @foreach($journal->lines as $l)
                        <tr>
                            <td class="text-center text-xs text-slate-400">{{ $l->line_no }}</td>
                            <td class="py-2.5"><a href="{{ route('ledger.book', ['account' => $l->account_id, 'from' => $journal->date->copy()->startOfMonth()->toDateString(), 'to' => $journal->date->copy()->endOfMonth()->toDateString()]) }}" class="hover:underline"><span class="font-semibold text-slate-800">{{ $l->account->code }}</span> {{ $l->account->name }}</a></td>
                            <td class="text-slate-600">{{ $l->description }}</td>
                            <td class="text-xs text-slate-500">{{ $l->division?->name }}@if($l->partner)<span class="fx-src fx-src-manual ml-1">↔ {{ $l->partner->shortName() }}</span>@endif</td>
                            <td class="num px-3">{{ (float) $l->debit ? Finance::num($l->debit) : '' }}</td>
                            <td class="num px-3">{{ (float) $l->credit ? Finance::num($l->credit) : '' }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot><tr><td colspan="4">Total</td><td class="text-right tabular-nums">{{ Finance::num($journal->lines->sum('debit')) }}</td><td class="text-right tabular-nums">{{ Finance::num($journal->lines->sum('credit')) }}</td></tr></tfoot>
            </table>
        </div>
    </div>
    <div class="card h-fit">
        <div class="card-header"><span class="card-title">Riwayat</span></div>
        <ol class="p-5 space-y-4">
            @foreach($journal->histories as $h)
                <li class="relative pl-5">
                    <span class="absolute left-0 top-1.5 w-2 h-2 rounded-full {{ ['created' => 'bg-slate-400', 'updated' => 'bg-amber-500', 'posted' => 'bg-emerald-500', 'voided' => 'bg-red-500'][$h->action] ?? 'bg-slate-400' }}"></span>
                    <div class="text-sm font-semibold text-slate-800">{{ JournalHistory::ACTION[$h->action] ?? $h->action }}</div>
                    <div class="text-xs text-slate-500">{{ $h->created_at->format('d/m/Y H:i') }} · {{ $h->user?->name ?? 'Sistem' }}</div>
                    @if($h->note)<div class="text-xs text-slate-600 mt-0.5">{{ $h->note }}</div>@endif
                </li>
            @endforeach
        </ol>
    </div>
</div>
@endsection
