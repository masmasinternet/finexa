<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * finexa:db-check            -> uji koneksi ke server database (exit 1 bila gagal)
 * finexa:db-check --users    -> cetak jumlah pengguna (0 bila tabel belum ada)
 * finexa:db-check --ids      -> exit 2 bila database masih memakai ID angka (versi < 2.0)
 */
Artisan::command('finexa:db-check {--users} {--ids}', function () {
    try {
        DB::connection()->getPdo();
    } catch (\Throwable $e) {
        $this->error('  ✗ Gagal terhubung: '.$e->getMessage());

        return 1;
    }
    if ($this->option('users')) {
        $this->line((string) (Schema::hasTable('users') ? DB::table('users')->count() : 0));

        return 0;
    }
    if ($this->option('ids')) {
        if (! Schema::hasTable('users')) {
            return 0;
        }
        $type = strtolower(Schema::getColumnType('users', 'id'));

        return str_contains($type, 'int') ? 2 : 0;
    }
    $c = DB::connection();
    $this->line('  ✓ Terhubung ke '.$c->getDriverName().' '.$c->getConfig('host').'/'.$c->getDatabaseName()
        .' (server '.($c->getPdo()->getAttribute(PDO::ATTR_SERVER_VERSION) ?? '?').')');

    return 0;
})->purpose('Uji koneksi ke server database Finexa');

/*
 * finexa:ledger-sync            -> buat/perbarui jurnal otomatis dari semua transaksi kas (aman diulang)
 * finexa:ledger-sync --opening  -> sekaligus buat draf saldo awal per PT dari saldo awal rekening (bila belum ada)
 * Dipakai setelah upgrade ke v3 dari data v2.x.
 */
Artisan::command('finexa:ledger-sync {--opening}', function () {
    if ($this->option('opening')) {
        foreach (\App\Models\Company::subsidiaries() as $c) {
            if (\App\Support\Ledger::openingJournal($c->id)) {
                $this->line("  {$c->shortName()}: saldo awal sudah ada");

                continue;
            }
            $lines = \App\Support\Ledger::openingLines($c, []);
            if (count($lines) < 2) {
                continue;
            }
            $date = \App\Models\CashAccount::where('company_id', $c->id)->min('opening_date');
            $j = \App\Support\Ledger::saveDraft($c, [
                'date' => \Illuminate\Support\Carbon::parse($date ?: now()->startOfYear())->subDay()->toDateString(),
                'memo' => 'Saldo awal '.$c->shortName(), 'source' => 'opening', 'lines' => $lines,
            ]);
            $this->info("  {$c->shortName()}: draf saldo awal {$j->number} dibuat (periksa & posting di menu Pembukuan › Saldo Awal)");
        }
    }
    $n = \App\Support\Ledger::rebuildCashJournals();
    $this->info("Jurnal otomatis diperbarui dari {$n} transaksi kas.");
})->purpose('Sinkronkan buku besar dengan transaksi kas');
