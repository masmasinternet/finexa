<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

/** Transaksi kas harian: kas masuk, kas keluar, atau pindah dana antar rekening. */
class Transaction extends Model
{
    use HasUlids;

    public const PREFIX = ['in' => 'KM', 'out' => 'KK', 'transfer' => 'PB'];

    protected $fillable = [
        'company_id', 'number', 'date', 'type', 'cash_account_id', 'to_cash_account_id', 'account_id', 'division_id',
        'amount', 'description', 'counterparty', 'reference', 'payment_method', 'attachment_path', 'attachment_name',
        'status', 'note', 'created_by', 'approved_by', 'approved_at',
    ];

    protected function casts(): array
    {
        return ['date' => 'date', 'amount' => 'decimal:2', 'approved_at' => 'datetime'];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function cashAccount(): BelongsTo
    {
        return $this->belongsTo(CashAccount::class);
    }

    public function toCashAccount(): BelongsTo
    {
        return $this->belongsTo(CashAccount::class, 'to_cash_account_id');
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /** Nomor bukti: KM-PT1-202612-0001 (KM kas masuk, KK kas keluar, PB pindah buku). */
    public static function nextNumber(Company $company, string $type, $date): string
    {
        $prefix = self::PREFIX[$type].'-'.$company->code.'-'.\Illuminate\Support\Carbon::parse($date)->format('Ym').'-';

        return DB::transaction(function () use ($prefix) {
            $last = self::where('number', 'like', $prefix.'%')->lockForUpdate()->orderByDesc('number')->value('number');
            $n = $last ? ((int) substr($last, -4)) + 1 : 1;

            return $prefix.str_pad((string) $n, 4, '0', STR_PAD_LEFT);
        });
    }

    public function isEditable(): bool
    {
        return in_array($this->status, ['draft', 'submitted', 'rejected'], true);
    }

    /** Nilai bertanda untuk rekening sumber (masuk +, keluar/transfer -). */
    public function signedAmount(): float
    {
        return $this->type === 'in' ? (float) $this->amount : -(float) $this->amount;
    }
}
