<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Finexa v1.2 – akun terhubung email perusahaan (sama seperti StarOps v4.4):
 * - companies.email_domains / allow_registration
 * - email_codes: kode verifikasi 6 digit (daftar, reset password, aktivasi)
 * - users.activated_at + password nullable: akun baru dibuat admin, user aktivasi sendiri lewat email
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $t) {
            $t->string('email_domains')->nullable()->after('email');
            $t->boolean('allow_registration')->default(false)->after('email_domains');
        });
        Schema::create('email_codes', function (Blueprint $t) {
            $t->ulid('id')->primary();
            $t->string('email');
            $t->string('purpose', 20); // register | reset | activate
            $t->string('code_hash');
            $t->unsignedTinyInteger('attempts')->default(0);
            $t->timestamp('expires_at');
            $t->timestamp('used_at')->nullable();
            $t->string('ip', 45)->nullable();
            $t->timestamps();
            $t->index(['email', 'purpose']);
        });
        Schema::table('users', function (Blueprint $t) {
            $t->string('password')->nullable()->change();
            $t->timestamp('activated_at')->nullable()->after('email_verified_at');
        });
        // Akun lama sudah punya password: dianggap sudah aktivasi
        DB::table('users')->whereNull('activated_at')->update(['activated_at' => DB::raw('COALESCE(created_at, CURRENT_TIMESTAMP)')]);
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('activated_at'));
        Schema::dropIfExists('email_codes');
        Schema::table('companies', fn (Blueprint $t) => $t->dropColumn(['email_domains', 'allow_registration']));
    }
};
