@extends('layouts.app')
@php use App\Support\Options; use App\Support\Finance; $type = old('type', $tx->type); @endphp
@section('title', $tx->exists ? 'Ubah Transaksi' : 'Catat '.Options::TX_TYPE[$type])
@section('subtitle'){{ $tx->exists ? $tx->number : 'Transaksi dicatat per tanggal kejadian. Setelah disetujui, saldo rekening & rekap MSA ikut berubah.' }}@endsection
@section('content')
<form method="POST" action="{{ $tx->exists ? route('transactions.update', $tx) : route('transactions.store') }}" enctype="multipart/form-data" class="grid grid-cols-1 xl:grid-cols-3 gap-6" data-tx-form>
    @csrf
    @if($tx->exists) @method('PUT') @endif
    <div class="card xl:col-span-2">
        <div class="card-header">
            <div class="seg" role="radiogroup">
                @foreach(['in' => ['Kas Masuk', 'in'], 'out' => ['Kas Keluar', 'out'], 'transfer' => ['Pindah Buku', 'swap']] as $k => [$lbl, $ico])
                    <label class="cursor-pointer"><input type="radio" name="type" value="{{ $k }}" class="peer sr-only" @checked($type === $k)>
                        <span class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-medium text-slate-500 hover:bg-navy-50 peer-checked:bg-brand-600 peer-checked:text-white peer-checked:shadow-sm"><x-icon :name="$ico" class="w-4 h-4" />{{ $lbl }}</span></label>
                @endforeach
            </div>
            @if($tx->exists)<x-badge :value="$tx->status" :label="Options::TX_STATUS[$tx->status]" />@endif
        </div>
        <div class="card-body grid sm:grid-cols-2 gap-4">
            <div><label class="label">Tanggal transaksi *</label><input type="date" name="date" value="{{ old('date', $tx->date?->format('Y-m-d')) }}" class="input" required>
                @if($lastClosed)<p class="text-[11px] text-slate-500 mt-1">Tutup buku terakhir: {{ $lastClosed->translatedFormat('d M Y') }}. Tanggal yang sudah ditutup tidak bisa dipakai.</p>@endif</div>
            <div><label class="label">Nominal (Rp) *</label>
                <div class="relative"><span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-sm text-slate-400">Rp</span>
                <input name="amount" value="{{ old('amount', $tx->amount ? Finance::num($tx->amount).((float) $tx->amount != floor((float) $tx->amount) ? ','.substr(number_format((float) $tx->amount, 2, ',', ''), -2) : '') : '') }}" class="input pl-10! text-lg font-semibold tabular-nums" inputmode="decimal" data-money required placeholder="0"></div></div>

            <div><label class="label" data-label-cash>{{ ['in' => 'Diterima di rekening', 'out' => 'Dibayar dari rekening', 'transfer' => 'Dari rekening'][$type] }} *</label>
                <select name="cash_account_id" class="input" required><option value="">— pilih —</option>@foreach($cashAccounts as $c)<option value="{{ $c->id }}" @selected(old('cash_account_id', $tx->cash_account_id) == $c->id)>{{ $c->label() }}</option>@endforeach</select></div>
            <div data-show="transfer"><label class="label">Ke rekening *</label>
                <select name="to_cash_account_id" class="input"><option value="">— pilih —</option>@foreach($cashAccounts as $c)<option value="{{ $c->id }}" @selected(old('to_cash_account_id', $tx->to_cash_account_id) == $c->id)>{{ $c->label() }}</option>@endforeach</select></div>
            <div data-show="in out"><label class="label">Akun / kategori *</label>
                <select name="account_id" class="input"><option value="">— pilih —</option>
                    @foreach(['income' => ['Pendapatan', 'in'], 'expense' => ['Beban', 'out'], 'asset' => ['Aset (mis. piutang, persediaan, aset tetap)', 'in out'], 'liability' => ['Liabilitas (mis. utang, uang muka, pajak)', 'in out'], 'equity' => ['Ekuitas (modal, prive)', 'in out']] as $at => [$albl, $dir])
                        @continue(empty($accounts[$at]))
                        <optgroup label="{{ $albl }}" data-acc-type="{{ $dir }}">
                            @foreach($accounts[$at] ?? [] as $a)<option value="{{ $a->id }}" @selected(old('account_id', $tx->account_id) == $a->id)>{{ $a->label() }}</option>@endforeach
                        </optgroup>
                    @endforeach
                </select></div>

            <div class="sm:col-span-2"><label class="label">Uraian *</label><input name="description" value="{{ old('description', $tx->description) }}" class="input" maxlength="255" required placeholder="mis. Pembayaran tagihan listrik kantor bulan Desember"></div>
            <div data-show="in out"><label class="label" data-label-party>{{ $type === 'in' ? 'Diterima dari' : 'Dibayar kepada' }}</label><input name="counterparty" value="{{ old('counterparty', $tx->counterparty) }}" class="input" placeholder="Nama pelanggan / vendor"></div>
            <div><label class="label">No. referensi / invoice</label><input name="reference" value="{{ old('reference', $tx->reference) }}" class="input" placeholder="mis. INV-2026-0012"></div>
            <div><label class="label">Metode pembayaran</label><select name="payment_method" class="input"><option value="">—</option>@foreach(Options::PAYMENT_METHOD as $k => $v)<option value="{{ $k }}" @selected(old('payment_method', $tx->payment_method) === $k)>{{ $v }}</option>@endforeach</select></div>
            <div><label class="label">Pusat biaya (divisi)</label><select name="division_id" class="input"><option value="">—</option>@foreach($divisions as $d)<option value="{{ $d->id }}" @selected(old('division_id', $tx->division_id) == $d->id)>{{ $d->name }}</option>@endforeach</select></div>
            <div class="sm:col-span-2"><label class="label">Bukti transaksi (foto / PDF, maks. 5 MB)</label><input type="file" name="attachment" accept="image/*,application/pdf" class="input">
                @if($tx->attachment_path)<div class="mt-1 flex items-center gap-3 text-xs"><a href="{{ route('transactions.attachment', $tx) }}" target="_blank" class="text-brand-600 hover:underline"><x-icon name="paperclip" class="w-3 h-3 inline" /> {{ $tx->attachment_name }}</a><label class="flex items-center gap-1"><input type="checkbox" name="remove_attachment" value="1"> hapus</label></div>@endif</div>
        </div>
        <div class="px-6 py-4 border-t border-slate-100 flex flex-wrap justify-end gap-2">
            <a href="{{ $tx->exists ? route('transactions.show', $tx) : route('transactions.index') }}" class="btn btn-outline">Batal</a>
            @if($tx->status !== 'approved')<button name="save_as" value="draft" class="btn btn-outline">Simpan Draf</button>@endif
            @unless($tx->exists)<button name="again" value="1" class="btn btn-soft">Simpan & Catat Lagi</button>@endunless
            <button class="btn btn-primary">{{ auth()->user()->allows('trx.approve') ? 'Simpan & Setujui' : 'Simpan & Ajukan' }}</button>
        </div>
    </div>
    <div class="space-y-4">
        <div class="card card-body text-sm text-slate-600 space-y-3">
            <div class="font-semibold text-navy-900">Panduan singkat</div>
            <p><b class="amt-in">Kas Masuk</b>: penerimaan uang (penjualan, pelunasan piutang, setoran modal, dll.).</p>
            <p><b class="amt-out">Kas Keluar</b>: pembayaran (gaji, vendor, sewa, pajak, dll.).</p>
            <p><b class="text-sky-700">Pindah Buku</b>: memindahkan dana antar rekening sendiri (mis. setor tunai ke bank). Tidak dihitung sebagai pemasukan/pengeluaran.</p>
            <p class="text-xs text-slate-500">{{ auth()->user()->allows('trx.approve') ? 'Transaksi yang Anda catat langsung berstatus Disetujui.' : 'Transaksi Anda akan menunggu persetujuan atasan sebelum masuk saldo.' }}</p>
        </div>
    </div>
</form>
<script>
(() => {
    const form = document.querySelector('[data-tx-form]');
    const labels = { in: ['Diterima di rekening *', 'Diterima dari'], out: ['Dibayar dari rekening *', 'Dibayar kepada'], transfer: ['Dari rekening *', ''] };
    const apply = () => {
        const t = form.querySelector('input[name=type]:checked').value;
        form.querySelectorAll('[data-show]').forEach((el) => el.classList.toggle('hidden', !el.dataset.show.split(' ').includes(t)));
        form.querySelector('[data-label-cash]').textContent = labels[t][0];
        form.querySelector('[data-label-party]').textContent = labels[t][1];
        const sel = form.querySelector('select[name=account_id]');
        sel.querySelectorAll('optgroup').forEach((g) => { const ok = g.dataset.accType.split(' ').includes(t); g.hidden = !ok; g.querySelectorAll('option').forEach((o) => o.disabled = !ok); });
        if (sel.selectedOptions[0]?.disabled) sel.value = '';
    };
    form.querySelectorAll('input[name=type]').forEach((r) => r.addEventListener('change', apply));
    apply();
})();
</script>
@endsection
