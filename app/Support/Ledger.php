<?php

namespace App\Support;

use App\Models\Account;
use App\Models\CashAccount;
use App\Models\Company;
use App\Models\FiscalPeriod;
use App\Models\Journal;
use App\Models\JournalHistory;
use App\Models\JournalLine;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Buku besar double-entry.
 *
 * - Jurnal manual (JU) dibuat sebagai draf, lalu diposting. Yang sudah diposting hanya bisa dibatalkan (void) dengan alasan.
 * - Transaksi kas yang disetujui otomatis menjadi jurnal (nomor "J" + nomor bukti, mis. JKM-PT1-202612-0001);
 *   bila transaksinya diubah/ditolak/dihapus, jurnalnya ikut diperbarui/dibatalkan.
 * - Saldo awal (SA) satu jurnal per perusahaan.
 * - Hanya jurnal "posted" yang dihitung di buku besar & neraca saldo.
 */
class Ledger
{
    public const EPS = 0.004;

    // ----------------------------------------------------------- Periode

    public static function period(string $companyId, $date): ?FiscalPeriod
    {
        $d = Carbon::parse($date);

        return FiscalPeriod::where('company_id', $companyId)->where('year', $d->year)->where('month', $d->month)->first();
    }

    public static function periodStatus(string $companyId, $date): string
    {
        return self::period($companyId, $date)?->status ?? 'open';
    }

    public static function isPeriodClosed(string $companyId, $date): bool
    {
        return self::periodStatus($companyId, $date) !== 'open';
    }

    /** Awal tahun buku yang memuat tanggal $date. */
    public static function fiscalYearStart($date): Carbon
    {
        $d = Carbon::parse($date)->startOfDay();
        $m = max(1, min(12, (int) Settings::get('ledger.fiscal_start_month')));
        $start = Carbon::create($d->year, $m, 1);

        return $start->gt($d) ? $start->subYear() : $start;
    }

    // ----------------------------------------------------------- Penomoran

    public static function nextNumber(Company $company, string $source, $date): string
    {
        $prefix = Journal::PREFIX[$source].'-'.$company->code.'-'.Carbon::parse($date)->format('Ym').'-';

        return DB::transaction(function () use ($prefix) {
            $last = Journal::where('number', 'like', $prefix.'%')->lockForUpdate()->orderByDesc('number')->value('number');
            $n = $last ? ((int) substr($last, -4)) + 1 : 1;

            return $prefix.str_pad((string) $n, 4, '0', STR_PAD_LEFT);
        });
    }

    // ----------------------------------------------------------- Validasi

