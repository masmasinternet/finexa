<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\CashAccount;
use App\Models\Company;
use App\Models\FiscalPeriod;
use App\Models\Journal;
use App\Models\Transaction;
use App\Models\User;
use App\Support\Access;
use App\Support\Finance;
use App\Support\Ledger;
use App\Support\Policy;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Finexa v3: pembukuan double-entry, tutup buku bulanan, pengaturan 3 tingkat, tampilan baru. */
class LedgerTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        Access::flush();
        Policy::flush();
        Settings::flush();
    }

    protected function as(string $username, ?string $companyCode = null): User
    {
        Access::flush();
        Policy::flush();
        Settings::flush();
        $u = User::where('username', $username)->firstOrFail();
        $this->actingAs($u);
        if ($companyCode) {
            $this->withSession(['company_id' => $this->pt($companyCode)->id]);
        }

        return $u;
    }

    protected function pt(string $code): Company
    {
        return Company::where('code', $code)->firstOrFail();
    }

    protected function acc(string $code): Account
    {
        return Account::where('code', $code)->firstOrFail();
    }

    public function test_five_companies_with_pkp_status_and_group_coa(): void
    {
        $this->assertSame(['PT1', 'PT2', 'PT3', 'PT4', 'PT5'], Company::subsidiaries()->pluck('code')->all());
        $this->assertSame('PT Antares Bintang Cemerlang', $this->pt('PT5')->name);
        $this->assertSame([true, false, true, true, false], Company::subsidiaries()->pluck('is_pkp')->all());
        $this->assertTrue($this->acc('1-0000')->is_header);
        $this->assertSame($this->acc('1-1011')->id, $this->acc('1-1013')->parent_id);
        $this->assertSame($this->acc('1-1010')->id, $this->acc('1-1030')->parent_id);
        $this->assertSame('credit', $this->acc('1-2013')->normal); // akumulasi penyusutan = kontra aset
        $this->assertTrue($this->acc('1-1023')->is_intercompany);
    }

    public function test_accounting_overview_on_dashboards_balances(): void
    {
        $snap = \App\Support\Insight::snapshot([$this->pt('PT1')->id]);
        $this->assertEqualsWithDelta(0, $snap['check'], 1, 'Aset harus = liabilitas + ekuitas');
        $this->assertEqualsWithDelta($snap['revenue'] - $snap['expense'], $snap['profit'], 0.01);

        $this->as('agha', 'PT1');
        $this->get('/')->assertOk()->assertSee('Ringkasan akuntansi')->assertSee('Posisi keuangan')->assertSee('Debit = Kredit');
        $this->as('direktur.msa', 'MSA');
        $this->get('/')->assertOk()->assertSee('Kinerja per perusahaan')->assertSee('entitas dikonsolidasi');
    }

    public function test_seeded_ledger_balances_and_matches_cash(): void
    {
        foreach (Company::subsidiaries() as $c) {
            $bal = Ledger::balances([$c->id], '2000-01-01', today());
            $d = $cr = $cash = 0.0;
            foreach ($bal as $accId => $byCo) {
                $d += $byCo[$c->id]['debit'];
                $cr += $byCo[$c->id]['credit'];
            }
            foreach (Account::where('is_cash', true)->pluck('id') as $id) {
                $cash += $bal[$id][$c->id]['close'] ?? 0;
            }
            $this->assertEqualsWithDelta($d, $cr, 0.01, $c->code.' debit = kredit');
            $this->assertEqualsWithDelta(Finance::balance($c->id), $cash, 0.01, $c->code.' kas GL = saldo rekening');
            $this->assertNotNull(Ledger::openingJournal($c->id));
        }
    }

    public function test_cash_transaction_follows_approval_into_ledger(): void
    {
        $pt1 = $this->pt('PT1');
        $bank = CashAccount::where('company_id', $pt1->id)->where('code', 'BCA-OPS')->first();
        $this->as('mashitoh');
        $this->post('/transaksi', [
            'type' => 'out', 'date' => now()->toDateString(), 'cash_account_id' => $bank->id,
            'account_id' => $this->acc('5-2015')->id, 'amount' => '2.500.000', 'description' => 'Beli ATK',
        ])->assertRedirect();
        $t = Transaction::latest('id')->first();
        $this->assertSame('submitted', $t->status);
        $this->assertNull(Journal::where('source_id', $t->id)->first(), 'belum disetujui = belum terjurnal');

        $this->as('nessa');
        $this->post('/transaksi/'.$t->id.'/persetujuan', ['action' => 'approve'])->assertRedirect();
        $j = Journal::where('source', 'cash')->where('source_id', $t->id)->firstOrFail();
        $this->assertSame('posted', $j->status);
        $this->assertSame('J'.$t->number, $j->number);
        $lines = $j->lines()->get();
        $this->assertEquals(2500000, (float) $lines->firstWhere('account_id', $this->acc('5-2015')->id)->debit);
        $this->assertEquals(2500000, (float) $lines->firstWhere('account_id', $this->acc('1-1013')->id)->credit);

        // Diubah → jurnal ikut berubah; dihapus → jurnal dibatalkan
        $t->refresh();
        $t->update(['amount' => 3000000]);
        $this->assertEquals(3000000, (float) $j->fresh()->total);
        $t->delete();
        $this->assertSame('void', $j->fresh()->status);
    }

    public function test_cash_out_can_hit_balance_sheet_accounts(): void
    {
        $pt1 = $this->pt('PT1');
        $bank = CashAccount::where('company_id', $pt1->id)->where('code', 'BCA-OPS')->first();
        $this->as('nessa');
        $this->post('/transaksi', [
            'type' => 'out', 'date' => now()->toDateString(), 'cash_account_id' => $bank->id,
            'account_id' => $this->acc('1-2014')->id, 'amount' => '15000000', 'description' => 'Beli OLT',
        ])->assertRedirect()->assertSessionHasNoErrors();
        // akun induk, akun kas, dan pendapatan untuk kas keluar ditolak
        foreach (['1-2010', '1-1012', '4-1012'] as $code) {
            $this->post('/transaksi', [
                'type' => 'out', 'date' => now()->toDateString(), 'cash_account_id' => $bank->id,
                'account_id' => $this->acc($code)->id, 'amount' => '1000', 'description' => 'x',
            ])->assertSessionHasErrors('account_id');
        }
    }

    public function test_manual_journal_draft_post_void_with_history(): void
    {
        $this->as('nessa');
        $this->get('/jurnal/baru')->assertOk()->assertSee('Simpan & Posting', false);
        // tidak seimbang → tidak bisa diposting
        $this->post('/jurnal', ['date' => now()->toDateString(), 'memo' => 'Penyusutan', 'action' => 'post', 'lines' => [
            ['account_id' => $this->acc('5-2026')->id, 'debit' => '1.000.000'],
            ['account_id' => $this->acc('1-2015')->id, 'credit' => '900.000'],
        ]])->assertSessionHasErrors('lines');
        $this->assertSame(0, Journal::where('source', 'manual')->count());

        // akun induk ditolak
        $this->post('/jurnal', ['date' => now()->toDateString(), 'action' => 'draft', 'lines' => [
            ['account_id' => $this->acc('5-2010')->id, 'debit' => '1000'],
            ['account_id' => $this->acc('1-2015')->id, 'credit' => '1000'],
        ]])->assertSessionHasErrors('lines.0.account_id');

        $this->post('/jurnal', ['date' => now()->toDateString(), 'memo' => 'Penyusutan peralatan', 'action' => 'draft', 'lines' => [
            ['account_id' => $this->acc('5-2026')->id, 'debit' => '1.000.000', 'description' => 'OLT'],
            ['account_id' => $this->acc('1-2015')->id, 'credit' => '1.000.000'],
        ]])->assertRedirect();
        $j = Journal::where('source', 'manual')->firstOrFail();
        $this->assertSame('draft', $j->status);
        $this->assertStringStartsWith('JU-PT1-'.now()->format('Ym').'-', $j->number);
        $this->get('/jurnal/'.$j->id)->assertOk()->assertSee('Penyusutan peralatan');

        $this->post('/jurnal/'.$j->id.'/posting')->assertRedirect();
        $this->assertSame('posted', $j->fresh()->status);
        $book = Ledger::ledger([$this->pt('PT1')->id], $this->acc('1-2015'), now()->startOfMonth(), now());
        $this->assertEquals(1000000, $book['close']); // kontra aset: saldo normal kredit

        // void hanya manajer (nessa = lead)
        $this->post('/jurnal/'.$j->id.'/batal', ['reason' => 'Salah akun penyusutan'])->assertForbidden();
        $this->as('agha');
        $this->post('/jurnal/'.$j->id.'/batal', ['reason' => 'Salah akun penyusutan'])->assertRedirect();
        $this->assertSame('void', $j->fresh()->status);
        $this->assertSame(['created', 'posted', 'voided'], $j->histories()->oldest()->pluck('action')->all());
        $this->get('/jurnal/riwayat')->assertOk()->assertSee($j->number);
    }

    public function test_intercompany_line_needs_partner_company(): void
    {
        $this->as('nessa');
        $lines = [
            ['account_id' => $this->acc('1-1023')->id, 'debit' => '5000000'],
            ['account_id' => $this->acc('4-1016')->id, 'credit' => '5000000'],
        ];
        $this->post('/jurnal', ['date' => now()->toDateString(), 'action' => 'draft', 'lines' => $lines])
            ->assertSessionHasErrors(['lines.0.partner_company_id', 'lines.1.partner_company_id']);
        $lines[0]['partner_company_id'] = $lines[1]['partner_company_id'] = $this->pt('PT2')->id;
        $this->post('/jurnal', ['date' => now()->toDateString(), 'action' => 'post', 'lines' => $lines])->assertSessionHasNoErrors();
        $this->assertSame('posted', Journal::where('source', 'manual')->first()->status);
    }

    public function test_staff_cannot_post_and_holding_cannot_journal(): void
    {
        $this->as('mashitoh');
        $this->get('/jurnal/baru')->assertOk()->assertDontSee('Simpan & Posting', false);
        $this->as('direktur.msa');
        $this->get('/jurnal/baru')->assertForbidden();
        $this->get('/neraca-saldo')->assertOk()->assertSee('Neraca Saldo Gabungan')->assertSee('Antares');
    }

    public function test_journal_of_other_company_is_not_visible(): void
    {
        $foreign = Journal::where('company_id', $this->pt('PT2')->id)->firstOrFail();
        $this->as('agha');
        $this->get('/jurnal/'.$foreign->id)->assertNotFound();
        $this->post('/jurnal/'.$foreign->id.'/batal', ['reason' => 'percobaan IDOR'])->assertForbidden();
    }

    public function test_monthly_close_locks_transactions_and_journals(): void
    {
        $pt1 = $this->pt('PT1');
        $last = now()->subMonthNoOverflow();
        $this->as('agha');
        $this->post('/tutup-buku-bulanan', ['year' => $last->year, 'month' => $last->month, 'action' => 'close'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('closed', Ledger::periodStatus($pt1->id, $last));
        $this->assertTrue(Finance::isClosed($pt1->id, $last->copy()->startOfMonth()->addDays(3)));

        $bank = CashAccount::where('company_id', $pt1->id)->first();
        $date = $last->copy()->startOfMonth()->addDays(5)->toDateString();
        $this->post('/transaksi', ['type' => 'out', 'date' => $date, 'cash_account_id' => $bank->id, 'account_id' => $this->acc('5-2015')->id, 'amount' => '1000', 'description' => 'x'])->assertSessionHasErrors('date');
        $this->post('/jurnal', ['date' => $date, 'action' => 'draft', 'lines' => [
            ['account_id' => $this->acc('5-2015')->id, 'debit' => '1000'], ['account_id' => $this->acc('2-1011')->id, 'credit' => '1000'],
        ]])->assertSessionHasErrors('date');

        // kunci final butuh direktur; buka kembali periode terkunci hanya Super Admin
        $this->post('/tutup-buku-bulanan', ['year' => $last->year, 'month' => $last->month, 'action' => 'lock'])->assertForbidden();
        $this->as('direktur');
        $this->post('/tutup-buku-bulanan', ['year' => $last->year, 'month' => $last->month, 'action' => 'lock'])->assertRedirect();
        $this->post('/tutup-buku-bulanan', ['year' => $last->year, 'month' => $last->month, 'action' => 'reopen'])->assertSessionHasErrors('month');
        $this->as('admin', 'PT1');
        $this->post('/tutup-buku-bulanan', ['year' => $last->year, 'month' => $last->month, 'action' => 'reopen'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('open', Ledger::periodStatus($pt1->id, $last));
    }

    public function test_close_refused_while_drafts_or_pending(): void
    {
        $pt1 = $this->pt('PT1');
        $this->as('mashitoh');
        $bank = CashAccount::where('company_id', $pt1->id)->first();
        $this->post('/transaksi', ['type' => 'out', 'date' => now()->toDateString(), 'cash_account_id' => $bank->id, 'account_id' => $this->acc('5-2015')->id, 'amount' => '1000', 'description' => 'pending'])->assertRedirect();
        $this->as('agha');
        $this->post('/tutup-buku-bulanan', ['year' => now()->year, 'month' => now()->month, 'action' => 'close'])->assertSessionHasErrors('month');
        $this->assertSame('open', Ledger::periodStatus($pt1->id, now()));
        $this->assertSame(0, FiscalPeriod::count());
    }

    public function test_three_tier_settings(): void
    {
        $pt1 = $this->pt('PT1');
        $pt2 = $this->pt('PT2');
        // PT mengganti default grup
        $this->as('agha');
        $this->get('/pengaturan')->assertOk()->assertSee('Default grup')->assertSee('Dikunci grup');
        $this->put('/pengaturan', ['scope' => 'company', 'values' => ['acc.cash_default' => '1-1014', 'ledger.fiscal_start_month' => '7']])->assertRedirect();
        Settings::flush();
        $this->assertSame('1-1014', Settings::get('acc.cash_default', $pt1->id));
        $this->assertSame('1-1012', Settings::get('acc.cash_default', $pt2->id));
        $this->assertSame('1', Settings::get('ledger.fiscal_start_month', $pt1->id), 'nilai dikunci grup tidak bisa diubah PT');
        $this->assertSame('Diubah PT', Settings::source('acc.cash_default', $pt1->id));
        // PT tidak bisa menyimpan pengaturan grup
        $this->put('/pengaturan', ['scope' => 'group', 'values' => ['acc.cash_default' => '1-1012']])->assertForbidden();

        // MSA mengunci → semua PT kembali memakai nilai grup
        $this->as('direktur.msa');
        $this->get('/pengaturan')->assertOk()->assertSee('Nilai yang dipakai tiap PT');
        $this->put('/pengaturan', ['scope' => 'group', 'values' => ['acc.cash_default' => '1-1012'], 'locks' => ['acc.cash_default' => '1']])->assertRedirect();
        Settings::flush();
        $this->assertSame('1-1012', Settings::get('acc.cash_default', $pt1->id));
        $this->assertSame('Dikunci grup', Settings::source('acc.cash_default', $pt1->id));
        // akun bukan kas ditolak
        $this->put('/pengaturan', ['scope' => 'group', 'values' => ['acc.bank_default' => '5-2015']])->assertSessionHasErrors('values.acc.bank_default');
    }

    public function test_opening_balance_page_and_new_pages_render(): void
    {
        $this->as('agha');
        foreach (['/', '/jurnal', '/jurnal/baru', '/jurnal/riwayat', '/saldo-awal', '/buku-besar', '/neraca-saldo', '/neraca-saldo?nol=1',
            '/tutup-buku-bulanan', '/pengaturan', '/akun', '/rekening', '/transaksi', '/laporan/arus-kas', '/laporan/harian'] as $p) {
            $this->get($p)->assertOk();
        }
        $this->get('/')->assertSee('data-ws-tabs', false)->assertSee('Pembukuan')->assertSee('Tutup Buku Bulanan');
        $this->get('/neraca-saldo?format=csv')->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->get('/saldo-awal')->assertSee('sudah <b>diposting</b>', false);

        $this->as('direktur.msa');
        foreach (['/', '/jurnal', '/jurnal/riwayat', '/buku-besar', '/neraca-saldo', '/tutup-buku-bulanan', '/pengaturan', '/konsolidasi/akun'] as $p) {
            $this->get($p)->assertOk();
        }
        $this->get('/')->assertSee('Semua PT · Konsolidasi');
        $this->get('/tutup-buku-bulanan')->assertSee('Status Tutup Buku Grup');
    }

    public function test_opening_balance_draft_for_new_company(): void
    {
        $this->as('admin');
        $pt5 = $this->pt('PT5');
        $op = Ledger::openingJournal($pt5->id);
        Ledger::void($op, 'uji ulang saldo awal');
        $this->withSession(['company_id' => $pt5->id]);
        $this->put('/saldo-awal', ['date' => now()->subMonths(3)->toDateString(), 'action' => 'post', 'entries' => [
            $this->acc('1-2014')->id => ['debit' => '50.000.000'],
            $this->acc('2-2011')->id => ['credit' => '20.000.000'],
        ]])->assertRedirect()->assertSessionHasNoErrors();
        $j = Ledger::openingJournal($pt5->id);
        $this->assertSame('posted', $j->status);
        $eq = $j->lines()->where('account_id', $this->acc('3-1015')->id)->first();
        $cash = (float) CashAccount::where('company_id', $pt5->id)->sum('opening_balance');
        $this->assertEqualsWithDelta($cash + 50000000 - 20000000, (float) $eq->credit, 0.01);
    }
}
