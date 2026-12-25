<?php

namespace App\Support;

use App\Models\Company;
use App\Models\Division;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Aturan hak akses.
 *
 * - Super Admin        : semua perusahaan, boleh mengubah apa saja.
 * - Pengguna MSA (induk): melihat rekap konsolidasi & boleh membuka (hanya baca) data tiap perusahaan turunan.
 * - Pengguna perusahaan: hanya perusahaannya; kewenangan per aksi mengikuti Kebijakan Akses (App\Support\Policy).
 */
class Access
{
    protected static array $cache = [];

    public static function user(): ?User
    {
        return auth()->user();
    }

    /** Boleh mengganti perusahaan aktif di header. */
    public static function canSwitchCompany(?User $u = null): bool
    {
        $u ??= self::user();

        return $u && ($u->isSuperAdmin() || $u->isHoldingUser());
    }

    public static function companyId(?User $u = null): ?string
    {
        $u ??= self::user();
        if (! $u) {
            return null;
        }
        if (self::canSwitchCompany($u)) {
            $id = session('company_id');
            if ($id && Company::whereKey($id)->exists()) {
                return (string) $id;
            }

            return $u->company_id ?: Company::orderBy('code')->value('id');
        }

        return $u->company_id;
    }

    public static function company(): ?Company
    {
        $id = self::companyId();

        return self::$cache['company.'.$id] ??= Company::find($id);
    }

    public static function flush(): void
    {
        self::$cache = [];
    }

    /** Boleh menulis data perusahaan aktif (pengguna MSA hanya membaca data perusahaan turunan). */
    public static function canWrite(?User $u = null): bool
    {
        $u ??= self::user();

        return $u->isSuperAdmin() || (string) $u->company_id === (string) self::companyId($u);
    }

    /** Perusahaan aktif adalah induk (MSA) — tidak mencatat transaksi, hanya rekap. */
    public static function activeIsHolding(): bool
    {
        return (bool) self::company()?->is_holding;
    }

    /** Hak lihat konsolidasi (diatur pada kebijakan perusahaan MSA). */
    public static function canViewConsolidation(?User $u = null): bool
    {
        $u ??= self::user();
        if ($u->isSuperAdmin()) {
            return true;
        }
        if (! $u->isHoldingUser()) {
            return false;
        }

        return $u->atLeast(Policy::min('consolidation.view', $u->company_id));
    }

    /** Bagan akun berlaku untuk seluruh grup → dikelola oleh MSA. */
    public static function canManageAccounts(?User $u = null): bool
    {
        $u ??= self::user();

        return $u->isSuperAdmin() || ($u->isHoldingUser() && $u->atLeast(Policy::min('master.accounts', $u->company_id)));
    }

    // ----------------------------------------------------------- Organisasi

    /** ID divisi yang boleh dilihat user. */
    public static function divisionIds(?User $u = null): array
    {
        $u ??= self::user();
        $key = 'div.'.$u->id.'.'.self::companyId($u);
        if (isset(self::$cache[$key])) {
            return self::$cache[$key];
        }
        $companyId = self::companyId($u);

        if ($u->allows('data.company_wide') || ! self::canWrite($u)) {
            $ids = Division::where('company_id', $companyId)->pluck('id')->all();
        } elseif ($u->division && $u->allows('data.subdivisions')) {
            $ids = $u->division->descendantIds();
        } else {
            $ids = $u->division_id ? [$u->division_id] : [];
        }

        return self::$cache[$key] = $ids;
    }

    public static function divisions(?User $u = null)
    {
        return Division::with('parent')->whereIn('id', self::divisionIds($u))->orderBy('parent_id')->orderBy('name')->get();
    }

    public static function canManageUsers(?User $u = null): bool
    {
        $u ??= self::user();

        return self::canWrite($u) && $u->allows('users.manage');
    }

    public static function canManageUser(User $target, ?User $u = null): bool
    {
        $u ??= self::user();
        if ($u->isSuperAdmin()) {
            return true;
        }
        if (! self::canManageUsers($u) || $target->company_id != $u->company_id) {
            return false;
        }

        return $target->rank() > $u->rank()
            && ($u->allows('data.company_wide') || in_array($target->division_id, self::divisionIds($u)));
    }

    // ------------------------------------------------------------ Transaksi

    public static function transactionsQuery(?User $u = null): Builder
    {
        $u ??= self::user();
        $q = Transaction::query()->where('company_id', self::companyId($u));
        if ($u->allows('trx.view_company') || ! self::canWrite($u)) {
            return $q;
        }

        return $q->where('created_by', $u->id);
    }

    public static function canViewTx(Transaction $t, ?User $u = null): bool
    {
        return self::transactionsQuery($u)->whereKey($t->id)->exists();
    }

    public static function canCreateTx(?User $u = null): bool
    {
        $u ??= self::user();

        return self::canWrite($u) && ! self::activeIsHolding() && $u->allows('trx.create');
    }

