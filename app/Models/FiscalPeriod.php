<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Periode buku bulanan per perusahaan: open → closed (bisa dibuka manajer) → locked (final). */
class FiscalPeriod extends Model
{
    use HasUlids;

    public const STATUS = ['open' => 'Terbuka', 'closed' => 'Ditutup', 'locked' => 'Dikunci'];

    protected $fillable = ['company_id', 'year', 'month', 'status', 'note', 'closed_by', 'closed_at'];

    protected function casts(): array
    {
        return ['closed_at' => 'datetime', 'year' => 'integer', 'month' => 'integer'];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }
}
