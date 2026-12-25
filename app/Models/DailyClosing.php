<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailyClosing extends Model
{
    use HasUlids;

    protected $fillable = ['company_id', 'date', 'opening', 'income', 'expense', 'closing', 'tx_count', 'note', 'closed_by'];

    protected function casts(): array
    {
        return ['date' => 'date', 'opening' => 'decimal:2', 'income' => 'decimal:2', 'expense' => 'decimal:2', 'closing' => 'decimal:2'];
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