    public static function canApproveAny(?User $u = null): bool
    {
        $u ??= self::user();

        return self::canWrite($u) && ! self::activeIsHolding() && $u->allows('trx.approve');
    }

    public static function canEditTx(Transaction $t, ?User $u = null): bool
    {
        $u ??= self::user();
        if ($t->company_id != self::companyId($u) || ! self::canWrite($u) || Finance::isClosed($t->company_id, $t->date)) {
            return false;
        }
        if ($t->status === 'approved') {
            return $u->allows('trx.approve');
        }

        return $t->created_by == $u->id || $u->allows('trx.approve');
    }

    public static function canApproveTx(Transaction $t, ?User $u = null): bool
    {
        $u ??= self::user();

        return $t->company_id == self::companyId($u) && $t->status === 'submitted'
            && self::canApproveAny($u) && ! Finance::isClosed($t->company_id, $t->date);
    }

    public static function canDeleteTx(Transaction $t, ?User $u = null): bool
    {
        $u ??= self::user();
        if ($t->company_id != self::companyId($u) || ! self::canWrite($u) || Finance::isClosed($t->company_id, $t->date)) {
            return false;
        }
        if ($t->status === 'approved') {
            return $u->allows('trx.delete');
        }

        return $t->created_by == $u->id || $u->allows('trx.approve');
    }

    // ------------------------------------------------------ Tutup buku & master

    public static function canClose(?User $u = null): bool
    {
        $u ??= self::user();

        return self::canWrite($u) && ! self::activeIsHolding() && $u->allows('closing.close');
    }

    public static function canReopen(?User $u = null): bool
    {
        $u ??= self::user();

        return self::canWrite($u) && $u->allows('closing.reopen');
    }

    public static function canManageCash(?User $u = null): bool
    {
        $u ??= self::user();

        return self::canWrite($u) && ! self::activeIsHolding() && $u->allows('cash.manage');
    }

    public static function canViewReports(?User $u = null): bool
    {
        $u ??= self::user();

        return ! self::canWrite($u) || $u->allows('reports.view');
    }

    // ------------------------------------------------------------ Pembukuan (v3)

    /** ?entitas=grup dari menu Konsolidasi: pindah ke tampilan semua PT (MSA). */
    public static function applyEntityParam(): void
    {
        $u = self::user();
        if (request('entitas') === 'grup' && self::canSwitchCompany($u) && self::canViewConsolidation($u)) {
            $h = Company::where('is_holding', true)->value('id');
            if ($h) {
                session(['company_id' => (string) $h]);
                self::flush();
            }
        }
    }

    /** Perusahaan yang dihitung di laporan pembukuan: PT aktif, atau semua PT bila MSA (konsolidasi) aktif. */
    public static function ledgerCompanyIds(?User $u = null): array
    {
        $u ??= self::user();
        if (self::activeIsHolding()) {
            return self::canViewConsolidation($u) ? Company::subsidiaries()->pluck('id')->all() : [];
        }

        return [self::companyId($u)];
    }

    public static function canViewLedger(?User $u = null): bool
    {
        $u ??= self::user();

        return self::activeIsHolding() ? self::canViewConsolidation($u) : self::canViewReports($u);
    }

    public static function canCreateJournal(?User $u = null): bool
    {
        $u ??= self::user();

        return self::canWrite($u) && ! self::activeIsHolding() && $u->allows('journal.create');
    }

    public static function canPostJournal(?User $u = null): bool
    {
        $u ??= self::user();

        return self::canWrite($u) && ! self::activeIsHolding() && $u->allows('journal.post');
    }

    public static function canVoidJournal(?User $u = null): bool
    {
        $u ??= self::user();

        return self::canWrite($u) && ! self::activeIsHolding() && $u->allows('journal.void');
    }

    public static function canClosePeriod(?User $u = null): bool
    {
        $u ??= self::user();

        return self::canWrite($u) && ! self::activeIsHolding() && $u->allows('period.close');
    }

    /** Membuka kembali periode yang ditutup / mengunci final. Periode terkunci hanya bisa dibuka Super Admin. */
    public static function canReopenPeriod(?User $u = null): bool
    {
        $u ??= self::user();

        return self::canWrite($u) && ! self::activeIsHolding() && $u->allows('period.reopen');
    }

    /** Pengaturan tingkat grup (dikunci / default) hanya oleh MSA. */
    public static function canEditGroupSettings(?User $u = null): bool
    {
        $u ??= self::user();

        return $u->isSuperAdmin() || ($u->isHoldingUser() && $u->atLeast(Policy::min('master.accounts', $u->company_id)));
    }

    public static function canEditCompanySettings(?User $u = null): bool
    {
        $u ??= self::user();

        return self::canWrite($u) && ! self::activeIsHolding() && $u->allows('settings.company');
    }
}
