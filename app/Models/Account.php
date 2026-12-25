<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Akun / kategori transaksi (bagan akun grup). */
class Account extends Model
{
    use HasUlids;

    protected $fillable = ['parent_id', 'code', 'name', 'type', 'normal', 'is_header', 'is_cash', 'is_intercompany', 'group', 'description', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'is_header' => 'boolean', 'is_cash' => 'boolean', 'is_intercompany' => 'boolean'];
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Account::class, 'parent_id')->orderBy('code');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(JournalLine::class);
    }

    /** Akun yang boleh dipakai di baris jurnal (bukan akun induk, aktif). */
    public function scopePostable($q)
    {
        return $q->where('is_active', true)->where('is_header', false);
    }

    public function isDebitNormal(): bool
    {
        return $this->normal === 'debit';
    }

    /** Akun laba rugi (pendapatan/beban) — saldonya ditutup ke saldo laba tiap tahun. */
    public function isNominal(): bool
    {
        return in_array($this->type, ['income', 'expense'], true);
    }

    public function label(): string
    {
        return $this->code.' · '.$this->name;
    }
}
