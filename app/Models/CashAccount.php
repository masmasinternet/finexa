<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Rekening kas / bank / e-wallet milik satu perusahaan. */
class CashAccount extends Model
{
    use HasUlids;

    protected $fillable = ['company_id', 'account_id', 'code', 'name', 'type', 'bank_name', 'account_number', 'account_holder', 'opening_balance', 'opening_date', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'opening_balance' => 'decimal:2', 'opening_date' => 'date'];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /** Akun buku besar (bagan akun) untuk rekening ini. */
    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    /** Saldo sampai dengan akhir tanggal $date (hanya transaksi disetujui). Null = saldo terkini. */
    public function balance($date = null): float
    {
        return (float) $this->opening_balance + \App\Support\Finance::movement([$this->id], null, $date);
    }

    public function label(): string
    {
        return $this->name.($this->account_number ? ' · '.$this->account_number : '');
    }
}
