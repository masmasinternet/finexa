<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Finexa – semua tabel memakai ID acak (ULID) agar ID tidak bisa ditebak (cegah IDOR).
 * Struktur grup: 1 induk (Management Satu Atap) + perusahaan turunan,
 * transaksi kas & bank harian per perusahaan, tutup buku harian, dan rekap konsolidasi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('companies', function (Blueprint $t) {
            $t->ulid('id')->primary();
            $t->string('code', 20)->unique();
            $t->string('name');
            $t->string('short_name', 40)->nullable();
            $t->boolean('is_holding')->default(false); // Management Satu Atap (induk / konsolidasi)
            $t->string('theme', 30)->default('rasibintang');
            $t->string('address')->nullable();
            $t->string('phone', 50)->nullable();
            $t->string('email')->nullable();
            $t->string('npwp', 40)->nullable();
            $t->string('logo_path')->nullable();
            $t->string('letterhead_path')->nullable();
            $t->unsignedSmallInteger('letterhead_top')->default(40);
            $t->unsignedSmallInteger('letterhead_bottom')->default(25);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('divisions', function (Blueprint $t) {
            $t->ulid('id')->primary();
            $t->foreignUlid('company_id')->constrained()->cascadeOnDelete();
            $t->foreignUlid('parent_id')->nullable()->constrained('divisions')->nullOnDelete();
            $t->string('code', 30);
            $t->string('name');
            $t->string('type', 20)->default('division'); // department | division
            $t->text('description')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->unique(['company_id', 'code']);
        });

        Schema::table('users', function (Blueprint $t) {
            $t->string('username', 50)->nullable()->unique()->after('name');
            $t->foreignUlid('company_id')->nullable()->after('id')->constrained()->nullOnDelete();
            $t->foreignUlid('division_id')->nullable()->after('company_id')->constrained()->nullOnDelete();
            $t->foreignUlid('supervisor_id')->nullable()->after('division_id')->constrained('users')->nullOnDelete();
            $t->string('level', 20)->default('staff')->after('supervisor_id');
            $t->string('position')->nullable()->after('level');
            $t->string('phone', 50)->nullable()->after('email');
            $t->boolean('is_active')->default(true)->after('password');
            $t->timestamp('last_login_at')->nullable();
        });

        Schema::create('policies', function (Blueprint $t) {
            $t->ulid('id')->primary();
            $t->foreignUlid('company_id')->constrained()->cascadeOnDelete();
            $t->string('key', 60);
            $t->string('value', 30);
            $t->foreignUlid('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->unique(['company_id', 'key']);
        });

        // Bagan akun (Chart of Accounts) seragam untuk seluruh grup agar dapat dikonsolidasi.
        Schema::create('accounts', function (Blueprint $t) {
            $t->ulid('id')->primary();
            $t->string('code', 20)->unique();
            $t->string('name');
            $t->string('type', 20); // income | expense
            $t->string('group')->nullable(); // kelompok, mis. "Pendapatan Usaha", "Beban Operasional"
            $t->text('description')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        // Rekening kas & bank per perusahaan
        Schema::create('cash_accounts', function (Blueprint $t) {
            $t->ulid('id')->primary();
            $t->foreignUlid('company_id')->constrained()->cascadeOnDelete();
            $t->string('code', 20);
            $t->string('name');
            $t->string('type', 20)->default('bank'); // cash | bank | ewallet
            $t->string('bank_name')->nullable();
            $t->string('account_number', 50)->nullable();
            $t->string('account_holder')->nullable();
            $t->decimal('opening_balance', 18, 2)->default(0);
            $t->date('opening_date');
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->unique(['company_id', 'code']);
        });

        Schema::create('transactions', function (Blueprint $t) {
            $t->ulid('id')->primary();
            $t->foreignUlid('company_id')->constrained()->cascadeOnDelete();
            $t->string('number', 40)->unique();
            $t->date('date');
            $t->string('type', 10); // in | out | transfer
            $t->foreignUlid('cash_account_id')->constrained('cash_accounts')->restrictOnDelete();
            $t->foreignUlid('to_cash_account_id')->nullable()->constrained('cash_accounts')->restrictOnDelete();
            $t->foreignUlid('account_id')->nullable()->constrained('accounts')->restrictOnDelete();
            $t->foreignUlid('division_id')->nullable()->constrained()->nullOnDelete(); // pusat biaya
            $t->decimal('amount', 18, 2);
            $t->string('description');
            $t->string('counterparty')->nullable(); // diterima dari / dibayar kepada
            $t->string('reference', 100)->nullable(); // no. bukti / invoice
            $t->string('payment_method', 20)->nullable(); // tunai | transfer | qris | giro ...
            $t->string('attachment_path')->nullable();
            $t->string('attachment_name')->nullable();
            $t->string('status', 20)->default('submitted'); // draft | submitted | approved | rejected
            $t->text('note')->nullable(); // catatan penyetuju / alasan ditolak
            $t->foreignUlid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignUlid('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('approved_at')->nullable();
            $t->timestamps();
            $t->index(['company_id', 'date', 'status']);
            $t->index(['cash_account_id', 'date']);
        });

        // Tutup buku harian: angka dibekukan sebagai snapshot untuk rekap MSA
        Schema::create('daily_closings', function (Blueprint $t) {
            $t->ulid('id')->primary();
            $t->foreignUlid('company_id')->constrained()->cascadeOnDelete();
            $t->date('date');
            $t->decimal('opening', 18, 2)->default(0);
            $t->decimal('income', 18, 2)->default(0);
            $t->decimal('expense', 18, 2)->default(0);
            $t->decimal('closing', 18, 2)->default(0);
            $t->unsignedInteger('tx_count')->default(0);
            $t->text('note')->nullable();
            $t->foreignUlid('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->unique(['company_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_closings');
        Schema::dropIfExists('transactions');
        Schema::dropIfExists('cash_accounts');
        Schema::dropIfExists('accounts');
        Schema::dropIfExists('policies');
        Schema::table('users', function (Blueprint $t) {
            $t->dropConstrainedForeignId('supervisor_id');
            $t->dropConstrainedForeignId('division_id');
            $t->dropConstrainedForeignId('company_id');
            $t->dropColumn(['username', 'level', 'position', 'phone', 'is_active', 'last_login_at']);
        });
        Schema::dropIfExists('divisions');
        Schema::dropIfExists('companies');
    }
};
