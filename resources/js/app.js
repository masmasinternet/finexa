// Interaksi kecil tanpa framework tambahan
document.addEventListener('click', (e) => {
    const toggle = e.target.closest('[data-toggle]');
    if (toggle) {
        e.preventDefault();
        document.querySelectorAll(toggle.dataset.toggle).forEach((el) => el.classList.toggle('hidden'));
    }
    const confirmEl = e.target.closest('[data-confirm]');
    if (confirmEl && !window.confirm(confirmEl.dataset.confirm)) {
        e.preventDefault();
        e.stopImmediatePropagation();
    }
});

// Submit otomatis untuk select/checkbox bertanda data-autosubmit
document.addEventListener('change', (e) => {
    if (e.target.matches('[data-autosubmit]')) e.target.form.submit();
});

// Tutup flash message
setTimeout(() => document.querySelectorAll('[data-flash]').forEach((el) => el.remove()), 5000);

// Tambah/hapus baris dinamis (form SOP)
document.addEventListener('click', (e) => {
    const add = e.target.closest('[data-add-row]');
    if (add) {
        const box = document.querySelector(add.dataset.addRow);
        const rows = box.querySelectorAll('[data-row]');
        const clone = rows[rows.length - 1].cloneNode(true);
        const idx = Date.now();
        clone.querySelectorAll('input, textarea').forEach((el) => {
            el.name = el.name.replace(/\[\d+\]/, `[${idx}]`);
            el.value = '';
        });
        box.appendChild(clone);
        clone.querySelector('input, textarea')?.focus();
    }
    const rm = e.target.closest('[data-remove-row]');
    if (rm) {
        const row = rm.closest('[data-row]');
        const box = row.parentElement;
        if (box.querySelectorAll('[data-row]').length > 1) row.remove();
        else row.querySelectorAll('input, textarea').forEach((el) => (el.value = ''));
    }
});

// Tutup menu dropdown (akun) saat klik di luar atau tekan Esc
document.addEventListener('click', (e) => {
    document.querySelectorAll('[data-dropdown]').forEach((dd) => {
        if (!dd.contains(e.target)) dd.querySelectorAll('[id]').forEach((m) => m.classList.add('hidden'));
    });
});
document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') document.querySelectorAll('[data-dropdown] [id]').forEach((m) => m.classList.add('hidden'));
});

// Di dalam aplikasi iOS/Android: buka tautan "tab baru" di tampilan yang sama
if (/OPSYSApp/.test(navigator.userAgent)) {
    document.addEventListener('click', (e) => {
        const a = e.target.closest('a[target="_blank"]');
        if (a && a.origin === location.origin) a.removeAttribute('target');
    }, true);
}

// Tooltip grafik kas (hover / sentuh)
document.querySelectorAll('[data-flow-chart]').forEach((box) => {
    const tip = box.querySelector('[data-chart-tip]');
    box.addEventListener('mousemove', (e) => {
        const g = e.target.closest('[data-tip]');
        if (!g) { tip.classList.add('hidden'); return; }
        const [d, i, o] = g.dataset.tip.split('|');
        tip.innerHTML = `<div class="font-semibold text-navy-900 mb-1">${d}</div>`
            + `<div class="flex items-center gap-2"><span class="w-2.5 h-2.5 rounded-sm bar-in"></span>Masuk <b class="ml-auto pl-4 tabular-nums">${i}</b></div>`
            + `<div class="flex items-center gap-2"><span class="w-2.5 h-2.5 rounded-sm bar-out"></span>Keluar <b class="ml-auto pl-4 tabular-nums">${o}</b></div>`;
        const r = box.getBoundingClientRect();
        tip.classList.remove('hidden');
        let x = e.clientX - r.left + 14;
        if (x + tip.offsetWidth > r.width) x = e.clientX - r.left - tip.offsetWidth - 14;
        tip.style.left = x + 'px';
        tip.style.top = Math.max(0, e.clientY - r.top - tip.offsetHeight - 8) + 'px';
    });
    box.addEventListener('mouseleave', () => tip.classList.add('hidden'));
});

// Input nominal: format ribuan otomatis (1.250.000)
document.querySelectorAll('input[data-money]').forEach((el) => {
    const fmt = () => {
        const neg = el.value.trim().startsWith('-');
        const [int, dec] = el.value.replace(/[^\d,]/g, '').split(',');
        const s = (int || '').replace(/^0+(?=\d)/, '').replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        el.value = (neg && el.dataset.money === 'signed' ? '-' : '') + s + (dec !== undefined ? ',' + dec.slice(0, 2) : '');
    };
    el.addEventListener('input', fmt);
    fmt();
});

// ======================= Finexa v3: ruang kerja =======================
const esc = (s) => String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

