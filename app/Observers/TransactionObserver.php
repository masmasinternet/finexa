<?php

namespace App\Observers;

use App\Models\Transaction;
use App\Support\Ledger;

/** Setiap perubahan transaksi kas ikut memperbarui jurnal otomatisnya di buku besar. */
class TransactionObserver
{
    public const FIELDS = ['status', 'date', 'type', 'amount', 'cash_account_id', 'to_cash_account_id', 'account_id', 'division_id', 'description'];

    public function saved(Transaction $t): void
    {
        if ($t->wasRecentlyCreated || $t->wasChanged(self::FIELDS)) {
            Ledger::syncTransaction($t);
        }
    }

    public function deleted(Transaction $t): void
    {
        Ledger::syncTransaction($t);
    }
}
