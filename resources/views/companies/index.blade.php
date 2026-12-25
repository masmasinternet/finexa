@extends('layouts.app')
@section('title', 'Perusahaan')
@section('subtitle')Struktur grup: 1 perusahaan induk (Management Satu Atap) dan perusahaan turunan yang direkap.@endsection
@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 grid sm:grid-cols-2 gap-4 h-fit">
        @foreach($companies as $c)
            <div class="card">
                <div class="card-body">
                    <div class="flex items-center gap-3">
                        <img src="{{ $c->logoUrl() }}" alt="" class="h-10 w-24 object-contain">
                        <div><div class="font-semibold text-navy-900">{{ $c->name }}</div><div class="text-xs text-slate-500">{{ $c->code }} · {{ $c->users_count }} user · {{ $c->divisions_count }} divisi · {{ $c->cash_accounts_count }} rekening</div><div class="text-xs mt-0.5 {{ $c->email_domains ? 'text-emerald-700' : 'text-amber-700' }}">{{ $c->email_domains ? '@'.str_replace(', ', ', @', $c->email_domains) : 'Domain email belum diatur' }}</div>@if($c->is_holding)<span class="badge bg-accent-50 text-accent-700 ring-accent-100 mt-1">Induk · Management Satu Atap</span>@else<div class="flex flex-wrap items-center gap-1.5 mt-1"><span class="{{ $c->is_pkp ? 'fx-pkp' : 'fx-nonpkp' }}">{{ $c->is_pkp ? 'PKP' : 'Non-PKP' }}</span>@if($c->doc_prefix)<span class="text-[11px] text-slate-500">Prefiks {{ $c->doc_prefix }}</span>@endif<span class="text-[11px] text-slate-500">· Kepemilikan MSA {{ rtrim(rtrim(number_format((float) $c->ownership_pct, 2, ',', '.'), '0'), ',') }}%</span></div>@endif</div>
                    </div>
                    <p class="text-sm text-slate-600 mt-2">{{ $c->address }}</p>
                    <a href="{{ $c->letterheadUrl() }}" target="_blank" class="mt-2 inline-flex items-center gap-2 text-xs text-navy-600 hover:underline"><img src="{{ $c->letterheadUrl() }}" class="h-14 w-9 object-cover rounded border border-slate-200"> Lihat kop surat{{ $c->letterhead_path ? '' : ' (bawaan)' }}</a>
                    <div class="mt-3 flex gap-2">
                        <form method="POST" action="{{ route('company.switch') }}">@csrf<input type="hidden" name="company_id" value="{{ $c->id }}"><button class="btn btn-navy btn-sm">Buka</button></form>
                        <button class="btn btn-outline btn-sm" data-toggle="#co-{{ $c->id }}">Ubah</button>
                    </div>
                </div>
                <form method="POST" action="{{ route('companies.update', $c) }}" enctype="multipart/form-data" id="co-{{ $c->id }}" class="hidden p-5 border-t border-slate-100 space-y-2 bg-slate-50 rounded-b-2xl">@csrf @method('PUT')
                    <input name="code" value="{{ $c->code }}" class="input" required>
                    <input name="name" value="{{ $c->name }}" class="input" required>
                    <input name="short_name" value="{{ $c->short_name }}" class="input" placeholder="Nama singkat untuk tabel rekap">
                    <input name="npwp" value="{{ $c->npwp }}" class="input" placeholder="NPWP">
                    @unless($c->is_holding)
                        <div class="grid grid-cols-2 gap-2">
                            <div><label class="label">Prefiks dokumen</label><input name="doc_prefix" value="{{ $c->doc_prefix }}" class="input" placeholder="mis. RBP"></div>
                            <div><label class="label">Kepemilikan MSA (%)</label><input type="number" step="0.01" min="0" max="100" name="ownership_pct" value="{{ (float) $c->ownership_pct }}" class="input"></div>
                        </div>
                        <label class="flex items-start gap-2 text-sm"><input type="hidden" name="is_pkp" value="0"><input type="checkbox" name="is_pkp" value="1" class="mt-0.5" @checked($c->is_pkp)> <span>Pengusaha Kena Pajak (PKP)<span class="block text-xs text-slate-500">PKP memungut PPN keluaran & mengkreditkan PPN masukan.</span></span></label>
                    @endunless
                    <input name="address" value="{{ $c->address }}" class="input" placeholder="Alamat">
                    <input name="phone" value="{{ $c->phone }}" class="input" placeholder="Telepon">
                    <input name="email" value="{{ $c->email }}" class="input" placeholder="Email">
                    <div><label class="label">Domain email karyawan (pisah koma)</label><input name="email_domains" value="{{ $c->email_domains }}" class="input" placeholder="mis. rasibintang.net.id">
                        <p class="text-[11px] text-slate-500 mt-1">Semua akun perusahaan ini wajib memakai email dengan domain ini.</p></div>
                    <div><label class="label">Tema warna tampilan</label><select name="theme" class="input">@foreach(\App\Support\Themes::LIST as $k => $t)<option value="{{ $k }}" @selected($c->themeKey() === $k)>{{ $t['label'] }}</option>@endforeach</select></div>
                    <label class="flex items-center gap-2 text-sm"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" @checked($c->is_active)> Aktif</label>
                    <label class="flex items-start gap-2 text-sm"><input type="hidden" name="is_holding" value="0"><input type="checkbox" name="is_holding" value="1" class="mt-0.5" @checked($c->is_holding)> <span>Perusahaan induk (Management Satu Atap)<span class="block text-xs text-slate-500">Tidak mencatat transaksi; penggunanya melihat rekap seluruh perusahaan.</span></span></label>
                    <div class="pt-2 border-t border-slate-200"><label class="label">Logo (PNG transparan, untuk header aplikasi)</label><input type="file" name="logo" accept="image/*" class="input">
                        @if($c->logo_path)<label class="flex items-center gap-2 text-xs mt-1"><input type="checkbox" name="remove_logo" value="1"> Hapus logo (kembali ke bawaan)</label>@endif</div>
                    <div><label class="label">Kop surat (gambar 1 halaman penuh F4/A4, PNG/JPG)</label><input type="file" name="letterhead" accept="image/*" class="input">
                        @if($c->letterhead_path)<label class="flex items-center gap-2 text-xs mt-1"><input type="checkbox" name="remove_letterhead" value="1"> Hapus kop (kembali ke bawaan)</label>@endif</div>
                    <div class="grid grid-cols-2 gap-2">
                        <div><label class="label">Ruang atas kop (mm)</label><input type="number" name="letterhead_top" value="{{ $c->letterhead_top }}" class="input"></div>
                        <div><label class="label">Ruang bawah kop (mm)</label><input type="number" name="letterhead_bottom" value="{{ $c->letterhead_bottom }}" class="input"></div>
                    </div>
                    <button class="btn btn-primary btn-sm">Simpan</button>
                </form>
            </div>
        @endforeach
    </div>
    <form method="POST" action="{{ route('companies.store') }}" enctype="multipart/form-data" class="card h-fit">@csrf
        <div class="card-header"><span class="card-title">Tambah Perusahaan</span></div>
        <div class="card-body space-y-3">
            <div><label class="label">Kode *</label><input name="code" class="input" required placeholder="mis. PTA"></div>
            <div><label class="label">Nama *</label><input name="name" class="input" required></div>
            <div><label class="label">Nama singkat</label><input name="short_name" class="input" placeholder="mis. Rasi Bintang"></div>
            <div class="grid grid-cols-2 gap-2"><div><label class="label">Prefiks dokumen</label><input name="doc_prefix" class="input" placeholder="mis. ANT"></div><div><label class="label">Kepemilikan MSA (%)</label><input type="number" step="0.01" name="ownership_pct" value="100" class="input"></div></div>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_pkp" value="1"> Pengusaha Kena Pajak (PKP)</label>
            <div><label class="label">Alamat</label><input name="address" class="input"></div>
            <div><label class="label">Telepon</label><input name="phone" class="input"></div>
            <div><label class="label">Email</label><input type="email" name="email" class="input"></div>
            <div><label class="label">Domain email karyawan</label><input name="email_domains" class="input" placeholder="mis. perusahaan.co.id"></div>
            <div><label class="label">Tema warna tampilan</label><select name="theme" class="input">@foreach(\App\Support\Themes::LIST as $k => $t)<option value="{{ $k }}" @selected('rasibintang' === $k)>{{ $t['label'] }}</option>@endforeach</select></div>
            <div><label class="label">Logo</label><input type="file" name="logo" accept="image/*" class="input"></div>
            <div><label class="label">Kop surat</label><input type="file" name="letterhead" accept="image/*" class="input"></div>
            <button class="btn btn-primary w-full">Tambah</button>
        </div>
    </form>
</div>
@endsection