// Rel ikon kiri: klik ikon modul membuka panel ubin; klik di luar / Esc menutup. HP: ☰ membuka rel.
(() => {
    const html = document.documentElement;
    const closePanels = () => {
        document.querySelectorAll('.fx-panel.open').forEach((p) => p.classList.remove('open'));
        document.querySelectorAll('.fx-ri.open').forEach((b) => b.classList.remove('open'));
        html.classList.remove('fx-panel-open');
    };
    document.addEventListener('click', (e) => {
        const b = e.target.closest('[data-mod]');
        if (b) {
            const p = document.querySelector(`[data-panel="${b.dataset.mod}"]`);
            const wasOpen = p.classList.contains('open');
            closePanels();
            if (!wasOpen) { p.classList.add('open'); b.classList.add('open'); html.classList.add('fx-panel-open'); }
            return;
        }
        if (e.target.closest('[data-drawer-open]')) { html.classList.add('fx-side-open'); return; }
        if (e.target.closest('[data-panel-close]')) { closePanels(); return; }
        if (e.target.closest('[data-drawer-close]')) { closePanels(); html.classList.remove('fx-side-open'); return; }
        if (!e.target.closest('.fx-panel')) closePanels();
    });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') { closePanels(); html.classList.remove('fx-side-open'); } });
})();

// Tab ruang kerja: halaman yang pernah dibuka tetap ada sebagai tab (per perusahaan aktif)
(() => {
    const box = document.querySelector('[data-ws-tabs]');
    if (!box) return;
    const body = document.body;
    const key = 'finexa-tabs-' + (body.dataset.wsKey || '');
    const home = body.dataset.wsHome;
    const here = body.dataset.wsUrl;
    const path = (u) => { try { const x = new URL(u, location.origin); return x.pathname; } catch (e) { return u; } };
    let tabs = [];
    try { tabs = JSON.parse(localStorage.getItem(key) || '[]'); } catch (e) {}
    tabs = tabs.filter((t) => t && t.url && path(t.url) !== path(home));
    const cur = path(here);
    if (cur !== path(home)) {
        const i = tabs.findIndex((t) => path(t.url) === cur);
        const item = { title: body.dataset.wsTitle, url: here };
        if (i >= 0) tabs[i] = item; else tabs.push(item);
        while (tabs.length > 12) tabs.shift();
    }
    const save = () => { try { localStorage.setItem(key, JSON.stringify(tabs)); } catch (e) {} };
    const render = () => {
        const homeActive = cur === path(home);
        box.innerHTML = `<a href="${esc(home)}" class="fx-tab ${homeActive ? 'active' : ''}" title="Beranda"><svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12l8.954-8.955a1.126 1.126 0 011.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25"/></svg>Beranda</a>`
            + tabs.map((t, i) => `<a href="${esc(t.url)}" class="fx-tab ${path(t.url) === cur ? 'active' : ''}" data-i="${i}" title="${esc(t.title)}"><span class="truncate">${esc(t.title)}</span><span class="fx-tab-x" data-close="${i}" aria-label="Tutup tab">×</span></a>`).join('')
            + (tabs.length ? '<button type="button" class="ml-auto self-center text-[11.5px] font-medium text-slate-400 hover:text-slate-700 px-2" data-close-all>Tutup semua</button>' : '');
    };
    save();
    render();
    box.addEventListener('click', (e) => {
        const x = e.target.closest('[data-close]');
        if (x) {
            e.preventDefault();
            const i = +x.dataset.close;
            const wasCur = path(tabs[i].url) === cur;
            tabs.splice(i, 1);
            save();
            if (wasCur) location.href = tabs.length ? tabs[Math.min(i, tabs.length - 1)].url : home; else render();
        }
        if (e.target.closest('[data-close-all]')) { tabs = []; save(); if (cur !== path(home)) location.href = home; else render(); }
    });
    box.addEventListener('auxclick', (e) => {
        const a = e.target.closest('[data-i]');
        if (a && e.button === 1) { e.preventDefault(); a.querySelector('[data-close]').click(); }
    });
})();


// Cari menu (Ctrl+K)
(() => {
    const cmd = document.querySelector('[data-cmd]');
    if (!cmd) return;
    const input = cmd.querySelector('[data-cmd-input]');
    const list = cmd.querySelector('[data-cmd-list]');
    let index = [];
    try { index = JSON.parse(cmd.querySelector('[data-cmd-index]').textContent); } catch (e) {}
    let sel = 0; let shown = [];
    const draw = () => {
        const q = input.value.trim().toLowerCase();
        shown = index.filter((i) => !q || (i.label + ' ' + i.module).toLowerCase().includes(q)).slice(0, 30);
        sel = Math.min(sel, Math.max(0, shown.length - 1));
        list.innerHTML = shown.length ? shown.map((i, n) => `<a href="${esc(i.url)}" class="fx-cmd-item ${n === sel ? 'sel' : ''}"><span class="flex-1">${esc(i.label)}</span><span class="text-[11px] text-slate-400">${esc(i.module)}</span></a>`).join('')
            : '<div class="px-4 py-6 text-center text-sm text-slate-400">Menu tidak ditemukan.</div>';
    };
    const open = () => { cmd.classList.add('open'); input.value = ''; sel = 0; draw(); setTimeout(() => input.focus(), 10); };
    const close = () => cmd.classList.remove('open');
    document.addEventListener('click', (e) => {
        if (e.target.closest('[data-cmd-open]')) { e.preventDefault(); open(); }
        else if (cmd.classList.contains('open') && !e.target.closest('.fx-cmd-box')) close();
    });
    document.addEventListener('keydown', (e) => {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); open(); return; }
        if (!cmd.classList.contains('open')) return;
        if (e.key === 'Escape') close();
        if (e.key === 'ArrowDown') { e.preventDefault(); sel = Math.min(sel + 1, shown.length - 1); draw(); }
        if (e.key === 'ArrowUp') { e.preventDefault(); sel = Math.max(sel - 1, 0); draw(); }
        if (e.key === 'Enter' && shown[sel]) { e.preventDefault(); location.href = shown[sel].url; }
    });
    input.addEventListener('input', () => { sel = 0; draw(); });
})();

