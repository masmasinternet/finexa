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

// Ciutkan / lebarkan sidebar (desktop), diingat di browser
const setSidebar = (mini) => {
    document.documentElement.classList.toggle('sb-collapsed', mini);
    try { localStorage.setItem('finexa-sidebar', mini ? 'mini' : 'full'); } catch (e) {}
};
document.addEventListener('click', (e) => {
    if (e.target.closest('[data-sidebar-collapse]')) {
        e.preventDefault();
        setSidebar(!document.documentElement.classList.contains('sb-collapsed'));
    }
});
document.addEventListener('keydown', (e) => {
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'b' && !e.target.closest('input, textarea, select, [contenteditable]')) {
        e.preventDefault();
        setSidebar(!document.documentElement.classList.contains('sb-collapsed'));
    }
});

// Akordeon menu sidebar: membuka satu seksi otomatis menutup seksi lainnya
document.addEventListener('click', (e) => {
    const t = e.target.closest('[data-group-toggle]');
    if (!t) return;
    if (document.documentElement.classList.contains('sb-collapsed') && innerWidth >= 1024) return;
    const g = t.closest('.side-group');
    const open = g.classList.contains('closed');
    document.querySelectorAll('#sidebar .side-group').forEach((x) => {
        const close = x !== g || !open;
        x.classList.toggle('closed', close);
        x.querySelector('[data-group-toggle]').setAttribute('aria-expanded', close ? 'false' : 'true');
    });
});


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

// Sidebar Finexa: grup menu buka/tutup (diingat), dan laci menu di layar kecil
document.addEventListener('click', (e) => {
    const t = e.target.closest('[data-sg-toggle]');
    if (t) {
        const g = t.closest('[data-sg]');
        if (document.documentElement.classList.contains('sb-collapsed') && window.innerWidth >= 1024) {
            const first = g.querySelector('.fs-si');
            if (first) location.href = first.href;
            return;
        }
        g.classList.toggle('open');
        try {
            const st = JSON.parse(localStorage.getItem('finexa-groups') || '{}');
            st[g.dataset.sg] = g.classList.contains('open');
            localStorage.setItem('finexa-groups', JSON.stringify(st));
        } catch (err) {}
    }
    if (e.target.closest('[data-side-open]')) { e.preventDefault(); document.documentElement.classList.add('fs-side-open'); }
    if (e.target.closest('[data-side-close]')) { e.preventDefault(); document.documentElement.classList.remove('fs-side-open'); }
});
try {
    const st = JSON.parse(localStorage.getItem('finexa-groups') || '{}');
    document.querySelectorAll('[data-sg]').forEach((g) => {
        if (st[g.dataset.sg] === true) g.classList.add('open');
        if (st[g.dataset.sg] === false && !g.querySelector('.fs-si.active')) g.classList.remove('open');
    });
} catch (err) {}
document.addEventListener('keydown', (e) => { if (e.key === 'Escape') document.documentElement.classList.remove('fs-side-open'); });
