<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Jurnal (double-entry): manual, otomatis dari transaksi kas, atau saldo awal. */
class Journal extends Model
{
    use HasUlids;

    public const SOURCE = ['manual' => 'Jurnal Umum', 'cash' => 'Transaksi Kas', 'opening' => 'Saldo Awal'];

    public const PREFIX = ['manual' => 'JU', 'cash' => 'JK', 'opening' => 'SA'];

    public const STATUS = ['draft' => 'Draf', 'posted' => 'Diposting', 'void' => 'Dibatalkan'];

    protected $fillable = ['company_id', 'number', 'date', 'memo', 'source', 'source_id', 'status', 'total', 'void_reason', 'created_by', 'posted_by', 'posted_at', 'voided_by', 'voided_at'];

    protected function casts(): array
    {
        return ['date' => 'date', 'total' => 'decimal:2', 'posted_at' => 'datetime', 'voided_at' => 'datetime'];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(JournalLine::class)->orderBy('line_no');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(JournalHistory::class)->latest();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function poster(): BelongsTo
    {
        return $this->belongsTo(User::class, 'posted_by');
    }

    public function voider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by');
    }

    /** Transaksi kas sumber jurnal otomatis. */
    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class, 'source_id');
    }

    public function isManual(): bool
    {
        return $this->source === 'manual';
    }

    public function isEditable(): bool
    {
        return $this->status === 'draft' && $this->source !== 'cash';
    }
}
