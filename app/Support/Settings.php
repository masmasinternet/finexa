<?php

namespace App\Support;

use App\Models\Account;
use App\Models\Setting;
use Illuminate\Support\Facades\Schema;

/**
 * Pengaturan 3 tingkat:
 *  A. "group"   — berlaku untuk seluruh grup, hanya diatur MSA, PT tidak bisa mengubah.
 *  B. "default" — MSA menetapkan nilai default; PT boleh mengganti nilainya sendiri (kecuali MSA mengunci).
 *  C. "company" — khusus tiap perusahaan (tidak ada nilai grup).
 *
 * Nilai disimpan di tabel settings: company_id null = nilai grup; terisi = nilai PT.
 * Kunci "lock.<key>" pada tingkat grup = MSA melarang PT mengganti nilai default.
 */
class Settings
{
    /** key => [tingkat, grup menu, label, keterangan, jenis input, nilai bawaan] */
    public const DEFINITIONS = [
        'ledger.equity_opening_account' => ['group', 'Pembukuan', 'Akun penyeimbang saldo awal', 'Selisih saldo awal setiap PT dicatat ke akun ekuitas ini.', 'account:equity', '3-1015'],
        'ledger.retained_earnings_account' => ['group', 'Pembukuan', 'Akun saldo laba', 'Tujuan penutupan laba rugi tahunan.', 'account:equity', '3-1011'],
        'ledger.fiscal_start_month' => ['group', 'Pembukuan', 'Bulan awal tahun buku', 'Seluruh PT memakai tahun buku yang sama agar konsolidasi sejajar.', 'month', '1'],
        'ledger.require_partner' => ['group', 'Pembukuan', 'Akun afiliasi wajib memilih PT lawan', 'Agar transaksi antar-PT bisa dicocokkan dan dieliminasi saat konsolidasi.', 'bool', '1'],

        'acc.cash_default' => ['default', 'Akun Default', 'Akun kas tunai', 'Dipakai rekening jenis kas tunai yang belum dipetakan ke akun.', 'account:cash', '1-1012'],
        'acc.bank_default' => ['default', 'Akun Default', 'Akun bank', 'Dipakai rekening bank yang belum dipetakan ke akun.', 'account:cash', '1-1013'],
        'acc.ewallet_default' => ['default', 'Akun Default', 'Akun dompet digital', 'Dipakai rekening e-wallet / payment gateway yang belum dipetakan.', 'account:cash', '1-1015'],
        'journal.max_backdate_days' => ['default', 'Kontrol', 'Batas jurnal mundur (hari)', 'Jurnal tidak boleh bertanggal lebih lama dari ini (0 = tanpa batas). Periode yang ditutup tetap terkunci.', 'number', '0'],
        'journal.self_post' => ['default', 'Kontrol', 'Pembuat boleh memposting jurnalnya sendiri', 'Matikan bila jurnal harus diposting orang lain (pemisahan tugas).', 'bool', '1'],

        'company.tax_label' => ['company', 'Profil Pajak', 'Keterangan pajak di dokumen', 'Mis. "PKP sejak 2024" atau "Non-PKP". Status PKP sendiri diatur di Master › Perusahaan.', 'text', ''],
        'company.doc_footer' => ['company', 'Dokumen', 'Catatan kaki dokumen cetak', 'Tampil di bawah laporan cetak perusahaan ini.', 'text', ''],
    ];

    public const TIERS = [
        'group' => ['Dikunci grup', 'Diatur MSA untuk seluruh PT.'],
        'default' => ['Default grup', 'MSA menetapkan default, PT boleh menyesuaikan.'],
        'company' => ['Per perusahaan', 'Diatur masing-masing PT.'],
    ];

    protected static ?array $rows = null;

    protected static function rows(): array
    {
        if (self::$rows === null) {
            self::$rows = [];
            if (Schema::hasTable('settings')) {
                foreach (Setting::all() as $s) {
                    self::$rows[(string) $s->company_id][$s->key] = $s->value;
                }
            }
        }

        return self::$rows;
    }

    public static function flush(): void
    {
        self::$rows = null;
    }

    public static function tier(string $key): string
    {
        return self::DEFINITIONS[$key][0] ?? 'group';
    }

    public static function groupValue(string $key): ?string
    {
        return self::rows()[''][$key] ?? (self::DEFINITIONS[$key][5] ?? null);
    }

    public static function companyValue(string $key, ?string $companyId): ?string
    {
        return $companyId ? (self::rows()[$companyId][$key] ?? null) : null;
    }

    public static function isLocked(string $key): bool
    {
        return self::tier($key) === 'group' || (self::tier($key) === 'default' && (self::rows()['']['lock.'.$key] ?? '0') === '1');
    }

    /** Nilai efektif untuk perusahaan (PT override → nilai grup → bawaan). */
    public static function get(string $key, ?string $companyId = null): ?string
    {
        $tier = self::tier($key);
        if ($tier === 'company') {
            return self::companyValue($key, $companyId) ?? (self::DEFINITIONS[$key][5] ?? null);
        }
        if ($tier === 'default' && ! self::isLocked($key)) {
            $own = self::companyValue($key, $companyId);
            if ($own !== null && $own !== '') {
                return $own;
            }
        }

        return self::groupValue($key);
    }

    /** "Default grup" | "Diubah PT" | "Dikunci grup" — untuk label di halaman pengaturan. */
    public static function source(string $key, ?string $companyId): string
    {
        return match (true) {
            self::tier($key) === 'group' => 'Dikunci grup',
            self::tier($key) === 'company' => 'Per perusahaan',
            self::isLocked($key) => 'Dikunci grup',
            self::companyValue($key, $companyId) !== null => 'Diubah PT',
            default => 'Default grup',
        };
    }

    public static function set(string $key, ?string $value, ?string $companyId = null): void
    {
        if ($value === null) {
            Setting::where('key', $key)->where('company_id', $companyId)->delete();
        } else {
            Setting::updateOrCreate(['key' => $key, 'company_id' => $companyId], ['value' => $value, 'updated_by' => auth()->id()]);
        }
        self::flush();
    }

    public static function account(string $key, ?string $companyId = null): ?Account
    {
        $code = self::get($key, $companyId);

        return $code ? Account::where('code', $code)->first() : null;
    }
}
