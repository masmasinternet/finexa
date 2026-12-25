<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Jejak perubahan jurnal (siapa, kapan, apa) — tidak bisa dihapus dari aplikasi. */
class JournalHistory extends Model
{
    use HasUlids;

    public const ACTION = ['created' => 'Dibuat', 'updated' => 'Diubah', 'posted' => 'Diposting', 'voided' => 'Dibatalkan'];

    protected $fillable = ['journal_id', 'company_id', 'user_id', 'action', 'note', 'snapshot'];

    protected function casts(): array
    {
        return ['snapshot' => 'array'];
    }

    public function journal(): BelongsTo
    {
        return $this->belongsTo(Journal::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
