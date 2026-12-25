<?php

namespace App\Support;

use App\Models\Transaction;

/**
 * Menu modul Finexa v3: bar modul (Beranda · Kas & Bank · Pembukuan · Laporan · Konsolidasi · Pengaturan).
 * Tiap modul membuka panel berisi ubin yang dikelompokkan: ALUR (berurutan, bernomor), KONTROL, MASTER.
 * Ubin: ['label','icon','url','active'(bool),'desc','badge'(int|null),'soon'(bool)].
 */
class Menu
{
    public static function modules(): array
    {
        $u = auth()->user();
        $is = fn (...$p) => request()->routeIs(...$p);
        $holding = Access::activeIsHolding();
        $pending = Access::canApproveAny() ? Transaction::where('company_id', Access::companyId())->where('status', 'submitted')->count() : 0;
        $tile = fn ($label, $icon, $url, $active, $desc, $badge = null, $soon = false) => compact('label', 'icon', 'url', 'active', 'desc', 'badge', 'soon');
        $type = request('type');

        $mods = [];
        $mods[] = ['key' => 'home', 'label' => 'Beranda', 'icon' => 'home', 'url' => route('dashboard'), 'active' => $is('dashboard'), 'groups' => []];

        if (! $holding) {
            $mods[] = ['key' => 'cash', 'label' => 'Kas & Bank', 'icon' => 'cash', 'active' => $is('transactions.*', 'cash-accounts.*', 'cashbook', 'closings.*'), 'groups' => [
                ['title' => 'Alur — berurutan', 'flow' => true, 'items' => array_values(array_filter([
                    Access::canCreateTx() ? $tile('Kas Masuk', 'in', route('transactions.create', ['type' => 'in']), $is('transactions.create') && $type === 'in', 'Catat penerimaan uang') : null,
                    Access::canCreateTx() ? $tile('Kas Keluar', 'out', route('transactions.create', ['type' => 'out']), $is('transactions.create') && ! in_array($type, ['in', 'transfer'], true), 'Catat pembayaran / biaya') : null,
                    Access::canCreateTx() ? $tile('Pindah Buku', 'swap', route('transactions.create', ['type' => 'transfer']), $is('transactions.create') && $type === 'transfer', 'Antar rekening sendiri') : null,
                    Access::canApproveAny() ? $tile('Persetujuan', 'check', route('transactions.approvals'), $is('transactions.approvals'), 'Setujui → otomatis terjurnal', $pending) : null,
                    $tile('Tutup Buku Harian', 'lock', route('closings.index'), $is('closings.*'), 'Kunci transaksi per tanggal'),
                ]))],
                ['title' => 'Kontrol', 'items' => array_values(array_filter([
                    $tile('Daftar Transaksi', 'list', route('transactions.index'), $is('transactions.index', 'transactions.show', 'transactions.edit'), 'Cari & filter transaksi kas'),
                    Access::canViewReports() ? $tile('Buku Kas / Mutasi', 'book', route('cashbook'), $is('cashbook'), 'Mutasi per rekening') : null,
                ]))],
                ['title' => 'Master', 'items' => [
                    $tile('Rekening Kas & Bank', 'bank', route('cash-accounts.index'), $is('cash-accounts.*'), 'Rekening, saldo awal & akun buku besar'),
                ]],
            ]];
        }

        if (Access::canViewLedger() || Access::canCreateJournal()) {
            $mods[] = ['key' => 'gl', 'label' => 'Pembukuan', 'icon' => 'journal', 'active' => $is('journals.*', 'ledger.*', 'opening.*', 'periods.*', 'accounts.*'), 'groups' => [
                ['title' => 'Alur — berurutan', 'flow' => true, 'items' => array_values(array_filter([
                    ! $holding ? $tile('Saldo Awal', 'flag', route('opening.edit'), $is('opening.*'), 'Saldo pembukaan per akun') : null,
                    Access::canCreateJournal() ? $tile('Jurnal Umum Baru', 'journal', route('journals.create'), $is('journals.create'), 'Debit = kredit, simpan draf') : null,
                    $tile('Daftar & Posting Jurnal', 'list', route('journals.index'), $is('journals.index', 'journals.show', 'journals.edit'), 'Posting draf ke buku besar'),
                    $tile('Tutup Buku Bulanan', 'lock', route('periods.index'), $is('periods.*'), $holding ? 'Status tutup buku semua PT' : 'Kunci periode per bulan'),
                ]))],
                ['title' => 'Kontrol', 'items' => [
                    $tile('Buku Besar', 'book', route('ledger.book'), $is('ledger.book'), 'Mutasi & saldo berjalan per akun'),
                    $tile('Neraca Saldo', 'scale', route('ledger.trial'), $is('ledger.trial'), $holding ? 'Per PT berdampingan + total grup' : 'Saldo awal, mutasi, saldo akhir'),
                    $tile('Riwayat Jurnal', 'history', route('journals.history'), $is('journals.history'), 'Siapa mengubah apa & kapan'),
                ]],
                ['title' => 'Master', 'items' => [
                    $tile('Bagan Akun', 'sitemap', route('accounts.index'), $is('accounts.*'), 'Satu bagan akun untuk seluruh grup'),
                ]],
            ]];
        }

        $reports = [];
        if (! $holding && Access::canViewReports()) {
            $reports[] = ['title' => 'Laporan kas', 'items' => [
                $tile('Laporan Kas Harian', 'doc', route('reports.daily'), $is('reports.daily'), 'Posisi kas per tanggal'),
                $tile('Penerimaan & Pengeluaran', 'chart', route('reports.cashflow'), $is('reports.cashflow'), 'Rekap per akun'),
            ]];
        }
        if (Access::canViewLedger()) {
            $reports[] = ['title' => 'Laporan keuangan', 'items' => [
                $tile('Neraca Saldo', 'scale', route('ledger.trial'), false, 'Dasar semua laporan keuangan'),
                $tile('Laba Rugi', 'chart', '#', false, 'Tahap 2', null, true),
                $tile('Neraca', 'scale', '#', false, 'Tahap 2', null, true),
                $tile('Perubahan Ekuitas', 'layers', '#', false, 'Tahap 2', null, true),
                $tile('Arus Kas (SAK)', 'swap', '#', false, 'Tahap 2', null, true),
                $tile('Catatan atas Lap. Keuangan', 'doc', '#', false, 'Tahap 2', null, true),
            ]];
        }
        if ($reports) {
            $mods[] = ['key' => 'rpt', 'label' => 'Laporan', 'icon' => 'chart', 'active' => $is('reports.*'), 'groups' => $reports];
        }

        if (Access::canViewConsolidation()) {
            $mods[] = ['key' => 'msa', 'label' => 'Konsolidasi', 'icon' => 'layers', 'active' => $is('consolidation.*'), 'groups' => [
                ['title' => 'Rekap kas grup', 'items' => [
                    $tile('Rekap Harian Grup', 'calendar', route('consolidation.daily'), $is('consolidation.daily'), 'Kas masuk & keluar 5 PT'),
                    $tile('Rekap Bulanan', 'table', route('consolidation.monthly'), $is('consolidation.monthly'), 'Per bulan per PT'),
                    $tile('Rekap per Akun', 'chart', route('consolidation.accounts'), $is('consolidation.accounts'), 'Akun × PT'),
                    $tile('Saldo Kas & Bank Grup', 'bank', route('consolidation.balances'), $is('consolidation.balances'), 'Posisi kas semua PT'),
                ]],
                ['title' => 'Pembukuan grup', 'items' => [
                    $tile('Neraca Saldo Gabungan', 'scale', route('ledger.trial', ['entitas' => 'grup']), false, 'Kolom per PT + total'),
                    $tile('Status Tutup Buku', 'lock', route('periods.index', ['entitas' => 'grup']), false, 'Bulan yang sudah ditutup tiap PT'),
                    $tile('Eliminasi Antar-PT', 'swap', '#', false, 'Tahap 2', null, true),
                ]],
            ]];
        }

        $settings = array_values(array_filter([
            $tile('Pengaturan Pembukuan', 'cog', route('settings.index'), $is('settings.*'), 'Dikunci grup · default grup · per PT'),
            $u->isSuperAdmin() ? $tile('Perusahaan & Logo', 'building', route('companies.index'), $is('companies.*'), 'Profil, NPWP, status PKP') : null,
            ($u->atLeast('lead') || ! Access::canWrite()) ? $tile('Pengguna', 'users', route('users.index'), $is('users.*'), 'Akun & level') : null,
            ($u->atLeast('lead') || ! Access::canWrite()) ? $tile('Struktur Divisi', 'sitemap', route('divisions.index'), $is('divisions.*'), 'Divisi = pusat biaya') : null,
            ($u->atLeast('lead') || ! Access::canWrite()) ? $tile('Kebijakan Akses', 'shield', route('policies.index'), $is('policies.*'), 'Siapa boleh apa') : null,
        ]));
        $mods[] = ['key' => 'set', 'label' => 'Pengaturan', 'icon' => 'cog', 'active' => $is('settings.*', 'companies.*', 'users.*', 'divisions.*', 'policies.*', 'profile.*'), 'groups' => [
            ['title' => 'Pengaturan', 'items' => $settings],
        ]];

        // Ikon ilustrasi dua warna per ubin & per modul (komponen <x-art>)
        foreach ($mods as &$m) {
            $m['art'] = self::MODULE_ART[$m['key']] ?? 'doc';
            foreach ($m['groups'] as &$g) {
                foreach ($g['items'] as &$it) {
                    $it['art'] = self::ART[$it['label'].'|'.$m['key']] ?? self::ART[$it['label']] ?? 'doc';
                }
                unset($it);
            }
            unset($g);
        }
        unset($m);

        return $mods;
    }

