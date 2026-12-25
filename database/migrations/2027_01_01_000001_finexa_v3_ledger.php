<?php

use App\Support\Coa;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Finexa v3 — pembukuan double-entry.
 * - Bagan akun lengkap (aset, liabilitas, ekuitas, pendapatan, beban) bertingkat, satu untuk seluruh grup.
 * - Jurnal umum + baris jurnal + riwayat perubahan.
 * - Periode buku bulanan per perusahaan (tutup / kunci / buka kembali).
 * - Pengaturan 3 tingkat (grup dikunci, default grup boleh di-override, per perusahaan).
 * - Perusahaan: status PKP & kepemilikan; Antares (PT5) ditambahkan bila belum ada.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $t) {
            $t->boolean('is_pkp')->default(false)->after('npwp');
            $t->decimal('ownership_pct', 5, 2)->default(100)->after('is_pkp');
            $t->string('doc_prefix', 10)->nullable()->after('ownership_pct');
        });

        Schema::table('accounts', function (Blueprint $t) {
            $t->foreignUlid('parent_id')->nullable()->after('id')->constrained('accounts')->nullOnDelete();
            $t->string('normal', 6)->default('debit')->after('type'); // debit | credit
            $t->boolean('is_header')->default(false)->after('normal');
            $t->boolean('is_cash')->default(false)->after('is_header');
            $t->boolean('is_intercompany')->default(false)->after('is_cash');
        });

        Schema::table('cash_accounts', function (Blueprint $t) {
            $t->foreignUlid('account_id')->nullable()->after('company_id')->constrained('accounts')->nullOnDelete();
        });

        Schema::create('journals', function (Blueprint $t) {
            $t->ulid('id')->primary();
            $t->foreignUlid('company_id')->constrained()->cascadeOnDelete();
            $t->string('number', 40)->unique();
            $t->date('date');
            $t->string('memo')->nullable();
            $t->string('source', 20)->default('manual'); // manual | cash | opening
            $t->ulid('source_id')->nullable();
            $t->string('status', 10)->default('draft'); // draft | posted | void
            $t->decimal('total', 18, 2)->default(0);
            $t->text('void_reason')->nullable();
            $t->foreignUlid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignUlid('posted_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('posted_at')->nullable();
            $t->foreignUlid('voided_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('voided_at')->nullable();
            $t->timestamps();
            $t->index(['company_id', 'date', 'status']);
            $t->index(['source', 'source_id']);
        });

        Schema::create('journal_lines', function (Blueprint $t) {
            $t->ulid('id')->primary();
            $t->foreignUlid('journal_id')->constrained()->cascadeOnDelete();
            $t->foreignUlid('company_id')->constrained()->cascadeOnDelete();
            $t->foreignUlid('account_id')->constrained('accounts')->restrictOnDelete();
            $t->foreignUlid('division_id')->nullable()->constrained()->nullOnDelete(); // segmen / pusat biaya
            $t->foreignUlid('partner_company_id')->nullable()->constrained('companies')->nullOnDelete(); // PT lawan (afiliasi)
            $t->string('description')->nullable();
            $t->decimal('debit', 18, 2)->default(0);
            $t->decimal('credit', 18, 2)->default(0);
            $t->unsignedSmallInteger('line_no')->default(1);
            $t->timestamps();
            $t->index(['company_id', 'account_id']);
        });

        Schema::create('journal_histories', function (Blueprint $t) {
            $t->ulid('id')->primary();
            $t->foreignUlid('journal_id')->constrained()->cascadeOnDelete();
            $t->foreignUlid('company_id')->constrained()->cascadeOnDelete();
            $t->foreignUlid('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('action', 20); // dibuat | diubah | diposting | dibatalkan
            $t->text('note')->nullable();
            $t->json('snapshot')->nullable();
            $t->timestamps();
        });

        Schema::create('fiscal_periods', function (Blueprint $t) {
            $t->ulid('id')->primary();
            $t->foreignUlid('company_id')->constrained()->cascadeOnDelete();
            $t->unsignedSmallInteger('year');
            $t->unsignedTinyInteger('month');
            $t->string('status', 10)->default('open'); // open | closed | locked
            $t->text('note')->nullable();
            $t->foreignUlid('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('closed_at')->nullable();
            $t->timestamps();
            $t->unique(['company_id', 'year', 'month']);
        });

        Schema::create('settings', function (Blueprint $t) {
            $t->ulid('id')->primary();
            $t->foreignUlid('company_id')->nullable()->constrained()->cascadeOnDelete(); // null = tingkat grup
            $t->string('key', 80);
            $t->text('value')->nullable();
            $t->foreignUlid('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->unique(['company_id', 'key']);
        });

        $this->upgradeData();
    }

    /** Data lama (v2.x): jenis akun lama → jenis baru, bagan akun v3, PKP, Antares. */
    protected function upgradeData(): void
    {
        $now = now();

        // Akun lama: tentukan jenis & saldo normal dari digit pertama kode.
        foreach (DB::table('accounts')->get() as $a) {
            $type = Coa::typeFromCode($a->code, $a->type);
            DB::table('accounts')->where('id', $a->id)->update(['type' => $type, 'normal' => Coa::normalFor($type)]);
        }
        Coa::install();

        // Status PKP sesuai keputusan pemilik: Rasi Bintang, Sigmatel, Fiber Store PKP; Fiberone & Antares bukan.
        foreach (['PT1' => true, 'PT2' => false, 'PT3' => true, 'PT4' => true] as $code => $pkp) {
            DB::table('companies')->where('code', $code)->update(['is_pkp' => $pkp]);
        }
        if (! DB::table('companies')->where('code', 'PT5')->exists() && DB::table('companies')->where('is_holding', true)->exists()) {
            DB::table('companies')->insert([
                'id' => (string) Str::ulid(), 'code' => 'PT5', 'name' => 'PT Antares Bintang Cemerlang', 'short_name' => 'Antares',
                'is_holding' => false, 'is_pkp' => false, 'ownership_pct' => 100, 'theme' => 'antares', 'is_active' => true,
                'letterhead_top' => 40, 'letterhead_bottom' => 25, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
        Schema::dropIfExists('fiscal_periods');
        Schema::dropIfExists('journal_histories');
        Schema::dropIfExists('journal_lines');
        Schema::dropIfExists('journals');
        Schema::table('cash_accounts', fn (Blueprint $t) => $t->dropConstrainedForeignId('account_id'));
        Schema::table('accounts', function (Blueprint $t) {
            $t->dropConstrainedForeignId('parent_id');
            $t->dropColumn(['normal', 'is_header', 'is_cash', 'is_intercompany']);
        });
        Schema::table('companies', fn (Blueprint $t) => $t->dropColumn(['is_pkp', 'ownership_pct', 'doc_prefix']));
    }
};
