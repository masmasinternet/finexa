@extends('layouts.app')
@section('title', 'Kebijakan Akses')
@section('subtitle'){{ $company?->name }} · Siapa boleh melakukan apa di setiap fitur. Setiap aturan menetapkan level minimum; level di atasnya otomatis ikut boleh.@endsection
@php
    use App\Support\Level;
    $levelKeys = array_keys($levels);
    $rank = fn ($l) => Level::rank($l);
@endphp
@section('content')
<div class="rounded-2xl border border-navy-100 bg-white/80 px-5 py-4 text-sm text-slate-600 flex flex-wrap items-center gap-x-6 gap-y-2">
    <span class="font-semibold text-navy-900">Urutan level:</span>
    <span>Super Admin › Direktur › Manager › Lead › Senior › Staff › Junior</span>
    <span class="flex items-center gap-1.5"><span class="grid place-items-center w-5 h-5 rounded-full bg-emerald-500 text-white"><x-icon name="check" class="w-3 h-3" /></span> boleh</span>
    <span class="flex items-center gap-1.5"><span class="w-5 h-5 rounded-full bg-slate-100 ring-1 ring-slate-200"></span> tidak boleh</span>
    @unless($canEdit)<span class="ml-auto text-xs text-slate-400">Hanya Super Admin yang dapat mengubah kebijakan.</span>@endunless
</div>

<form method="POST" action="{{ route('policies.update') }}" class="space-y-6">
    @csrf @method('PUT')
    @foreach($groups as $module => $items)
        <div class="card overflow-x-auto">
            <div class="card-header"><span class="card-title">{{ $module }}</span><span class="text-xs text-slate-500">{{ count($items) }} aturan</span></div>
            <table class="table">
                <thead><tr>
                    <th class="min-w-72">Aksi</th>
                    @foreach($levels as $k => $lbl)<th class="text-center w-20">{{ $lbl }}</th>@endforeach
                    <th class="w-48">Minimum (ke atas)</th>
                </tr></thead>
                <tbody>
                @foreach($items as $key => $p)
                    <tr>
                        <td>
                            <div class="font-medium text-navy-900">{{ $p['label'] }}</div>
                            <div class="text-xs text-slate-500">{{ $p['scope'] }}</div>
                            @if($p['value'] !== $p['default'])<div class="text-[11px] text-accent-600 mt-0.5">Diubah · bawaan: {{ Level::label($p['default']) }}</div>@endif
                        </td>
                        @foreach($levelKeys as $lv)
                            @php $ok = $rank($lv) <= $rank($p['value']); @endphp
                            <td class="text-center" data-level-rank="{{ $rank($lv) }}">
                                @if($ok)<span class="inline-grid place-items-center w-6 h-6 rounded-full bg-emerald-500 text-white"><x-icon name="check" class="w-3.5 h-3.5" /></span>
                                @else<span class="inline-block w-6 h-6 rounded-full bg-slate-100 ring-1 ring-slate-200"></span>@endif
                            </td>
                        @endforeach
                        <td>
                            @if($canEdit)
                                <select name="policies[{{ $key }}]" class="input py-1.5! text-sm min-w-36" data-policy-select>
                                    @foreach($levels as $k => $lbl)<option value="{{ $k }}" @selected($p['value'] === $k)>{{ $lbl }}</option>@endforeach
                                </select>
                            @else
                                <span class="badge bg-navy-50 text-navy-700 ring-navy-100">{{ Level::label($p['value']) }} ke atas</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endforeach

    @if($canEdit)
        <div class="sticky bottom-4 z-10 flex flex-wrap justify-end gap-2 rounded-2xl bg-white/90 backdrop-blur border border-slate-200 px-4 py-3 shadow-lg">
            <span class="mr-auto text-sm text-slate-500 self-center">Perubahan berlaku langsung untuk {{ $company?->name }}.</span>
            <button name="reset" value="1" class="btn btn-outline" data-confirm="Kembalikan semua kebijakan ke pengaturan bawaan?">Kembalikan Bawaan</button>
            <button class="btn btn-primary">Simpan Kebijakan</button>
        </div>
    @endif
</form>

<div class="card">
    <div class="card-header"><span class="card-title">Aturan Tetap (tidak dapat diubah)</span></div>
    <ul class="card-body text-sm text-slate-600 space-y-2 list-disc pl-10">
        <li>Data keuangan antar perusahaan selalu terpisah. Super Admin dan pengguna <b>Management Satu Atap (MSA)</b> dapat membuka perusahaan lain; pengguna MSA hanya <b>membaca</b> data perusahaan turunan.</li>
        <li>Super Admin selalu memiliki semua akses.</li>
        <li>Hanya transaksi berstatus <b>Disetujui</b> yang memengaruhi saldo, laporan, dan rekap MSA.</li>
        <li>Transaksi pada tanggal yang sudah <b>tutup buku</b> tidak dapat dicatat, diubah, disetujui, atau dihapus sampai tanggal tsb dibuka kembali.</li>
        <li>Tutup buku hanya bisa dilakukan bila tidak ada transaksi draf / menunggu persetujuan pada tanggal tsb.</li>
        <li>Pencatat selalu boleh mengubah / menghapus draf atau ajuannya sendiri yang belum disetujui.</li>
        <li>Pengguna hanya dapat mengelola pengguna dengan level lebih rendah. Struktur divisi & perusahaan diatur Direktur / Super Admin.</li>
    </ul>
</div>
<script>
// pratinjau langsung: centang ikut berubah saat level minimum dipilih
document.querySelectorAll('[data-policy-select]').forEach((sel) => sel.addEventListener('change', () => {
    const ranks = @json(\App\Support\Level::RANKS);
    const min = ranks[sel.value];
    sel.closest('tr').querySelectorAll('[data-level-rank]').forEach((td) => {
        const ok = +td.dataset.levelRank <= min;
        td.innerHTML = ok ? '<span class="inline-grid place-items-center w-6 h-6 rounded-full bg-emerald-500 text-white"><svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg></span>'
            : '<span class="inline-block w-6 h-6 rounded-full bg-slate-100 ring-1 ring-slate-200"></span>';
    });
}));
</script>
@endsection