    public const MODULE_ART = ['home' => 'home', 'cash' => 'money', 'gl' => 'journal-new', 'rpt' => 'pnl', 'msa' => 'layers', 'set' => 'settings'];

    public const ART = [
        'Kas Masuk' => 'cash-in', 'Kas Keluar' => 'cash-out', 'Pindah Buku' => 'transfer', 'Persetujuan' => 'approve',
        'Tutup Buku Harian' => 'close-day', 'Daftar Transaksi' => 'tx-list', 'Buku Kas / Mutasi' => 'cashbook', 'Rekening Kas & Bank' => 'bank',
        'Saldo Awal' => 'opening', 'Jurnal Umum Baru' => 'journal-new', 'Daftar & Posting Jurnal' => 'posting', 'Tutup Buku Bulanan' => 'close-month',
        'Buku Besar' => 'ledger', 'Neraca Saldo' => 'trial', 'Riwayat Jurnal' => 'history', 'Bagan Akun' => 'coa',
        'Laporan Kas Harian' => 'daily-report', 'Penerimaan & Pengeluaran' => 'in-out', 'Laba Rugi' => 'pnl', 'Neraca' => 'balance-sheet',
        'Perubahan Ekuitas' => 'equity', 'Arus Kas (SAK)' => 'cashflow', 'Catatan atas Lap. Keuangan' => 'notes',
        'Rekap Harian Grup' => 'group-daily', 'Rekap Bulanan' => 'group-monthly', 'Rekap per Akun' => 'group-accounts', 'Saldo Kas & Bank Grup' => 'group-bank',
        'Neraca Saldo Gabungan' => 'group-trial', 'Status Tutup Buku' => 'group-close', 'Eliminasi Antar-PT' => 'elimination',
        'Pengaturan Pembukuan' => 'settings', 'Perusahaan & Logo' => 'company', 'Pengguna' => 'users', 'Struktur Divisi' => 'divisions', 'Kebijakan Akses' => 'policy',
    ];

    /** Ubin aktif (untuk judul tab ruang kerja & remah roti). */
    public static function current(array $mods): array
    {
        foreach ($mods as $m) {
            foreach ($m['groups'] as $g) {
                foreach ($g['items'] as $it) {
                    if ($it['active']) {
                        return [$m, $it];
                    }
                }
            }
            if ($m['active']) {
                return [$m, null];
            }
        }

        return [null, null];
    }

    /** Daftar datar untuk pencarian menu (Ctrl+K). */
    public static function searchIndex(array $mods): array
    {
        $out = [];
        foreach ($mods as $m) {
            if (! $m['groups']) {
                $out[] = ['label' => $m['label'], 'module' => '', 'url' => $m['url'], 'icon' => $m['icon']];
            }
            foreach ($m['groups'] as $g) {
                foreach ($g['items'] as $it) {
                    if (! $it['soon']) {
                        $out[] = ['label' => $it['label'], 'module' => $m['label'], 'url' => $it['url'], 'icon' => $it['icon']];
                    }
                }
            }
        }

        return $out;
    }
}
