<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Akun / kategori transaksi (bagan akun grup). */
class Account extends Model
{
    use HasUlids;

    protected $fillable = ['code', 'name', 'type', 'group', 'description', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function label(): string
    {
        return $this->code.' · '.$this->name;
    }
}