    /**
     * Bersihkan & periksa baris jurnal. $lines: [['account_id','debit','credit','description','division_id','partner_company_id'], ...]
     * Mengembalikan baris yang valid; melempar ValidationException bila tidak memenuhi aturan.
     */
    public static function cleanLines(Company $company, array $lines, bool $requireBalanced = true): array
    {
        $out = [];
        $accounts = Account::whereIn('id', array_filter(array_column($lines, 'account_id')))->get()->keyBy('id');
        $errors = [];
        foreach (array_values($lines) as $i => $l) {
            $debit = round((float) self::parseNumber($l['debit'] ?? 0), 2);
            $credit = round((float) self::parseNumber($l['credit'] ?? 0), 2);
            if (empty($l['account_id']) && $debit == 0 && $credit == 0) {
                continue; // baris kosong
            }
            $n = $i + 1;
            $acc = $accounts[$l['account_id'] ?? ''] ?? null;
            if (! $acc) {
                $errors["lines.$i.account_id"] = "Baris $n: pilih akun.";

                continue;
            }
            if ($acc->is_header || ! $acc->is_active) {
                $errors["lines.$i.account_id"] = "Baris $n: akun {$acc->code} adalah akun induk/nonaktif, pilih akun rinciannya.";
            }
            if ($debit < 0 || $credit < 0 || ($debit > 0 && $credit > 0) || ($debit == 0 && $credit == 0)) {
                $errors["lines.$i.debit"] = "Baris $n: isi salah satu, debit ATAU kredit (lebih dari 0).";
            }
            $partner = $l['partner_company_id'] ?? null;
            if ($acc->is_intercompany && Settings::get('ledger.require_partner', $company->id) === '1' && ! $partner) {
                $errors["lines.$i.partner_company_id"] = "Baris $n: akun afiliasi {$acc->code} wajib memilih PT lawan.";
            }
            if ($partner && (string) $partner === (string) $company->id) {
                $errors["lines.$i.partner_company_id"] = "Baris $n: PT lawan tidak boleh perusahaan sendiri.";
            }
            $out[] = [
                'account_id' => $acc->id, 'debit' => $debit, 'credit' => $credit,
                'description' => isset($l['description']) ? mb_substr(trim((string) $l['description']), 0, 255) : null,
                'division_id' => $l['division_id'] ?? null ?: null,
                'partner_company_id' => $partner ?: null,
            ];
        }
        if (count($out) < 2 && ! $errors) {
            $errors['lines'] = 'Jurnal minimal 2 baris (satu debit, satu kredit).';
        }
        $d = array_sum(array_column($out, 'debit'));
        $c = array_sum(array_column($out, 'credit'));
        if ($requireBalanced && ! $errors && abs($d - $c) > self::EPS) {
            $errors['lines'] = 'Jurnal belum seimbang: debit '.Finance::rupiah($d).' ≠ kredit '.Finance::rupiah($c).' (selisih '.Finance::rupiah(abs($d - $c)).').';
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        return $out;
    }

    public static function parseNumber($v): float
    {
        if (is_numeric($v)) {
            return (float) $v;
        }
        $s = preg_replace('/[^0-9,.\-]/', '', (string) $v);
        // Format Indonesia: 1.250.000,50
        $s = str_replace('.', '', $s);
        $s = str_replace(',', '.', $s);

        return (float) $s;
    }

    /** Aturan tanggal: bukan perusahaan induk, periode terbuka, tidak melewati batas mundur. */
    public static function assertDateAllowed(Company $company, $date): void
    {
        if ($company->is_holding) {
            throw ValidationException::withMessages(['date' => 'Management Satu Atap tidak mencatat jurnal; pilih salah satu PT.']);
        }
        if (self::isPeriodClosed($company->id, $date)) {
            throw ValidationException::withMessages(['date' => 'Periode '.Carbon::parse($date)->translatedFormat('F Y').' sudah ditutup.']);
        }
        $max = (int) Settings::get('journal.max_backdate_days', $company->id);
        if ($max > 0 && Carbon::parse($date)->lt(today()->subDays($max))) {
            throw ValidationException::withMessages(['date' => "Tanggal jurnal tidak boleh lebih dari $max hari ke belakang."]);
        }
    }

    // ----------------------------------------------------------- Simpan / posting / batal

    /** Simpan draf jurnal manual (baru atau ubah). */
    public static function saveDraft(Company $company, array $data, ?Journal $journal = null, ?User $user = null): Journal
    {
        $user ??= auth()->user();
        self::assertDateAllowed($company, $data['date']);
        $lines = self::cleanLines($company, $data['lines'] ?? [], false);

        return DB::transaction(function () use ($company, $data, $journal, $user, $lines) {
            $source = $journal?->source ?? ($data['source'] ?? 'manual');
            if (! $journal) {
                $journal = Journal::create([
                    'company_id' => $company->id, 'number' => self::nextNumber($company, $source, $data['date']),
                    'date' => $data['date'], 'memo' => $data['memo'] ?? null, 'source' => $source,
                    'status' => 'draft', 'created_by' => $user?->id,
                ]);
                $action = 'created';
            } else {
                if (! $journal->isEditable()) {
                    throw ValidationException::withMessages(['lines' => 'Jurnal ini tidak bisa diubah lagi.']);
                }
                $journal->update(['date' => $data['date'], 'memo' => $data['memo'] ?? null]);
                $action = 'updated';
            }
            self::replaceLines($journal, $lines);
            self::log($journal, $action, $user, null);

            return $journal->fresh('lines');
        });
    }

    public static function post(Journal $journal, ?User $user = null): Journal
    {
        $user ??= auth()->user();
        if ($journal->status !== 'draft') {
            throw ValidationException::withMessages(['lines' => 'Hanya draf yang bisa diposting.']);
        }
        $company = $journal->company;
        self::assertDateAllowed($company, $journal->date);
        if ($user && $journal->created_by === $user->id && ! $user->isSuperAdmin()
            && Settings::get('journal.self_post', $company->id) === '0') {
            throw ValidationException::withMessages(['lines' => 'Jurnal harus diposting oleh pengguna lain (pemisahan tugas).']);
        }
        $lines = $journal->lines->map(fn ($l) => $l->only(['account_id', 'debit', 'credit', 'description', 'division_id', 'partner_company_id']))->all();
        self::cleanLines($company, $lines, true);
        $journal->update(['status' => 'posted', 'posted_by' => $user?->id, 'posted_at' => now()]);
        self::log($journal, 'posted', $user, null);

        return $journal;
    }

    public static function void(Journal $journal, string $reason, ?User $user = null): Journal
    {
        $user ??= auth()->user();
        if ($journal->status !== 'posted') {
            throw ValidationException::withMessages(['reason' => 'Hanya jurnal yang sudah diposting yang bisa dibatalkan.']);
        }
        if ($journal->source === 'cash') {
            throw ValidationException::withMessages(['reason' => 'Jurnal otomatis dari transaksi kas dibatalkan lewat transaksinya.']);
        }
        if (self::isPeriodClosed($journal->company_id, $journal->date)) {
            throw ValidationException::withMessages(['reason' => 'Periode jurnal ini sudah ditutup.']);
        }
        $journal->update(['status' => 'void', 'void_reason' => $reason, 'voided_by' => $user?->id, 'voided_at' => now()]);
        self::log($journal, 'voided', $user, $reason);

        return $journal;
    }

    protected static function replaceLines(Journal $journal, array $lines): void
    {
        $journal->lines()->delete();
        $now = now();
        $rows = [];
        foreach (array_values($lines) as $i => $l) {
            $rows[] = $l + ['id' => (string) \Illuminate\Support\Str::ulid(), 'journal_id' => $journal->id, 'company_id' => $journal->company_id,
                'line_no' => $i + 1, 'created_at' => $now, 'updated_at' => $now];
        }
        if ($rows) {
            JournalLine::insert($rows);
        }
        $journal->update(['total' => array_sum(array_column($lines, 'debit'))]);
        $journal->unsetRelation('lines');
    }

    protected static function log(Journal $journal, string $action, ?User $user, ?string $note): void
    {
        $journal->load('lines.account');
        JournalHistory::create([
            'journal_id' => $journal->id, 'company_id' => $journal->company_id, 'user_id' => $user?->id,
            'action' => $action, 'note' => $note,
            'snapshot' => [
                'date' => $journal->date?->toDateString(), 'memo' => $journal->memo, 'status' => $journal->status,
                'lines' => $journal->lines->map(fn ($l) => [
                    'account' => $l->account?->code.' '.$l->account?->name, 'debit' => (float) $l->debit, 'credit' => (float) $l->credit, 'description' => $l->description,
                ])->all(),
            ],
        ]);
    }

    // ----------------------------------------------------------- Transaksi kas → jurnal otomatis

    public static function cashGlAccount(?CashAccount $cash): ?Account
    {
        if (! $cash) {
            return null;
        }
        if ($cash->account_id && ($a = Account::find($cash->account_id))) {
            return $a;
        }

        return Settings::account(['cash' => 'acc.cash_default', 'bank' => 'acc.bank_default', 'ewallet' => 'acc.ewallet_default'][$cash->type] ?? 'acc.bank_default', $cash->company_id);
    }

    /** Buat / perbarui / batalkan jurnal otomatis dari satu transaksi kas. */
    public static function syncTransaction(Transaction $t, ?User $user = null): ?Journal
    {
        $journal = Journal::where('source', 'cash')->where('source_id', $t->id)->first();
        $lines = $t->exists && $t->status === 'approved' ? self::linesForTransaction($t) : null;

        if (! $lines) {
            if ($journal && $journal->status === 'posted') {
                $journal->update(['status' => 'void', 'void_reason' => $t->exists ? 'Transaksi tidak lagi disetujui.' : 'Transaksi dihapus.', 'voided_by' => $user?->id ?? auth()->id(), 'voided_at' => now()]);
                self::log($journal, 'voided', $user ?? auth()->user(), $journal->void_reason);
            }

            return $journal;
        }

        return DB::transaction(function () use ($t, $journal, $lines, $user) {
            $user ??= auth()->user();
            $memo = Options::TX_TYPE[$t->type].' · '.$t->description;
            if (! $journal) {
                $journal = Journal::create([
                    'company_id' => $t->company_id, 'number' => 'J'.$t->number, 'date' => $t->date, 'memo' => mb_substr($memo, 0, 255),
                    'source' => 'cash', 'source_id' => $t->id, 'status' => 'posted',
                    'created_by' => $t->created_by, 'posted_by' => $t->approved_by ?? $user?->id, 'posted_at' => $t->approved_at ?? now(),
                ]);
                self::replaceLines($journal, $lines);
                self::log($journal, 'posted', $user, 'Otomatis dari transaksi '.$t->number);
            } else {
                $journal->update(['date' => $t->date, 'memo' => mb_substr($memo, 0, 255), 'status' => 'posted', 'void_reason' => null,
                    'voided_by' => null, 'voided_at' => null, 'posted_by' => $t->approved_by ?? $user?->id, 'posted_at' => $t->approved_at ?? now()]);
                self::replaceLines($journal, $lines);
                self::log($journal, 'updated', $user, 'Mengikuti perubahan transaksi '.$t->number);
            }

            return $journal;
        });
    }

    /** Baris jurnal dari transaksi: masuk Dr kas / Cr akun, keluar Dr akun / Cr kas, pindah buku Dr rekening tujuan / Cr rekening asal. */
    public static function linesForTransaction(Transaction $t): ?array
    {
        $amount = round((float) $t->amount, 2);
        $cash = self::cashGlAccount($t->cashAccount ?? CashAccount::find($t->cash_account_id));
        if ($amount <= 0 || ! $cash) {
            return null;
        }
        $desc = mb_substr((string) $t->description, 0, 255);
        $div = $t->division_id;
        if ($t->type === 'transfer') {
            $to = self::cashGlAccount($t->toCashAccount ?? CashAccount::find($t->to_cash_account_id));
            if (! $to) {
                return null;
            }

            return [
                ['account_id' => $to->id, 'debit' => $amount, 'credit' => 0, 'description' => $desc, 'division_id' => null, 'partner_company_id' => null],
                ['account_id' => $cash->id, 'debit' => 0, 'credit' => $amount, 'description' => $desc, 'division_id' => null, 'partner_company_id' => null],
            ];
        }
        $acc = $t->account_id ? Account::find($t->account_id) : null;
        if (! $acc) {
            return null;
        }
        $cashLine = ['account_id' => $cash->id, 'description' => $desc, 'division_id' => null, 'partner_company_id' => null];
        $accLine = ['account_id' => $acc->id, 'description' => $desc, 'division_id' => $div, 'partner_company_id' => null];

        return $t->type === 'in'
            ? [$cashLine + ['debit' => $amount, 'credit' => 0], $accLine + ['debit' => 0, 'credit' => $amount]]
            : [$accLine + ['debit' => $amount, 'credit' => 0], $cashLine + ['debit' => 0, 'credit' => $amount]];
    }

    /** Bangun ulang semua jurnal otomatis dari transaksi (setelah impor massal / upgrade). */
    public static function rebuildCashJournals(?string $companyId = null): int
    {
        $n = 0;
        Transaction::with('cashAccount', 'toCashAccount')
            ->when($companyId, fn ($q) => $q->where('company_id', $companyId))
            ->orderBy('date')->chunkById(500, function ($chunk) use (&$n) {
                foreach ($chunk as $t) {
                    self::syncTransaction($t);
                    $n++;
                }
            });

        return $n;
    }

    // ----------------------------------------------------------- Saldo awal

    public static function openingJournal(string $companyId): ?Journal
    {
        return Journal::where('company_id', $companyId)->where('source', 'opening')->whereIn('status', ['draft', 'posted'])->latest()->first();
    }

    /**
     * Susun baris saldo awal: saldo awal rekening kas (dari Master Rekening) + akun lain yang diisi pengguna;
     * selisihnya ke akun Ekuitas Saldo Awal.
     */
    public static function openingLines(Company $company, array $entries): array
    {
        $lines = [];
        $cashTotals = [];
        foreach (CashAccount::where('company_id', $company->id)->where('opening_balance', '!=', 0)->get() as $c) {
            $gl = self::cashGlAccount($c);
            if ($gl) {
                $cashTotals[$gl->id] = ($cashTotals[$gl->id] ?? 0) + (float) $c->opening_balance;
            }
        }
        foreach ($cashTotals as $accId => $v) {
            $lines[] = ['account_id' => $accId, 'debit' => $v > 0 ? $v : 0, 'credit' => $v < 0 ? -$v : 0, 'description' => 'Saldo awal rekening'];
        }
        $equity = Settings::account('ledger.equity_opening_account');
        foreach ($entries as $e) {
            $d = self::parseNumber($e['debit'] ?? 0);
            $c = self::parseNumber($e['credit'] ?? 0);
            if (empty($e['account_id']) || ($d == 0 && $c == 0) || isset($cashTotals[$e['account_id']]) || $e['account_id'] === $equity?->id) {
                continue;
            }
            $lines[] = ['account_id' => $e['account_id'], 'debit' => $d, 'credit' => $c, 'description' => 'Saldo awal', 'partner_company_id' => $e['partner_company_id'] ?? null];
        }
        $diff = round(array_sum(array_column($lines, 'debit')) - array_sum(array_column($lines, 'credit')), 2);
        if (abs($diff) > self::EPS && $equity) {
            $lines[] = ['account_id' => $equity->id, 'debit' => $diff < 0 ? -$diff : 0, 'credit' => $diff > 0 ? $diff : 0, 'description' => 'Penyeimbang saldo awal'];
        }

        return $lines;
    }

    // ----------------------------------------------------------- Laporan: saldo akun

    /**
     * Saldo per akun per perusahaan untuk neraca saldo.
     * Hasil: [account_id => [company_id => ['open'=>, 'debit'=>, 'credit'=>, 'close'=>]]] (nilai bertanda: debit +, kredit −).
     * Akun laba rugi (pendapatan/beban) dimulai dari 0 di awal tahun buku.
     */
    public static function balances(array $companyIds, $from, $to): array
    {
        $from = Carbon::parse($from)->startOfDay();
        $to = Carbon::parse($to)->startOfDay();
        $fy = self::fiscalYearStart($from)->toDateString();
        $nominal = Account::whereIn('type', ['income', 'expense'])->pluck('id')->flip();

        $base = fn () => JournalLine::query()->join('journals', 'journals.id', '=', 'journal_lines.journal_id')
            ->where('journals.status', 'posted')->whereIn('journal_lines.company_id', $companyIds);

        $out = [];
        // Saldo awal sebelum $from
        $rows = $base()->whereDate('journals.date', '<', $from->toDateString())
            ->selectRaw('journal_lines.account_id, journal_lines.company_id, sum(journal_lines.debit) - sum(journal_lines.credit) as bal')
            ->groupBy('journal_lines.account_id', 'journal_lines.company_id')->get();
        foreach ($rows as $r) {
            if (isset($nominal[$r->account_id])) {
                continue;
            }
            $out[$r->account_id][$r->company_id]['open'] = (float) $r->bal;
        }
        $rows = $base()->whereDate('journals.date', '<', $from->toDateString())->whereDate('journals.date', '>=', $fy)
            ->whereIn('journal_lines.account_id', $nominal->keys())
            ->selectRaw('journal_lines.account_id, journal_lines.company_id, sum(journal_lines.debit) - sum(journal_lines.credit) as bal')
            ->groupBy('journal_lines.account_id', 'journal_lines.company_id')->get();
        foreach ($rows as $r) {
            $out[$r->account_id][$r->company_id]['open'] = (float) $r->bal;
        }
        // Mutasi periode
        $rows = $base()->whereDate('journals.date', '>=', $from->toDateString())->whereDate('journals.date', '<=', $to->toDateString())
            ->selectRaw('journal_lines.account_id, journal_lines.company_id, sum(journal_lines.debit) as d, sum(journal_lines.credit) as c')
            ->groupBy('journal_lines.account_id', 'journal_lines.company_id')->get();
        foreach ($rows as $r) {
            $out[$r->account_id][$r->company_id]['debit'] = (float) $r->d;
            $out[$r->account_id][$r->company_id]['credit'] = (float) $r->c;
        }
        foreach ($out as $a => $byCo) {
            foreach ($byCo as $c => $v) {
                $v += ['open' => 0.0, 'debit' => 0.0, 'credit' => 0.0];
                $v['close'] = $v['open'] + $v['debit'] - $v['credit'];
                $out[$a][$c] = $v;
            }
        }

        return $out;
    }

    /** Mutasi satu akun (buku besar) dengan saldo berjalan. */
    public static function ledger(array $companyIds, Account $account, $from, $to): array
    {
        $from = Carbon::parse($from)->startOfDay();
        $to = Carbon::parse($to)->startOfDay();
        $openQ = JournalLine::query()->join('journals', 'journals.id', '=', 'journal_lines.journal_id')
            ->where('journals.status', 'posted')->whereIn('journal_lines.company_id', $companyIds)
            ->where('journal_lines.account_id', $account->id)->whereDate('journals.date', '<', $from->toDateString());
        if ($account->isNominal()) {
            $openQ->whereDate('journals.date', '>=', self::fiscalYearStart($from)->toDateString());
        }
        $open = (float) $openQ->sum(DB::raw('journal_lines.debit - journal_lines.credit'));

        $lines = JournalLine::query()->with(['journal', 'division', 'partner'])
            ->select('journal_lines.*')->join('journals', 'journals.id', '=', 'journal_lines.journal_id')
            ->where('journals.status', 'posted')->whereIn('journal_lines.company_id', $companyIds)
            ->where('journal_lines.account_id', $account->id)
            ->whereDate('journals.date', '>=', $from->toDateString())->whereDate('journals.date', '<=', $to->toDateString())
            ->orderBy('journals.date')->orderBy('journals.number')->orderBy('journal_lines.line_no')->get();

        $sign = $account->isDebitNormal() ? 1 : -1;
        $run = $open;
        $rows = $lines->map(function ($l) use (&$run, $sign) {
            $run += (float) $l->debit - (float) $l->credit;

            return ['line' => $l, 'balance' => $run * $sign];
        });

        return [
            'open' => $open * $sign, 'rows' => $rows,
            'debit' => (float) $lines->sum('debit'), 'credit' => (float) $lines->sum('credit'), 'close' => $run * $sign,
        ];
    }

    /** Status periode 12 bulan untuk beberapa perusahaan: [company_id => [month => status]]. */
    public static function periodGrid(array $companyIds, int $year): array
    {
        $rows = FiscalPeriod::whereIn('company_id', $companyIds)->where('year', $year)->get();
        $out = [];
        foreach ($companyIds as $id) {
            $out[$id] = array_fill(1, 12, 'open');
        }
        foreach ($rows as $p) {
            $out[$p->company_id][$p->month] = $p->status;
        }

        return $out;
    }

    /** Ringkasan siap-tutup suatu bulan: jumlah draf jurnal & transaksi pending. */
    public static function closeChecklist(string $companyId, int $year, int $month): array
    {
        $from = Carbon::create($year, $month, 1)->toDateString();
        $to = Carbon::create($year, $month, 1)->endOfMonth()->toDateString();
        $drafts = Journal::where('company_id', $companyId)->where('status', 'draft')->whereBetween('date', [$from, $to])->count();
        $pending = Transaction::where('company_id', $companyId)->whereIn('status', ['draft', 'submitted'])->whereBetween('date', [$from, $to])->count();
        $bal = self::balances([$companyId], $from, $to);
        $d = $c = 0.0;
        foreach ($bal as $byCo) {
            foreach ($byCo as $v) {
                $d += $v['debit'];
                $c += $v['credit'];
            }
        }

        return ['drafts' => $drafts, 'pending' => $pending, 'debit' => $d, 'credit' => $c, 'balanced' => abs($d - $c) < 0.01];
    }

    public static function companiesForReport(): Collection
    {
        return Company::where('is_active', true)->where('is_holding', false)->orderBy('code')->get();
    }
}
