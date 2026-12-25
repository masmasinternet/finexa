@extends('layouts.app')
@section('title', 'Tutup Buku Harian')
@php use App\Support\Finance; use App\Support\Options; use App\Support\Access; @endphp
@section('subtitle')Kunci transaksi per tanggal. Angka hari yang ditutup langsung tampil di rekap Management Satu Atap.@endsection
@section('actions')
    <form method="GET" class="flex items-center gap-2"><input type="month" name="month" value="{{ $month->format('Y-m') }}" class="input py-1.5! text-sm" data-autosubmit></form>
@endsection
@section('content')
<div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
    <div class="card xl:col-span-2 overflow-hidden">
        <div class="card-header"><span class="card-title">{{ $month->translatedFormat('F Y') }}</span><span class="text-xs text-slate-500">Saldo dihitung dari transaksi disetujui</span></div>
        <div class="overflow-x-auto">
        <table class="table">
            <thead><tr><th>Tanggal</th><th class="text-right">Saldo awal</th><th class="text-right">Masuk</th><th class="text-right">Keluar</th><th class="text-right">Saldo akhir</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse($days as $d => $r)
                @php $dt = \Illuminate\Support\Carbon::parse($d); @endphp
                <tr class="{{ $dt->isSameDay($selected) ? 'bg-navy-50/60' : '' }}">
                    <td class="whitespace-nowrap"><a href="{{ route('closings.index', ['month' => $month->format('Y-m'), 'date' => $d]) }}" class="font-medium text-navy-900 hover:underline">{{ $dt->translatedFormat('D, d M') }}</a></td>
                    <td class="num text-slate-600">{{ Finance::num($r['opening']) }}</td>
                    <td class="num amt-in">{{ $r['in'] ? Finance::num($r['in']) : '–' }}</td>
                    <td class="num amt-out">{{ $r['out'] ? Finance::num($r['out']) : '–' }}</td>
                    <td class="num font-semibold text-navy-900">{{ Finance::num($r['closed']?->closing ?? $r['closing']) }}</td>
                    <td>
                        @if($r['closed'])<span class="badge {{ Options::badge('closed') }}"><x-icon name="lock" class="w-3 h-3 mr-1" />Ditutup</span>
                        @else<span class="badge {{ Options::badge('open') }}">Terbuka</span>@endif
                        @if($r['pending'])<span class="badge bg-amber-50 text-amber-700 ring-amber-200 ml-1">{{ $r['pending'] }} menunggu</span>@endif
                    </td>
                    <td class="text-right whitespace-nowrap">
                        @if($r['closed'])
                            @if(Access::canReopen())
                                <form method="POST" action="{{ route('closings.destroy', $r['closed']) }}">@csrf @method('DELETE')<button class="btn btn-outline btn-sm" data-confirm="Buka kembali tanggal {{ $dt->translatedFormat('d M Y') }} untuk koreksi?"><x-icon name="unlock" class="w-3.5 h-3.5" /> Buka</button></form>
                            @endif
                        @elseif(Access::canClose() && ! $r['pending'])
                            <form method="POST" action="{{ route('closings.store') }}">@csrf<input type="hidden" name="date" value="{{ $d }}"><button class="btn btn-primary btn-sm"><x-icon name="lock" class="w-3.5 h-3.5" /> Tutup</button></form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center py-10 text-slate-500">Belum ada hari pada bulan ini.</td></tr>
            @endforelse
            </tbody>
        </table>
        </div>
    </div>
    <div class="space-y-6">
        @php $s = $summary; @endphp
        <div class="card">
            <div class="card-header"><span class="card-title">{{ $selected->translatedFormat('l, d F Y') }}</span></div>
            <div class="card-body space-y-3 text-sm">
                <div class="flex justify-between"><span class="text-slate-500">Saldo awal</span><span class="tabular-nums">{{ Finance::rupiah($s['opening']) }}</span></div>
                <div class="flex justify-between"><span class="text-slate-500">Kas masuk</span><span class="tabular-nums amt-in">+ {{ Finance::rupiah($s['income']) }}</span></div>
                <div class="flex justify-between"><span class="text-slate-500">Kas keluar</span><span class="tabular-nums amt-out">− {{ Finance::rupiah($s['expense']) }}</span></div>
                <div class="flex justify-between border-t border-slate-100 pt-3 font-semibold text-navy-900"><span>Saldo akhir</span><span class="tabular-nums">{{ Finance::rupiah($s['closing']) }}</span></div>
                <div class="text-xs text-slate-500">{{ $s['count'] }} transaksi disetujui{{ $s['pending'] ? ', '.$s['pending'].' masih draf / menunggu persetujuan' : '' }}.</div>
                @if($s['closed'])
                    <div class="rounded-xl bg-emerald-50 border border-emerald-100 px-3 py-2 text-emerald-800 text-xs">Ditutup oleh {{ $s['closed']->closer?->name }} · {{ $s['closed']->created_at?->translatedFormat('d M Y H:i') }}@if($s['closed']->note)<div class="mt-1 text-emerald-700">{{ $s['closed']->note }}</div>@endif</div>
                @elseif(Access::canClose())
                    @if($s['pending'])
                        <a href="{{ route('transactions.approvals', ['from' => $selected->toDateString(), 'to' => $selected->toDateString()]) }}" class="btn btn-soft w-full">Selesaikan {{ $s['pending'] }} transaksi dahulu</a>
                    @elseif($selected->lte(now()))
                        <form method="POST" action="{{ route('closings.store') }}" class="space-y-2">@csrf
                            <input type="hidden" name="date" value="{{ $selected->toDateString() }}">
                            <textarea name="note" rows="2" class="input" placeholder="Catatan (opsional), mis. selisih kas kecil sudah dicek"></textarea>
                            <button class="btn btn-primary w-full" data-confirm="Tutup buku tanggal {{ $selected->translatedFormat('d M Y') }}? Transaksi tanggal ini akan dikunci."><x-icon name="lock" class="w-4 h-4" /> Tutup Buku Tanggal Ini</button>
                        </form>
                    @endif
                @endif
                <a href="{{ route('reports.daily', ['date' => $selected->toDateString()]) }}" class="btn btn-outline w-full"><x-icon name="doc" class="w-4 h-4" /> Laporan kas harian</a>
            </div>
        </div>
        <div class="card card-body text-xs text-slate-500 space-y-2">
            <div class="font-semibold text-navy-900 text-sm">Aturan tutup buku</div>
            <p>• Hanya dapat dilakukan bila semua transaksi pada tanggal tsb sudah disetujui/ditolak.</p>
            <p>• Setelah ditutup, transaksi tanggal tsb tidak dapat dicatat, diubah, atau dihapus.</p>
            <p>• Koreksi: buka kembali tanggal (level {{ \App\Support\Level::label(\App\Support\Policy::min('closing.reopen')) }} ke atas), perbaiki, lalu tutup lagi.</p>
            @if($lastClosed)<p>• Tutup buku terakhir: <b>{{ $lastClosed->translatedFormat('d F Y') }}</b>.</p>@endif
        </div>
    </div>
</div>
@endsection
