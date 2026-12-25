<?php

namespace Tests\Feature;

use App\Models\CashAccount;
use App\Models\Company;
use App\Models\DailyClosing;
use App\Models\Transaction;
use App\Models\User;
use App\Support\Access;
use App\Support\Finance;
use App\Support\Policy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FinexaTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        Access::flush();
        Policy::flush();
    }

    protected function as(string $username): User
    {
        Access::flush();
        Policy::flush();
        $u = User::where('username', $username)->firstOrFail();
        $this->actingAs($u);

        return $u;
    }

    protected function pt(string $code): Company
    {
        return Company::where('code', $code)->firstOrFail();
    }

    public function test_group_structure_seeded(): void
    {
        $this->assertTrue($this->pt('MSA')->is_holding);
        $this->assertCount(5, Company::subsidiaries());
        $this->assertGreaterThan(20, \App\Models\Account::count());
        $this->assertGreaterThan(0, Transaction::count());
    }

    public function test_portal_msa_redirects_user_to_their_company(): void
    {
        $msa = \App\Models\Company::where('is_holding', true)->first();
        $this->get('/login')->assertOk()->assertSee('FINANCE EXCHANGE ACCOUNTING')->assertSee($msa->name)->assertDontSee('/login?pt=', false);

        // Pengguna PT1 langsung masuk ke data PT Rasi Bintang Perkasa
        $agha = User::where('username', 'agha')->first();
        $this->withSession(['company_id' => $msa->id])
            ->post('/login', ['login' => 'agha@finexa.local', 'password' => 'Password123!'])->assertRedirect('/');
        $this->assertSame($agha->company_id, session('company_id'));
        $this->get('/')->assertOk()->assertSee($agha->company->name);
        $this->post('/logout');

        // Pengguna MSA yang sebelumnya membuka PT lain kembali ke MSA
        $pt2 = \App\Models\Company::where('code', 'PT2')->first();
        $this->withSession(['company_id' => $pt2->id])
            ->post('/login', ['login' => 'direktur.msa@finexa.local', 'password' => 'Password123!'])->assertRedirect('/');
        $this->assertSame($msa->id, session('company_id'));
        $this->post('/logout');

        // Akun pada perusahaan nonaktif tidak bisa masuk
        $pt2->update(['is_active' => false]);
        $this->post('/login', ['login' => 'kasir.pt2@finexa.local', 'password' => 'Password123!'])->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_login_and_all_pages_render_for_each_role(): void
    {
        $this->post('/login', ['login' => 'agha@finexa.local', 'password' => 'Password123!'])->assertRedirect('/');
        $this->post('/logout');

        $pages = ['/', '/transaksi', '/transaksi/baru?type=in', '/transaksi/baru?type=out', '/transaksi/baru?type=transfer', '/persetujuan', '/buku-kas', '/tutup-buku',
            '/laporan/arus-kas', '/laporan/arus-kas?print=1', '/laporan/harian', '/laporan/harian?print=1', '/akun', '/rekening', '/users', '/divisions', '/kebijakan-akses', '/profile'];
        $this->as('agha');
        foreach ($pages as $p) {
            $this->get($p)->assertOk();
        }
        $msaPages = ['/', '/konsolidasi', '/konsolidasi/bulanan', '/konsolidasi/akun', '/konsolidasi/saldo', '/akun', '/users', '/divisions', '/kebijakan-akses'];
        $this->as('direktur.msa');
        foreach ($msaPages as $p) {
            $this->get($p)->assertOk();
        }
        $this->as('admin');
        foreach (array_merge($msaPages, ['/companies']) as $p) {
            $this->get($p)->assertOk();
        }
        foreach (['/konsolidasi/ekspor', '/konsolidasi/ekspor?kind=monthly', '/konsolidasi/ekspor?kind=accounts'] as $p) {
            $this->get($p)->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        }
    }

    public function test_staff_transaction_needs_approval_then_affects_balance(): void
    {
        Storage::fake('local');
        $pt1 = $this->pt('PT1');
        $acc = CashAccount::where('company_id', $pt1->id)->where('code', 'BCA-OPS')->first();
        $before = $acc->balance();

        $this->as('mashitoh');
        $this->post('/transaksi', [
            'type' => 'out', 'date' => now()->toDateString(), 'cash_account_id' => $acc->id,
            'account_id' => \App\Models\Account::where('code', '5-2015')->value('id'),
            'amount' => '1.250.000', 'description' => 'Beli kertas & tinta', 'counterparty' => 'Toko ATK',
            'attachment' => UploadedFile::fake()->image('nota.jpg'),
        ])->assertRedirect();
        $t = Transaction::latest('id')->first();
        $this->assertSame('submitted', $t->status);
        $this->assertEquals(1250000, (float) $t->amount);
        $this->assertStringStartsWith('KK-PT1-'.now()->format('Ym').'-', $t->number);
        $this->assertNotNull($t->attachment_path);
        $this->assertEquals($before, $acc->fresh()->balance());
        $this->get('/transaksi/'.$t->id.'/bukti')->assertOk();

        // staff tidak bisa menyetujui
        $this->post('/transaksi/'.$t->id.'/persetujuan', ['action' => 'approve'])->assertForbidden();

        $this->as('nessa');
        $this->post('/transaksi/'.$t->id.'/persetujuan', ['action' => 'reject'])->assertSessionHasErrors('note');
        $this->post('/transaksi/'.$t->id.'/persetujuan', ['action' => 'approve'])->assertRedirect();
        $this->assertSame('approved', $t->fresh()->status);
        $this->assertEquals($before - 1250000, $acc->fresh()->balance());
    }

    public function test_approver_transaction_is_auto_approved_and_transfer_is_neutral(): void
    {
        $pt1 = $this->pt('PT1');
        $from = CashAccount::where('company_id', $pt1->id)->where('code', 'BRI-TAG')->first();
        $to = CashAccount::where('company_id', $pt1->id)->where('code', 'BCA-OPS')->first();
        $total = Finance::balance($pt1->id);
        $a = $from->balance();
        $b = $to->balance();

        $this->as('nessa');
        $this->post('/transaksi', ['type' => 'transfer', 'date' => now()->toDateString(), 'cash_account_id' => $from->id, 'to_cash_account_id' => $to->id, 'amount' => '5000000', 'description' => 'Pindah dana'])->assertRedirect();
        $t = Transaction::latest('id')->first();
        $this->assertSame('approved', $t->status);
        $this->assertNull($t->account_id);
        $this->assertStringStartsWith('PB-', $t->number);
        $this->assertEquals($a - 5000000, $from->fresh()->balance());
        $this->assertEquals($b + 5000000, $to->fresh()->balance());
        $this->assertEquals($total, Finance::balance($pt1->id));

        // transfer ke rekening yang sama ditolak
        $this->post('/transaksi', ['type' => 'transfer', 'date' => now()->toDateString(), 'cash_account_id' => $from->id, 'to_cash_account_id' => $from->id, 'amount' => '1000', 'description' => 'x'])->assertSessionHasErrors('to_cash_account_id');
        // akun harus sesuai jenis (kas masuk tidak boleh pakai akun beban)
        $this->post('/transaksi', ['type' => 'in', 'date' => now()->toDateString(), 'cash_account_id' => $from->id, 'account_id' => \App\Models\Account::postable()->where('type', 'expense')->value('id'), 'amount' => '1000', 'description' => 'x'])->assertSessionHasErrors('account_id');
    }

    public function test_cannot_use_other_company_cash_account(): void
    {
        $other = CashAccount::where('company_id', $this->pt('PT2')->id)->first();
        $this->as('nessa');
        $this->post('/transaksi', ['type' => 'in', 'date' => now()->toDateString(), 'cash_account_id' => $other->id, 'account_id' => \App\Models\Account::postable()->where('type', 'income')->value('id'), 'amount' => '1000', 'description' => 'x'])
            ->assertSessionHasErrors('cash_account_id');
        $foreign = Transaction::where('company_id', $this->pt('PT2')->id)->first();
        $this->get('/transaksi/'.$foreign->id)->assertNotFound();
    }

    public function test_daily_closing_locks_date_and_feeds_msa_recap(): void
    {
        $pt1 = $this->pt('PT1');
        $date = now()->toDateString();
        $acc = CashAccount::where('company_id', $pt1->id)->first();
        $this->as('mashitoh');
        $this->post('/transaksi', ['type' => 'in', 'date' => $date, 'cash_account_id' => $acc->id, 'account_id' => \App\Models\Account::postable()->where('type', 'income')->value('id'), 'amount' => '750000', 'description' => 'Tagihan pelanggan'])->assertRedirect();
        $this->as('nessa');
        // masih ada transaksi menunggu → tidak boleh tutup
        if (Transaction::where('company_id', $pt1->id)->whereDate('date', $date)->whereIn('status', ['submitted', 'draft'])->exists()) {
            $this->post('/tutup-buku', ['date' => $date])->assertSessionHasErrors('date');
            $this->post('/persetujuan/massal', ['ids' => Transaction::where('company_id', $pt1->id)->where('status', 'submitted')->pluck('id')->all()])->assertRedirect();
        }
        $this->post('/tutup-buku', ['date' => $date, 'note' => 'OK'])->assertRedirect()->assertSessionHasNoErrors();
        $closing = DailyClosing::where('company_id', $pt1->id)->whereDate('date', $date)->first();
        $this->assertNotNull($closing);
        $this->assertEquals(round(Finance::balance($pt1->id, $date), 2), round((float) $closing->closing, 2));

        // tanggal terkunci
        $this->post('/transaksi', ['type' => 'out', 'date' => $date, 'cash_account_id' => $acc->id, 'account_id' => \App\Models\Account::postable()->where('type', 'expense')->value('id'), 'amount' => '1000', 'description' => 'x'])->assertSessionHasErrors('date');
        $t = Transaction::where('company_id', $pt1->id)->whereDate('date', $date)->first();
        $this->delete('/transaksi/'.$t->id)->assertForbidden();

        // MSA melihatnya di rekap harian
        $this->as('staf.msa');
        $this->get('/konsolidasi?date='.$date)->assertOk()->assertSee('PT Rasi Bintang Perkasa')->assertSee('TOTAL GRUP');

        // buka kembali: lead tidak boleh, manager boleh
        $this->as('nessa');
        $this->delete('/tutup-buku/'.$closing->id)->assertForbidden();
        $this->as('agha');
        $this->delete('/tutup-buku/'.$closing->id)->assertRedirect();
        $this->assertFalse(Finance::isClosed($pt1->id, $date));
    }

    public function test_msa_user_reads_subsidiary_but_cannot_write(): void
    {
        $this->as('direktur.msa');
        $this->post('/switch-company', ['company_id' => $this->pt('PT3')->id])->assertRedirect();
        $this->get('/transaksi')->assertOk()->assertSee('Mode baca');
        $this->get('/transaksi/baru')->assertForbidden();
        $this->post('/rekening', ['code' => 'X', 'name' => 'X', 'type' => 'bank', 'opening_balance' => '0', 'opening_date' => now()->toDateString()])->assertForbidden();

        // pengguna anak perusahaan tidak bisa pindah perusahaan / lihat konsolidasi
        $this->as('kasir.pt2');
        $this->post('/switch-company', ['company_id' => $this->pt('PT1')->id])->assertForbidden();
        $this->get('/konsolidasi')->assertForbidden();
    }

    public function test_consolidated_totals_equal_sum_of_companies(): void
    {
        $this->as('admin');
        $from = now()->startOfMonth();
        $to = now();
        $ids = Company::subsidiaries()->pluck('id')->all();
        $by = Finance::totalsByCompany($ids, $from, $to);
        $series = Finance::dailySeries($ids, $from, $to);
        $this->assertEqualsWithDelta(array_sum(array_column($by, 'in')), array_sum(array_column($series, 'in')), 0.01);
        $acc = Finance::totalsByAccount($ids, $from, $to);
        $this->assertEqualsWithDelta(array_sum(array_column($by, 'in')) + array_sum(array_column($by, 'out')), array_sum(array_map('array_sum', $acc)), 0.01);
        $this->get('/konsolidasi/bulanan')->assertOk()->assertSee('Total Grup');
    }

    public function test_accounts_master_only_by_msa_and_cash_accounts_by_manager(): void
    {
        $this->as('agha');
        $this->post('/akun', ['code' => '9-9999', 'name' => 'Uji', 'type' => 'expense'])->assertForbidden();
        $this->post('/rekening', ['code' => 'MDR', 'name' => 'Mandiri Baru', 'type' => 'bank', 'opening_balance' => '10.000.000', 'opening_date' => now()->toDateString()])->assertRedirect();
        $this->assertEquals(10000000, (float) CashAccount::where('code', 'MDR')->value('opening_balance'));

        $this->as('manajer.msa');
        $this->post('/akun', ['code' => '9-9999', 'name' => 'Uji', 'type' => 'expense'])->assertRedirect();
        $id = \App\Models\Account::where('code', '9-9999')->value('id');
        $this->delete('/akun/'.$id)->assertRedirect();
        $this->assertNull(\App\Models\Account::find($id));
    }

    public function test_policy_change_by_super_admin(): void
    {
        $this->as('admin');
        $this->post('/switch-company', ['company_id' => $this->pt('PT1')->id]);
        $this->put('/kebijakan-akses', ['policies' => ['trx.approve' => 'manager']])->assertRedirect();
        $this->as('nessa');
        $this->get('/persetujuan')->assertForbidden();
    }

    public function test_exports_and_cashbook(): void
    {
        $this->as('agha');
        $acc = CashAccount::where('company_id', $this->pt('PT1')->id)->first();
        $this->get('/buku-kas?cash_account_id='.$acc->id)->assertOk()->assertSee($acc->name);
        $this->get('/transaksi/ekspor?type=in')->assertOk();
        $this->get('/laporan/arus-kas/ekspor')->assertOk();
        $this->get('/transaksi?q=gaji&type=out')->assertOk();
    }
}
