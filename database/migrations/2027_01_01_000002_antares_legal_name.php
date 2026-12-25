<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Nama resmi PT5: PT Antares Bintang Cemerlang (sebelumnya tercatat "PT Antares").
return new class extends Migration
{
    public function up(): void
    {
        DB::table('companies')->where('code', 'PT5')->where('name', 'PT Antares')->update(['name' => 'PT Antares Bintang Cemerlang']);
    }

    public function down(): void
    {
        DB::table('companies')->where('code', 'PT5')->where('name', 'PT Antares Bintang Cemerlang')->update(['name' => 'PT Antares']);
    }
};
