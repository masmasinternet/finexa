@extends('layouts.app')
@section('title', 'Bagan Akun')
@php use App\Support\Coa; @endphp
@section('subtitle')Satu bagan akun bertingkat untuk seluruh PT. Akun <b>induk</b> hanya untuk pengelompokan; transaksi & jurnal memakai akun rincian.@endsection
@section('content')
<div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
    <div class="xl:col-span-2 space-y-6">
        <form method="GET" class="flex flex-wrap gap-2">
            <input name="q" value="{{ request('q') }}" class="input max-w-72" placeholder="Cari kode / nama">
            <select name="type" class="input max-w-56" data-autosubmit><option value="">Semua jenis</option>@foreach(Coa::TYPES as $k => $v)<option value="{{ $k }}" @selected(request('type') === $k)>{{ $v }}</option>@endforeach</select>
            <button class="btn btn-navy">Cari</button>
        </form>
        @foreach(Coa::TYPES as $type => $typeLabel)
            @continue(! isset($accounts[$type]))
            <div class="card overflow-hidden">
                <div class="card-header"><span class="card-title">{{ $typeLabel }}</span><span class="text-xs text-slate-500">{{ $accounts[$type]->where('is_header', false)->count() }} akun rincian · saldo normal {{ Coa::normalFor($type) }}</span></div>
                <table class="table">
                    <thead><tr><th>Akun</th><th>Sifat</th><th class="text-center">Dipakai</th><th></th></tr></thead>
                    <tbody>
                    @foreach($accounts[$type] as $a)
                        <tr class="{{ $a->is_header ? 'fx-tree-h' : '' }} {{ $a->is_active ? '' : 'opacity-50' }}">
                            <td style="padding-left: {{ 1.25 + ($depth[$a->id] ?? 0) * 1.1 }}rem">
                                <span class="font-mono text-xs text-slate-500 mr-1.5">{{ $a->code }}</span><span class="{{ $a->is_header ? 'font-semibold' : 'font-medium text-slate-800' }}">{{ $a->name }}</span>
                                @if($a->description)<div class="text-xs text-slate-500">{{ $a->description }}</div>@endif
                            </td>
                            <td class="whitespace-nowrap">
                                @if($a->is_header)<span class="fx-src bg-slate-200 text-slate-600">INDUK</span>@endif
                                @if($a->is_cash)<span class="fx-src fx-src-cash">KAS & BANK</span>@endif
                                @if($a->is_intercompany)<span class="fx-src fx-src-manual">AFILIASI</span>@endif
                                @if($a->normal !== Coa::normalFor($a->type))<span class="fx-src fx-src-opening">KONTRA</span>@endif
                                @unless($a->is_active)<span class="fx-src bg-slate-100 text-slate-500">NONAKTIF</span>@endunless
                            </td>
                            <td class="text-center text-xs">{{ $a->is_header ? '' : $a->transactions_count + $a->lines_count }}</td>
                            <td class="text-right whitespace-nowrap">@if($canManage)<button type="button" class="btn btn-outline btn-sm" data-toggle="#acc-{{ $a->id }}">Ubah</button>@endif</td>
                        </tr>
                        @if($canManage)
                        <tr id="acc-{{ $a->id }}" class="hidden"><td colspan="4" class="bg-slate-50">
                            <form method="POST" action="{{ route('accounts.update', $a) }}" class="grid sm:grid-cols-6 gap-2 items-end">@csrf @method('PUT')
                                <div><label class="label">Kode</label><input name="code" value="{{ $a->code }}" class="input" required></div>
                                <div class="sm:col-span-3"><label class="label">Nama</label><input name="name" value="{{ $a->name }}" class="input" required></div>
                                <div class="sm:col-span-2"><label class="label">Jenis</label><select name="type" class="input">@foreach(Coa::TYPES as $k => $v)<option value="{{ $k }}" @selected($a->type === $k)>{{ $v }}</option>@endforeach</select></div>
                                <div class="sm:col-span-6"><label class="label">Keterangan</label><input name="description" value="{{ $a->description }}" class="input"></div>
                                <div class="sm:col-span-6 flex flex-wrap gap-x-5 gap-y-2 text-sm">
                                    <label class="flex items-center gap-2"><input type="checkbox" name="is_header" value="1" @checked($a->is_header)> Akun induk</label>
                                    <label class="flex items-center gap-2"><input type="checkbox" name="is_cash" value="1" @checked($a->is_cash)> Kas & bank</label>
                                    <label class="flex items-center gap-2"><input type="checkbox" name="is_intercompany" value="1" @checked($a->is_intercompany)> Afiliasi (antar-PT)</label>
                                    <label class="flex items-center gap-2"><input type="checkbox" name="contra" value="1" @checked($a->normal !== Coa::normalFor($a->type))> Akun kontra</label>
                                    <label class="flex items-center gap-2"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" @checked($a->is_active)> Aktif</label>
                                    <button class="btn btn-primary btn-sm ml-auto">Simpan</button>
                                </div>
                            </form>
                            <form method="POST" action="{{ route('accounts.destroy', $a) }}" class="mt-2 text-right">@csrf @method('DELETE')<button class="text-xs text-brand-600 hover:underline" data-confirm="Hapus akun {{ $a->name }}?">Hapus akun</button></form>
                        </td></tr>
                        @endif
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endforeach
    </div>
    <div class="space-y-6">
        @if($canManage)
        <form method="POST" action="{{ route('accounts.store') }}" class="card">@csrf
            <div class="card-header"><span class="card-title">Tambah Akun</span></div>
            <div class="card-body space-y-3">
                <div class="grid grid-cols-3 gap-2"><div><label class="label">Kode *</label><input name="code" class="input" required placeholder="5-2035"></div><div class="col-span-2"><label class="label">Jenis *</label><select name="type" class="input">@foreach(Coa::TYPES as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div></div>
                <div><label class="label">Nama akun *</label><input name="name" class="input" required></div>
                <div><label class="label">Keterangan</label><input name="description" class="input"></div>
                <div class="flex flex-wrap gap-x-4 gap-y-2 text-sm">
                    <label class="flex items-center gap-2"><input type="checkbox" name="is_header" value="1"> Akun induk</label>
                    <label class="flex items-center gap-2"><input type="checkbox" name="is_cash" value="1"> Kas & bank</label>
                    <label class="flex items-center gap-2"><input type="checkbox" name="is_intercompany" value="1"> Afiliasi</label>
                    <label class="flex items-center gap-2"><input type="checkbox" name="contra" value="1"> Kontra</label>
                </div>
                <p class="text-[11px] text-slate-500">Induk otomatis ditentukan dari kode (mis. 5-2035 masuk ke 5-2010 Beban Operasional).</p>
                <button class="btn btn-primary w-full">Tambah</button>
            </div>
        </form>
        @endif
        <div class="card card-body text-sm text-slate-600 space-y-2">
            <div class="font-semibold text-slate-800">Cara membaca kode</div>
            <p><b>1</b> Aset · <b>2</b> Liabilitas · <b>3</b> Ekuitas · <b>4</b> Pendapatan · <b>5</b> Beban.</p>
            <p>Satu bagan akun untuk semua PT. Setiap jurnal mencatat PT-nya, jadi tidak perlu akun ganda per perusahaan seperti sistem cabang.</p>
            <p><b>Afiliasi</b> = akun transaksi antar-PT (wajib pilih PT lawan) yang akan dieliminasi saat konsolidasi.</p>
        </div>
    </div>
</div>
@endsection
