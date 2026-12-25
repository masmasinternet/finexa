@extends('layouts.app')
@section('title', 'Saldo Awal')
@php use App\Support\Finance; use App\Support\Access; use App\Support\Coa; use App\Models\Journal; @endphp
@section('subtitle')Saldo pembukaan {{ $company->name }}. Kas & bank diambil dari saldo awal rekening; selisihnya otomatis ke {{ $equity?->code }} {{ $equity?->name }}.@endsection
@section('actions')
    @if($journal)<a href="{{ route('journals.show', $journal) }}" class="btn btn-outline btn-sm">Lihat jurnal {{ $journal->number }}</a>@endif
@endsection
@section('content')
@if($journal && $journal->status === 'posted')
    <div class="fs-note fs-note-ok"><x-icon name="check" class="w-4 h-4 shrink-0" /><span>Saldo awal sudah <b>diposting</b> ({{ $journal->number }}, {{ $journal->date->format('d/m/Y') }}). Untuk mengubah, batalkan jurnalnya dulu lalu isi ulang.</span></div>
@endif
<form method="POST" action="{{ route('opening.update') }}" class="grid lg:grid-cols-3 gap-6">@csrf @method('PUT')
    <div class="lg:col-span-2 space-y-6">
        <div class="card overflow-hidden">
            <div class="card-header"><span class="card-title">Kas & Bank (dari Master Rekening)</span><a href="{{ route('cash-accounts.index') }}" class="text-xs font-semibold text-brand-600 hover:underline">Ubah di Rekening →</a></div>
            <table class="table">
                <thead><tr><th>Rekening</th><th>Akun buku besar</th><th class="text-right">Saldo awal</th></tr></thead>
                <tbody>
                    @forelse($cash as $c)
                        @php $gl = \App\Support\Ledger::cashGlAccount($c); @endphp
                        <tr><td>{{ $c->name }}</td><td class="text-slate-600">{{ $gl?->code }} {{ $gl?->name }}</td><td class="num">{{ Finance::num($c->opening_balance) }}</td></tr>
                    @empty
                        <tr><td colspan="3" class="text-center text-slate-500 py-6">Belum ada rekening.</td></tr>
                    @endforelse
                </tbody>
                <tfoot><tr><td colspan="2">Total kas & bank</td><td class="num">{{ Finance::num($cash->sum('opening_balance')) }}</td></tr></tfoot>
            </table>
        </div>
        <div class="card overflow-hidden">
            <div class="card-header"><span class="card-title">Akun neraca lainnya</span><span class="text-xs text-slate-500">Isi yang ada saldonya saja</span></div>
            <div class="overflow-x-auto">
                <table class="fx-grid">
                    <thead><tr><th>Akun</th><th class="w-40 text-right">Debit</th><th class="w-40 text-right">Kredit</th><th class="w-36">PT lawan</th></tr></thead>
                    <tbody>
                        @php $lastType = null; @endphp
                        @foreach($accounts as $a)
                            @continue(in_array($a->id, $cashGl, true) || $a->id === $equity?->id)
                            @if($lastType !== $a->type)
                                <tr class="fx-tree-h"><td colspan="4" class="px-3! py-2!">{{ Coa::TYPES[$a->type] }}</td></tr>
                                @php $lastType = $a->type; @endphp
                            @endif
                            @php $e = $entered[$a->id] ?? []; @endphp
                            <tr class="{{ $a->is_header ? 'text-slate-400' : '' }}">
                                <td class="px-3! {{ $a->is_header ? 'font-semibold text-slate-500' : '' }}">{{ $a->code }} · {{ $a->name }}</td>
                                @if($a->is_header)
                                    <td colspan="3"></td>
                                @else
                                    <td><input name="entries[{{ $a->id }}][debit]" value="{{ ($e['debit'] ?? 0) ? number_format($e['debit'], 0, ',', '.') : '' }}" class="input text-right tabular-nums" data-amount @disabled(! $canEdit)></td>
                                    <td><input name="entries[{{ $a->id }}][credit]" value="{{ ($e['credit'] ?? 0) ? number_format($e['credit'], 0, ',', '.') : '' }}" class="input text-right tabular-nums" data-amount @disabled(! $canEdit)></td>
                                    <td>@if($a->is_intercompany)<select name="entries[{{ $a->id }}][partner_company_id]" class="input" @disabled(! $canEdit)><option value="">—</option>@foreach($partners as $p)<option value="{{ $p->id }}" @selected(($e['partner_company_id'] ?? null) === $p->id)>{{ $p->shortName() }}</option>@endforeach</select>@endif</td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="space-y-4 lg:sticky lg:top-40 h-fit">
        <div class="card card-body space-y-3">
            <div><label class="label">Tanggal saldo awal *</label><input type="date" name="date" value="{{ \Illuminate\Support\Carbon::parse($date)->toDateString() }}" class="input" @disabled(! $canEdit) required>
                <p class="text-[11px] text-slate-500 mt-1">Biasanya sehari sebelum mulai memakai Finexa, mis. 31/12 tahun lalu.</p></div>
            @if($journal)
                <div class="text-sm space-y-1">
                    <div class="flex justify-between"><span class="text-slate-500">Status</span><span class="fx-status fx-st-{{ $journal->status }}">{{ Journal::STATUS[$journal->status] }}</span></div>
                    <div class="flex justify-between"><span class="text-slate-500">Total debit = kredit</span><b class="tabular-nums">{{ Finance::rupiah($journal->total) }}</b></div>
                </div>
            @endif
            @if($canEdit)
                <button name="action" value="draft" class="btn btn-outline w-full">Simpan Draf</button>
                @if(Access::canPostJournal())<button name="action" value="post" class="btn btn-primary w-full"><x-icon name="check" class="w-4 h-4" /> Simpan & Posting</button>@endif
            @endif
        </div>
        <div class="fs-note text-xs!">Pendapatan & beban tidak perlu diisi: saldo awal tahun berjalan cukup dimasukkan ke Saldo Laba (3-1011).</div>
    </div>
</form>
@endsection