// Nominal di baris yang ditambahkan belakangan (form jurnal): format ribuan saat diketik
document.addEventListener('input', (e) => {
    const el = e.target.closest('input[data-amount]');
    if (!el) return;
    const [int, dec] = el.value.replace(/[^\d,]/g, '').split(',');
    el.value = (int || '').replace(/^0+(?=\d)/, '').replace(/\B(?=(\d{3})+(?!\d))/g, '.') + (dec !== undefined ? ',' + dec.slice(0, 2) : '');
});

// Form jurnal: tambah/hapus baris, total debit/kredit & selisih langsung
(() => {
    const form = document.querySelector('[data-journal]');
    if (!form) return;
    const body = form.querySelector('[data-lines]');
    const num = (v) => parseFloat(String(v || '').replace(/\./g, '').replace(',', '.')) || 0;
    const fmt = (n) => n.toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 2 });
    const renumber = () => {
        body.querySelectorAll('[data-line]').forEach((tr, i) => {
            tr.querySelector('[data-no]').textContent = i + 1;
            tr.querySelectorAll('[name]').forEach((el) => { el.name = el.name.replace(/lines\[\d+\]/, `lines[${i}]`); });
        });
    };
    const total = () => {
        let d = 0; let c = 0;
        body.querySelectorAll('[data-line]').forEach((tr) => { d += num(tr.querySelector('[data-debit]').value); c += num(tr.querySelector('[data-credit]').value); });
        form.querySelector('[data-total-debit]').textContent = fmt(d);
        form.querySelector('[data-total-credit]').textContent = fmt(c);
        const diff = Math.round((d - c) * 100) / 100;
        const el = form.querySelector('[data-diff]');
        el.textContent = diff === 0 ? (d > 0 ? 'Seimbang ✓' : '—') : 'Selisih ' + fmt(Math.abs(diff));
        el.className = diff === 0 && d > 0 ? 'fx-balance-ok' : 'fx-balance-bad';
        form.querySelectorAll('[data-need-balance]').forEach((b) => { b.disabled = !(diff === 0 && d > 0); });
    };
    form.addEventListener('click', (e) => {
        if (e.target.closest('[data-add-line]')) {
            const last = body.querySelector('[data-line]:last-child');
            const tr = last.cloneNode(true);
            tr.querySelectorAll('input').forEach((el) => { el.value = ''; });
            tr.querySelectorAll('select').forEach((el) => { el.selectedIndex = 0; });
            body.appendChild(tr);
            renumber(); total();
            tr.querySelector('select')?.focus();
        }
        const rm = e.target.closest('[data-remove-line]');
        if (rm) {
            const rows = body.querySelectorAll('[data-line]');
            const tr = rm.closest('[data-line]');
            if (rows.length > 2) tr.remove(); else tr.querySelectorAll('input').forEach((el) => { el.value = ''; });
            renumber(); total();
        }
        const bal = e.target.closest('[data-fill-balance]');
        if (bal) {
            const tr = bal.closest('[data-line]');
            let d = 0; let c = 0;
            body.querySelectorAll('[data-line]').forEach((r) => { if (r !== tr) { d += num(r.querySelector('[data-debit]').value); c += num(r.querySelector('[data-credit]').value); } });
            const diff = Math.round((d - c) * 100) / 100;
            tr.querySelector('[data-debit]').value = diff < 0 ? fmt(-diff) : '';
            tr.querySelector('[data-credit]').value = diff > 0 ? fmt(diff) : '';
            total();
        }
    });
    form.addEventListener('input', (e) => {
        const el = e.target;
        if (el.matches('[data-debit]') && el.value) el.closest('[data-line]').querySelector('[data-credit]').value = '';
        if (el.matches('[data-credit]') && el.value) el.closest('[data-line]').querySelector('[data-debit]').value = '';
        total();
    });
    form.addEventListener('change', (e) => {
        if (e.target.matches('[data-account]')) {
            const opt = e.target.selectedOptions[0];
            const partner = e.target.closest('[data-line]').querySelector('[data-partner]');
            if (partner) partner.closest('[data-partner-wrap]').classList.toggle('opacity-40', !(opt && opt.dataset.ic === '1'));
        }
    });
    total();
})();
