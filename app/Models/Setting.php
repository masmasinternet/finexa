<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

/** Nilai pengaturan: company_id null = tingkat grup (MSA), terisi = khusus perusahaan. */
class Setting extends Model
{
    use HasUlids;

    protected $fillable = ['company_id', 'key', 'value', 'updated_by'];
}
