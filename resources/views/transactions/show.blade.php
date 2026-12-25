@extends('layouts.app')
@php use App\Support\Finance; use App\Support\Options; use App\Support\Access; @endphp
@section('title', Options::TX_TYPE[$t->type].' · '.$t->number)
@section('subtitle'){{ $t->date->translatedFormat('l, d F Y') }} · {{ $t->company->name }}@endsection
@section('actions')
    <a href="{{ route('transactions.print', $t) }}" class="btn btn-outline btn-sm"><x-icon name="printer" class="w-4 h-4" /> Cetak Bukti</a>
    @if(Access::canEditTx($t))<a href="{{ route('transactions.edit', $t) }}" class="btn btn-soft btn-sm"><x-icon name="edit" class="w-4 h-4" /> Ubah</a>@endif
    @if(Access::canDeleteTx($t))
        <form method="POST" action="{{ route('transactions.destroy', $t) }}">@csrf @method('DELETE')<button class="btn btn-danger btn-sm" data-confirm="Hapus transaksi {{ $t->number }}?"><x-icon name="trash" class="w-4 h-4" /> Hapus</button></form>
    @endif
@endsection
@section('content')
<div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
    <div class="card xl:col-span-2 overflow-hidden">
        <div class="p-6 lg:p-8 flex flex-wrap items-center gap-5 border-b border-slate-100" style="background: linear-gradient(135deg, white, color-mix(in oklab, {{ Options::tone($t->type) }} 8%, white))">
            <span class="grid place-items-center w-14 h-14 rounded-2xl text-white shadow-lg" style="background: {{ Options::tone($t->type) }}"><x-icon :name="['in' => 'in', 'out' => 'out', 'transfer' => 'swap'][$t->type]" class="w-7 h-7" /></span>
            <div>
                <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ Options::TX_TYPE[$t->type] }}</div>
                <div class="text-3xl font-bold tabular-nums text-navy-900">{{ Finance::rupiah($t->amount) }}</div>
            </div>
            <div class="ml-auto text-right space-y-1">
                <x-badge :value="$t->status" :label="Options::TX_STATUS[$t->status]" />
                @if($closed)<div><span class="badge {{ Options::badge('closed') }}"><x-icon name="lock" class="w-3 h-3 mr-1" />Sudah tutup buku</span></div>@endif
            </div>
        </div>
        <dl class="card-body grid sm:grid-cols-2 gap-x-8 gap-y-4 text-sm">
            <div class="sm:col-span-2"><dt class="text-xs text-slate-500">Uraian</dt><dd class="font-medium text-navy-900 text-base">{{ $t->description }}</dd></div>
            <div><dt class="text-xs text-slate-500">No. bukti</dt><dd class="font-mono">{{ $t->number }}</dd></div>
            <div><dt class="text-xs text-slate-500">Tanggal</dt><dd>{{ $t->date->translatedFormat('d F Y') }}</dd></div>
            @if($t->type === 'transfer')
                <div><dt class="text-xs text-slate-500">Dari rekening</dt><dd>{{ $t->cashAccount?->label() }}</dd></div>
                <div><dt class="text-xs text-slate-500">Ke rekening</dt><dd>{{ $t->toCashAccount?->label() }}</dd></div>
            @else
                <div><dt class="text-xs text-slate-500">{{ $t->type === 'in' ? 'Diterima di' : 'Dibayar dari' }}</dt><dd>{{ $t->cashAccount?->label() }}</dd></div>
                <div><dt class="text-xs text-slate-500">Akun</dt><dd>{{ $t->account?->label() }}<span class="text-xs text-slate-400"> · {{ $t->account?->group }}</span></dd></div>
                <div><dt class="text-xs text-slate-500">{{ $t->type === 'in' ? 'Diterima dari' : 'Dibayar kepada' }}</dt><dd>{{ $t->counterparty ?: '—' }}</dd></div>
            @endif
            <div><dt class="text-xs text-slate-500">Referensi</dt><dd>{{ $t->reference ?: '—' }}</dd></div>
            <div><dt class="text-xs text-slate-500">Metode</dt><dd>{{ Options::PAYMENT_METHOD[$t->payment_method] ?? '—' }}</dd></div>
            <div><dt class="text-xs text-slate-500">Pusat biaya</dt><dd>{{ $t->division?->name ?? '—' }}</dd></div>
            <div class="sm:col-span-2"><dt class="text-xs text-slate-500">Bukti</dt><dd>
                @if($t->attachment_path)
                    <a href="{{ route('transactions.attachment', $t) }}" target="_blank" class="inline-flex items-center gap-2 rounded-xl border border-slate-200 px-3 py-2 hover:border-navy-300"><x-icon name="paperclip" class="w-4 h-4" /> {{ $t->attachment_name }}</a>
                    @if(preg_match('/\.(jpe?g|png|webp)$/i', $t->attachment_path))<img src="{{ route('transactions.attachment', $t) }}" alt="Bukti" class="mt-3 max-h-80 rounded-xl border border-slate-100">@endif
                @else <span class="text-slate-400">Tidak ada lampiran</span> @endif
            </dd></div>
        </dl>
    </div>
    <div class="space-y-6">
        @if(Access::canApproveTx($t))
            <form method="POST" action="{{ route('transactions.decide', $t) }}" class="card">
                @csrf
                <div class="card-header"><span class="card-title">Persetujuan</span></div>
                <div class="card-body space-y-3">
                    <textarea name="note" rows="3" class="input" placeholder="Catatan (wajib bila ditolak)">{{ old('note') }}</textarea>
                    <div class="flex gap-2">
                        <button name="action" value="reject" class="btn btn-danger flex-1"><x-icon name="x" class="w-4 h-4" /> Tolak</button>
                        <button name="action" value="approve" class="btn btn-primary flex-1"><x-icon name="check" class="w-4 h-4" /> Setujui</button>
                    </div>
                </div>
            </form>
        @endif
        <div class="card">
            <div class="card-header"><span class="card-title">Riwayat</span></div>
            <ol class="card-body space-y-4 text-sm">
                <li class="flex gap-3"><span class="mt-1 dot bg-navy-300"></span><div><div class="text-navy-900">Dicatat oleh <b>{{ $t->creator?->name ?? '—' }}</b></div><div class="text-xs text-slate-500">{{ $t->created_at?->translatedFormat('d M Y H:i') }}</div></div></li>
                @if($t->approved_at)
                    <li class="flex gap-3"><span class="mt-1 dot" style="background: {{ Options::tone($t->status) }}"></span><div><div class="text-navy-900">{{ $t->status === 'rejected' ? 'Ditolak' : 'Disetujui' }} oleh <b>{{ $t->approver?->name }}</b></div><div class="text-xs text-slate-500">{{ $t->approved_at->translatedFormat('d M Y H:i') }}</div>
                        @if($t->note)<div class="mt-1 rounded-lg bg-slate-50 px-3 py-2 text-slate-600">{{ $t->note }}</div>@endif</div></li>
                @elseif($t->status === 'submitted')
                    <li class="flex gap-3"><span class="mt-1 dot bg-amber-400"></span><div class="text-amber-700">Menunggu persetujuan</div></li>
                @endif
            </ol>
        </div>
    </div>
</div>
@endsection
