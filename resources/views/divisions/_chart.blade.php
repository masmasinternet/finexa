@php
    $lv = fn ($u) => $u->levelLabel();
    $node = function ($d) use ($members) {
        $m = $members->get($d->id, collect());
        return ['m' => $m, 'head' => $m->firstWhere('level', 'manager') ?? $m->firstWhere('level', 'lead')];
    };
@endphp
@if($canManage)
<div id="div-new-wrap" class="hidden card">
    <div class="card-header"><span class="card-title">Tambah Departemen / Divisi</span></div>
    @include('divisions._form', ['d' => new \App\Models\Division(['type' => 'division']), 'id' => 'div-new', 'show' => true])
</div>
@endif
<div class="card overflow-hidden">
    <div class="flex flex-wrap items-center gap-2 px-5 py-3 border-b border-slate-100">
        <span class="card-title">Bagan Organisasi</span>
        <span class="text-xs text-slate-400 hidden sm:inline">dibuat otomatis dari data divisi &amp; pengguna</span>
        <div class="ml-auto flex items-center gap-1">
            <button type="button" class="btn btn-outline btn-sm !px-2.5" data-org-zoom="-0.1" title="Perkecil">−</button>
            <button type="button" class="btn btn-outline btn-sm" data-org-zoom="fit" title="Sesuaikan lebar">Pas</button>
            <button type="button" class="btn btn-outline btn-sm !px-2.5" data-org-zoom="0.1" title="Perbesar">+</button>
            <button type="button" class="btn btn-soft btn-sm" data-org-png><x-icon name="download" class="w-4 h-4" /> Gambar</button>
        </div>
    </div>
    <div id="org-scroll" class="overflow-auto bg-[radial-gradient(circle,_var(--color-navy-100)_1px,_transparent_1px)] [background-size:18px_18px]">
        <div id="org" class="org inline-block min-w-full px-8 py-8">
            <ul>
                <li>
                    <div class="org-node org-top">
                        <div class="org-bar"></div>
                        <div class="px-4 pt-3 pb-3">
                            <div class="text-[10px] font-semibold uppercase tracking-[0.14em] text-white/70">Perusahaan</div>
                            <div class="font-semibold leading-snug">{{ $company?->name }}</div>
                            @forelse($directors as $dir)
                                <div class="mt-2 flex items-center gap-2 text-left"><span class="avatar !bg-white/20 !from-transparent !to-transparent !text-white !ring-white/30">{{ $dir->initials() }}</span><span class="min-w-0"><span class="block text-xs font-medium truncate">{{ $dir->name }}</span><span class="block text-[10px] text-white/70">{{ $dir->position ?: 'Direktur' }}</span></span></div>
                            @empty
                                <div class="mt-1 text-[11px] text-white/70">Direktur belum diisi</div>
                            @endforelse
                        </div>
                    </div>
                    @if($roots->isNotEmpty())
                    <ul>
                        @foreach($roots as $root)
                            @include('divisions._chart-node', ['d' => $root, 'depth' => 0])
                        @endforeach
                    </ul>
                    @endif
                </li>
            </ul>
        </div>
    </div>
    <div class="flex flex-wrap gap-4 px-5 py-3 border-t border-slate-100 text-[11px] text-slate-500">
        <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded bg-gradient-to-r from-navy-700 to-navy-500"></span>Departemen</span>
        <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded bg-gradient-to-r from-brand-500 to-accent-500"></span>Divisi</span>
        <span>Klik kotak untuk melihat anggota. Bagan berubah otomatis saat divisi atau pengguna diubah.</span>
    </div>
</div>
@vite('resources/js/pdf.js')
<script>
(() => {
    const org = document.getElementById('org'), box = document.getElementById('org-scroll');
    let z = parseFloat(localStorage.getItem('finexa-org-zoom') || '0') || 0;
    const apply = () => { org.style.zoom = z; };
    const fit = () => { org.style.zoom = 1; const w = org.scrollWidth; z = Math.max(0.6, Math.min(1, (box.clientWidth - 8) / w)); apply(); };
    z ? apply() : fit();
    document.querySelectorAll('[data-org-zoom]').forEach((b) => b.addEventListener('click', () => {
        const v = b.dataset.orgZoom;
        if (v === 'fit') { fit(); localStorage.removeItem('finexa-org-zoom'); return; }
        z = Math.max(0.3, Math.min(1.6, (z || 1) + parseFloat(v))); apply(); localStorage.setItem('finexa-org-zoom', z);
    }));
    document.querySelector('[data-org-png]').addEventListener('click', async (e) => {
        const btn = e.currentTarget, old = btn.innerHTML; btn.disabled = true; btn.textContent = 'Menyiapkan…';
        const prev = org.style.zoom; org.style.zoom = 1;
        try { await window.OPSYSPdf.png(org, @json('Bagan Organisasi - '.($company?->name ?? 'Finexa'))); }
        finally { org.style.zoom = prev; btn.disabled = false; btn.innerHTML = old; }
    });
})();
</script>
