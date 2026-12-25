<?php

namespace Tests\Feature;

use App\Models\CashAccount;
use App\Models\Company;
use App\Models\Transaction;
use App\Models\User;
use App\Support\Access;
use App\Support\Policy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/** v2.0: semua ID berupa ULID acak (tidak bisa ditebak / diurutkan seperti 1, 2, 3 → cegah IDOR). */
class UlidSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_all_primary_keys_are_ulids(): void
    {
        foreach ([User::class, Company::class, CashAccount::class, Transaction::class] as $model) {
            $id = $model::query()->value('id');
            $this->assertNotNull($id, $model);
            $this->assertTrue(Str::isUlid($id), "$model id $id bukan ULID");
            $this->assertFalse(ctype_digit((string) $id));
        }
        foreach (['divisions', 'accounts', 'daily_closings'] as $table) {
            $id = DB::table($table)->value('id');
            if ($id !== null) {
                $this->assertTrue(Str::isUlid($id), "$table id bukan ULID");
            }
        }
    }

    public function test_numeric_ids_are_not_found_and_foreign_ulid_is_blocked(): void
    {
        Access::flush();
        Policy::flush();
        $this->actingAs(User::where('username', 'agha')->firstOrFail());
        foreach (['/transaksi/1', '/transaksi/2/bukti', '/users/1/edit'] as $url) {
            $this->get($url)->assertNotFound();
        }
        // ULID milik perusahaan lain tetap ditolak walau diketahui
        $foreign = Transaction::where('company_id', Company::where('code', 'PT2')->value('id'))->firstOrFail();
        $this->get('/transaksi/'.$foreign->id)->assertNotFound();
    }

    public function test_policy_and_email_code_rows_get_ulids(): void
    {
        $pt1 = Company::where('code', 'PT1')->firstOrFail();
        Policy::set($pt1->id, 'trx.approve', 'manager');
        Policy::set($pt1->id, 'trx.approve', 'lead'); // update, bukan baris baru
        $rows = DB::table('policies')->where('company_id', $pt1->id)->where('key', 'trx.approve')->get();
        $this->assertCount(1, $rows);
        $this->assertSame('lead', $rows[0]->value);
        $this->assertTrue(Str::isUlid($rows[0]->id));

        $this->post('/lupa-password', ['email' => 'agha@finexa.local'])->assertRedirect();
        $this->assertTrue(Str::isUlid(DB::table('email_codes')->value('id')));
    }

    public function test_db_check_command(): void
    {
        $this->artisan('finexa:db-check')->assertExitCode(0);
        $this->artisan('finexa:db-check --ids')->assertExitCode(0);
    }
}
