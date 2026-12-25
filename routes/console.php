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
