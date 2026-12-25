@php
    $paper = request('paper', 'f4') === 'a4' ? ['210mm', '297mm'] : ['215mm', '330mm'];
    $top = ($company->letterhead_top ?? 45).'mm';
    $bottom = ($company->letterhead_bottom ?? 35).'mm';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>@yield('title')</title>
    @vite(['resources/css/app.css', 'resources/js/pdf.js'])
    <style>
        @page { size: {{ $paper[0] }} {{ $paper[1] }}; margin: 0; }
        html, body { background: #e5e7eb; }
        /* Setiap halaman = 1 lembar kertas dengan kop sendiri; isi dipecah otomatis per halaman */
        .sheet { width: {{ $paper[0] }}; height: {{ $paper[1] }}; margin: 16px auto; background: #fff; position: relative; overflow: hidden; box-shadow: 0 4px 24px rgba(0,0,0,.12); }
        .kop { position: absolute; inset: 0; width: 100%; height: 100%; z-index: 0; }
        .page-body { position: absolute; left: 0; right: 0; top: {{ $top }}; bottom: {{ $bottom }}; z-index: 1; overflow: hidden; }
        .page-no { position: absolute; right: 20mm; bottom: calc({{ $bottom }} - 7mm); z-index: 1; font-size: 8pt; color: #6b7280; }
        .doc-body { padding: 0 20mm; font-size: 11pt; line-height: 1.55; color: #1f2937; }
        .doc-body > :first-child { margin-top: 0; }
        .doc-body h1 { font-size: 14pt; font-weight: 700; text-align: center; letter-spacing: .02em; }
        .doc-body h2 { font-size: 11.5pt; font-weight: 700; margin: 14px 0 6px; color: #1f2a3d; }
        .doc-body ol { list-style: decimal; padding-left: 6mm; margin: 0; }
        .doc-body ul { list-style: disc; padding-left: 6mm; margin: 0; }
        .doc-body li { padding-left: 1mm; }
        .doc-body table.tbl { width: 100%; border-collapse: collapse; font-size: 10pt; }
        .doc-body table.tbl th, .doc-body table.tbl td { border: 1px solid #9ca3af; padding: 5px 7px; vertical-align: top; text-align: left; }
        .doc-body table.tbl th { background: #e0f1fe; }
        .doc-body table.meta td { padding: 2px 6px 2px 0; vertical-align: top; font-size: 10pt; }
        #source { position: absolute; left: -10000px; top: 0; width: {{ $paper[0] }}; visibility: hidden; }
        .toolbar { position: sticky; top: 0; z-index: 10; }
        @media print {
            html, body { background: #fff; }
            .sheet { margin: 0; box-shadow: none; height: calc({{ $paper[1] }} - 1px); page-break-after: always; break-after: page; }
            .sheet:last-of-type { page-break-after: auto; break-after: auto; }
            .toolbar { display: none; }
            #pages { zoom: 1 !important; }
        }
    </style>
</head>
<body class="font-sans">
    <div class="toolbar bg-white border-b border-slate-200 px-4 py-2 flex flex-wrap items-center gap-2 text-sm" style="padding-top: max(0.5rem, env(safe-area-inset-top))">
        <a href="{{ url()->previous() }}" class="btn btn-outline btn-sm">‹ Kembali</a>
        <span class="text-slate-500">Ukuran kertas:</span>
        <a href="{{ request()->fullUrlWithQuery(['paper' => 'f4']) }}" class="btn btn-sm {{ request('paper', 'f4') === 'f4' ? 'btn-navy' : 'btn-outline' }}">F4</a>
        <a href="{{ request()->fullUrlWithQuery(['paper' => 'a4']) }}" class="btn btn-sm {{ request('paper') === 'a4' ? 'btn-navy' : 'btn-outline' }}">A4</a>
        <span class="text-xs text-slate-400 hidden md:inline {{ false ? 'md:hidden!' : '' }}">Gunakan "Unduh PDF" agar kop &amp; tanda tangan pasti utuh di ukuran {{ strtoupper(request('paper', 'f4')) }}.</span>
        @if(false)
        <button onclick="opsysPrint()" class="btn btn-primary btn-sm ml-auto">Cetak / Simpan PDF</button>
        @else
        <button onclick="opsysPrint()" class="btn btn-outline btn-sm ml-auto"><x-icon name="printer" class="w-4 h-4" /> Cetak</button>
        <button id="btn-pdf" onclick="opsysPdf(this)" class="btn btn-primary btn-sm"><x-icon name="download" class="w-4 h-4" /> Unduh PDF</button>
        @endif
    </div>
    {{-- Sumber isi (tersembunyi); dipecah ke lembar-lembar oleh skrip di bawah --}}
    <div id="source"><div class="doc-body">@yield('content')</div></div>
    <div id="pages"></div>
    <template id="sheet-tpl">
        <div class="sheet"><img class="kop" src="{{ $company->letterheadUrl() }}" alt=""><div class="page-body"><div class="doc-body"></div></div><div class="page-no"></div></div>
    </template>
    <script>
    // Cetak: di aplikasi Android/iOS memakai dialog cetak bawaan HP (bisa "Simpan sebagai PDF")
    function opsysPrint() {
        if (window.OPSYSNative && window.OPSYSNative.print) return window.OPSYSNative.print(document.title);
        if (window.webkit && window.webkit.messageHandlers && window.webkit.messageHandlers.opsysPrint) return window.webkit.messageHandlers.opsysPrint.postMessage(document.title);
        window.print();
    }
    // Unduh PDF: setiap lembar dirender persis ukuran kertas (tidak bergantung pengaturan margin/kertas di dialog cetak)
    async function opsysPdf(btn) {
        const label = btn.innerHTML; btn.disabled = true; btn.textContent = 'Menyiapkan PDF…';
        try { await window.OPSYSPdf.save(@json(['w' => (float) $paper[0], 'h' => (float) $paper[1]]), document.title); }
        catch (e) { console.error(e); alert('PDF gagal dibuat, silakan gunakan tombol Cetak.'); }
        finally { btn.disabled = false; btn.innerHTML = label; }
    }
    (function () {
        const pages = document.getElementById('pages');
        const tpl = document.getElementById('sheet-tpl');
        let body;
        const newPage = () => {
            pages.appendChild(tpl.content.cloneNode(true));
            body = pages.lastElementChild.querySelector('.doc-body');
            return body;
        };
        const fits = () => body.parentElement.scrollHeight <= body.parentElement.clientHeight + 1;
        const moveTrailingHeading = (from) => {
            const last = from.lastElementChild;
            if (last && /^H[1-6]$/.test(last.tagName) && from.children.length > 1) return last;
            return null;
        };
        const nextPage = () => {
            const old = body; const h = moveTrailingHeading(old);
            newPage(); if (h) body.appendChild(h);
        };
        // Pecah tabel per baris / daftar per butir agar bisa lanjut ke halaman berikutnya
        const splitParts = (node) => {
            if (node.tagName === 'TABLE' && node.tBodies.length && !node.classList.contains('avoid-break')) {
                const rows = [...node.tBodies[0].rows];
                if (rows.length < 2) return null;
                const shell = () => { const t = node.cloneNode(true); t.tBodies[0].innerHTML = ''; return [t, t.tBodies[0]]; };
                return { items: rows, shell };
            }
            if ((node.tagName === 'OL' || node.tagName === 'UL') && node.children.length > 1) {
                const items = [...node.children];
                let start = parseInt(node.getAttribute('start') || '1', 10);
                const shell = (i) => { const l = node.cloneNode(false); if (node.tagName === 'OL') l.setAttribute('start', start + i); return [l, l]; };
                return { items, shell };
            }
            if (node.classList.contains('avoid-break') || /^(H[1-6]|IMG|TR)$/.test(node.tagName)) return null;
            // blok berisi beberapa elemen: pecah per elemen anak
            if (node.children.length > 1) {
                return { items: [...node.children], shell: () => { const d = node.cloneNode(false); return [d, d]; } };
            }
            // blok teks panjang: pecah per baris / kalimat agar tidak terpotong di bawah kop
            if (!node.children.length && node.textContent.trim().length > 80) {
                const chunks = node.textContent.split(/(?<=\n)|(?<=[.!?;:])[ \t]+/).filter((c) => c.length);
                if (chunks.length < 2) return null;
                const items = chunks.map((c, k) => document.createTextNode(k && !/\n$/.test(chunks[k - 1]) ? ' ' + c : c));
                return { items, shell: () => { const d = node.cloneNode(false); return [d, d]; } };
            }
            return null;
        };
        const place = (node) => {
            body.appendChild(node);
            if (fits()) return;
            body.removeChild(node);
            const parts = splitParts(node);
            if (!parts) {
                if (body.children.length && node.classList.contains('avoid-break') && body.children.length > 2) {
                    // blok tanda tangan tidak boleh sendirian: bawa serta bagian terakhir (dan judulnya)
                    const old = body; const carry = [old.lastElementChild];
                    const prev = carry[0].previousElementSibling;
                    if (prev && /^H[1-6]$/.test(prev.tagName)) carry.unshift(prev);
                    newPage(); carry.forEach((c) => body.appendChild(c));
                } else if (body.children.length) { nextPage(); }
                body.appendChild(node); // tetap ditaruh meski lebih tinggi dari 1 halaman
                return;
            }
            let i = 0;
            while (i < parts.items.length) {
                const [wrap, holder] = parts.shell(i);
                body.appendChild(wrap);
                let added = 0;
                while (i < parts.items.length) {
                    holder.appendChild(parts.items[i]);
                    if (!fits()) { holder.removeChild(parts.items[i]); break; }
                    i++; added++;
                }
                if (!added) {
                    body.removeChild(wrap);
                    if (body.children.length) { nextPage(); continue; }
                    holder.appendChild(parts.items[i++]); body.appendChild(wrap); // butir tunggal terlalu tinggi
                }
                if (i < parts.items.length) nextPage();
            }
        };
        const paginate = () => {
            pages.innerHTML = '';
            newPage();
            const src = document.querySelector('#source .doc-body');
            [...src.children].map((n) => n.cloneNode(true)).forEach(place);
            const all = pages.querySelectorAll('.sheet');
            if (all.length > 1) all.forEach((s, k) => s.querySelector('.page-no').textContent = 'Halaman ' + (k + 1) + ' dari ' + all.length);
            document.getElementById('source').remove();
            document.body.dataset.paginated = all.length;
            // layar HP: perkecil tampilan lembar agar muat (tidak memengaruhi hasil cetak)
            const fit = () => {
                const w = all[0] ? all[0].offsetWidth : 0;
                pages.style.zoom = (w && innerWidth < w + 32) ? ((innerWidth - 16) / w).toFixed(3) : '';
            };
            fit(); addEventListener('resize', fit);
            addEventListener('beforeprint', () => pages.style.zoom = '');
            addEventListener('afterprint', fit);
        };
        (document.fonts ? document.fonts.ready : Promise.resolve()).then(paginate).then(() => {
            @if(request('auto')) setTimeout(opsysPrint, 300); @endif
        });
    })();
    </script>
</body>
</html>
