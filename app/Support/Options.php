<?php

namespace App\Support;

class Options
{
    public const TX_TYPE = [
        'in' => 'Kas Masuk',
        'out' => 'Kas Keluar',
        'transfer' => 'Pindah Buku',
    ];

    public const TX_STATUS = [
        'draft' => 'Draf',
        'submitted' => 'Menunggu Persetujuan',
        'approved' => 'Disetujui',
        'rejected' => 'Ditolak',
    ];

    public const ACCOUNT_TYPE = Coa::TYPES;

    /** Jenis akun v2 (hanya untuk referensi data lama). */
    public const ACCOUNT_TYPE_OLD = [
        'income' => 'Pendapatan / Penerimaan',
        'expense' => 'Beban / Pengeluaran',
    ];

    public const CASH_TYPE = [
        'cash' => 'Kas Tunai',
        'bank' => 'Rekening Bank',
        'ewallet' => 'E-Wallet / Payment Gateway',
    ];

    public const PAYMENT_METHOD = [
        'tunai' => 'Tunai',
        'transfer' => 'Transfer Bank',
        'qris' => 'QRIS',
        'va' => 'Virtual Account',
        'giro' => 'Cek / Giro',
        'debit' => 'Kartu Debit/Kredit',
        'autodebet' => 'Autodebet',
    ];

    /** Kelas badge Tailwind per nilai. */
    public static function badge(string $value): string
    {
        return match ($value) {
            'draft' => 'bg-slate-100 text-slate-700 ring-slate-200',
            'submitted' => 'bg-amber-50 text-amber-700 ring-amber-200',
            'approved' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
            'rejected' => 'bg-red-50 text-red-700 ring-red-200',
            'in', 'income' => 'bg-teal-50 text-teal-700 ring-teal-200',
            'out', 'expense' => 'bg-orange-50 text-orange-700 ring-orange-200',
            'transfer' => 'bg-sky-50 text-sky-700 ring-sky-200',
            'closed' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
            'open' => 'bg-amber-50 text-amber-700 ring-amber-200',
            default => 'bg-slate-100 text-slate-700 ring-slate-200',
        };
    }

    /** Warna solid (hex) untuk tepi kartu / grafik. */
    public static function tone(string $value): string
    {
        return match ($value) {
            'in', 'income' => '#0d9488', 'approved' => '#059669',
            'out', 'expense' => '#ea580c', 'rejected' => '#e11d48',
            'transfer' => '#0284c7',
            'submitted' => '#d97706',
            default => '#94a3b8',
        };
    }
}
