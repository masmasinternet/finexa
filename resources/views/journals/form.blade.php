@extends('layouts.app')
@section('title', $journal->exists ? 'Ubah Draf '.$journal->number : 'Jurnal Umum Baru')
@php use App\Support\Access; use App\Support\Coa; @endphp
@section('subtitle')Untuk penyesuaian, koreksi, dan transaksi non-kas (mis. penyusutan, utang, piutang). Total debit harus sama dengan total kredit.@endsection
@section('actions')
    <a href="{{ $journal->exists ? route('journals.show', $journal) : route('journals.index') }}" class="btn btn-outline btn-sm">Batal</a>
@endsection
@section('content')
@php
    $grouped = $accounts->groupBy('type');
    $fmtIn = fn ($v) => is_numeric($v) ? rtrim(rtrim(number_format((float) $v, 2, ',', '.'), '0'), ',') : $v;
@endphp
<form method="POST" action="{{ $journal->exists ? route('journals.update', $journal) : route('journals.store') }}" class="fx-doc" data-journal>
    @csrf @if($journal->exists) @method('PUT') @endif
    <div class="fx-doc-head">
        <div><label class="label">No. Jurnal</label><div class="input bg-slate-50 text-slate-500">{{ $journal->number ?: 'Otomatis (JU-'.Access::company()->code.'-…)' }}</div></div>
        <div><label class="label">Tanggal *</label><input type="date" name="date" value="{{ old('date', optional($journal->date)->toDateString()) }}" class="input" required></div>
        <div class="sm:col-span-2"><label class="label">Keterangan</label><input name="memo" value="{{ old('memo', $journal->memo) }}" class="input" maxlength="255" placeholder="mis. Penyusutan aset Desember 2026"></div>
    </div>
    <div class="overflow-x-auto">
        <table class="fx-grid min-w-[980px]">
            <thead><tr><th class="w-10 text-center">#</th><th class="w-[30%]">Akun</th><th>Uraian baris</th><th class="w-36">Divisi</th><th class="w-36">PT lawan</th><th class="w-36 text-right">Debit</th><th class="w-36 text-right">Kredit</th><th class="w-16"></th></tr></thead>
            <tbody data-lines>
                @foreach($lines as $i => $l)
                    <tr data-line>
                        <td class="text-center text-xs font-semibold text-slate-400" data-no>{{ $i + 1 }}</td>
                        <td>
                            <select name="lines[{{ $i }}][account_id]" class="input" data-account>
                                <option value="">— pilih akun —</option>
                                @foreach(Coa::TYPES as $t => $tl)
                                    @continue(! isset($grouped[$t]))
                                    <optgroup label="{{ $tl }}">
                                        @foreach($grouped[$t] as $a)
                                            <option value="{{ $a->id }}" data-ic="{{ $a->is_intercompany ? 1 : 0 }}" @disabled($a->is_header) @selected(($l['account_id'] ?? null) === $a->id)>{{ $a->code }} · {{ $a->name }}{{ $a->is_header ? ' (induk)' : '' }}</option>
                                        @endforeach
                                    </optgroup>
                                @endforeach
                            </select>
                        </td>
                        <td><input name="lines[{{ $i }}][description]" value="{{ $l['description'] ?? '' }}" class="input" maxlength="255"></td>
                        <td><select name="lines[{{ $i }}][division_id]" class="input"><option value="">—</option>@foreach($divisions as $d)<option value="{{ $d->id }}" @selected(($l['division_id'] ?? null) === $d->id)>{{ $d->name }}</option>@endforeach</select></td>
                        <td data-partner-wrap><select name="lines[{{ $i }}][partner_company_id]" class="input" data-partner><option value="">—</option>@foreach($partners as $p)<option value="{{ $p->id }}" @selected(($l['partner_company_id'] ?? null) === $p->id)>{{ $p->shortName() }}</option>@endforeach</select></td>
                        <td><input name="lines[{{ $i }}][debit]" value="{{ $fmtIn($l['debit'] ?? '') ?: '' }}" class="input text-right tabular-nums" inputmode="decimal" data-amount data-debit></td>
                        <td><input name="lines[{{ $i }}][credit]" value="{{ $fmtIn($l['credit'] ?? '') ?: '' }}" class="input text-right tabular-nums" inputmode="decimal" data-amount data-credit></td>
                        <td class="whitespace-nowrap text-right">
                            <button type="button" class="fs-iconbtn w-7! h-7! inline-grid" title="Isi selisih di baris ini" data-fill-balance><x-icon name="scale" class="w-4 h-4" /></button>
                            <button type="button" class="fs-iconbtn w-7! h-7! inline-grid text-red-500" title="Hapus baris" data-remove-line><x-icon name="trash" class="w-4 h-4" /></button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="5"><button type="button" class="btn btn-outline btn-sm" data-add-line><x-icon name="plus" class="w-4 h-4" /> Tambah baris</button> <span class="ml-3 text-sm" data-diff>—</span></td>
                    <td class="text-right tabular-nums" data-total-debit>0</td>
                    <td class="text-right tabular-nums" data-total-credit>0</td>
                    <td></td>
                </tr>
            </tfoot>
        </table>
    </div>
    <div class="flex flex-wrap items-center justify-between gap-3 p-5 border-t border-slate-100">
        <p class="text-xs text-slate-500 max-w-xl">Akun <b>afiliasi</b> (Piutang/Utang/Pendapatan/Beban Afiliasi) wajib memilih PT lawan agar bisa dicocokkan & dieliminasi saat konsolidasi. Akun induk tidak bisa dipilih.</p>
        <div class="flex gap-2">
            <button name="action" value="draft" class="btn btn-outline">Simpan Draf</button>
            @if(Access::canPostJournal())
                <button name="action" value="post" class="btn btn-primary" data-need-balance><x-icon name="check" class="w-4 h-4" /> Simpan & Posting</button>
            @endif
        </div>
    </div>
</form>
@endsection
