<?php

namespace Tests\Feature;

use App\Mail\VerificationCodeMail;
use App\Models\Company;
use App\Models\Division;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class EmailAuthTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function sentCode(string $email): string
    {
        $code = null;
        Mail::assertSent(VerificationCodeMail::class, function ($m) use ($email, &$code) {
            if ($m->hasTo($email)) {
                $code = $m->code;
            }

            return $m->hasTo($email);
        });

        return $code;
    }

    public function test_reset_password_with_email_code(): void
    {
        Mail::fake();
        $u = User::where('username', 'agha')->firstOrFail();

        // email tidak terdaftar: pesan sama, tidak ada email terkirim
        $this->post('/lupa-password', ['email' => 'tidakada@contoh.id'])->assertRedirect('/lupa-password/verifikasi');
        Mail::assertNothingSent();

        $this->post('/lupa-password', ['email' => $u->email])->assertRedirect('/lupa-password/verifikasi');
        $code = $this->sentCode($u->email);
        $this->get('/lupa-password/verifikasi')->assertOk()->assertSee($u->email);

        $this->post('/lupa-password/verifikasi', ['code' => $code, 'password' => 'Baru12345', 'password_confirmation' => 'Beda12345'])->assertSessionHasErrors('password');
        $this->post('/lupa-password/verifikasi', ['code' => $code, 'password' => 'Baru12345', 'password_confirmation' => 'Baru12345'])->assertRedirect();
        $this->post('/login', ['login' => $u->email, 'password' => 'Baru12345'])->assertRedirect('/');
        auth()->logout();

        // kode sekali pakai
        $this->withSession(['reset_email' => $u->email])->post('/lupa-password/verifikasi', ['code' => $code, 'password' => 'Lagi12345', 'password_confirmation' => 'Lagi12345'])->assertSessionHasErrors('code');

        // batas 5 kali salah
        DB::table('email_codes')->delete();
        $this->travel(2)->minutes();
        $this->post('/lupa-password', ['email' => $u->email]);
        $good = DB::table('email_codes')->latest('id')->first();
        for ($i = 0; $i < 5; $i++) {
            $this->post('/lupa-password/verifikasi', ['code' => '000000', 'password' => 'Lagi12345', 'password_confirmation' => 'Lagi12345']);
        }
        $this->assertSame(5, (int) DB::table('email_codes')->where('id', $good->id)->value('attempts'));

        // kedaluwarsa
        $this->travel(11)->minutes();
        $this->post('/lupa-password', ['email' => $u->email]);
        $this->travel(11)->minutes();
        $this->post('/lupa-password/verifikasi', ['code' => '123456', 'password' => 'Lagi12345', 'password_confirmation' => 'Lagi12345'])
            ->assertSessionHasErrors(['code' => 'Kode sudah kedaluwarsa. Silakan kirim ulang kode.']);
    }

    public function test_company_email_domain_enforced_for_users(): void
    {
        $admin = User::where('username', 'admin')->firstOrFail();
        $pt1 = Company::where('code', 'PT1')->first();
        $this->actingAs($admin)->put("/companies/{$pt1->id}", [
            'code' => 'PT1', 'name' => $pt1->name, 'theme' => $pt1->theme, 'is_active' => 1,
            'email_domains' => '@RasiBintang.net.id, rbp.co.id', 'allow_registration' => 1,
        ])->assertSessionHasNoErrors();
        $pt1->refresh();
        $this->assertSame(['rasibintang.net.id', 'rbp.co.id'], $pt1->domains());
        $this->assertFalse($pt1->allow_registration); // pendaftaran mandiri dihapus (v1.5)
        $this->assertSame($pt1->id, Company::forEmail('x@rbp.co.id')?->id);

        $dir = User::where('username', 'direktur')->firstOrFail();
        $div = Division::where('company_id', $pt1->id)->first();
        $base = ['name' => 'Tes Domain', 'level' => 'staff', 'division_id' => $div->id, 'password' => 'Password123!', 'password_confirmation' => 'Password123!', 'is_active' => 1];
        $this->actingAs($dir)->post('/users', $base + ['email' => 'tes@gmail.com'])->assertSessionHasErrors('email');
        $this->post('/users', $base + ['email' => 'tes@rbp.co.id'])->assertSessionHasNoErrors();
        $this->get('/users/create')->assertSee('Wajib domain @rasibintang.net.id, @rbp.co.id');
    }

    public function test_admin_creates_account_with_password_and_user_logs_in_without_activation(): void
    {
        Mail::fake();
        $this->get('/aktivasi')->assertNotFound();
        $this->get('/daftar')->assertNotFound();
        $this->get('/login')->assertOk()->assertDontSee('Aktivasi akun')->assertDontSee('Daftar dengan email');

        $dir = User::where('username', 'direktur')->firstOrFail();
        $div = Division::where('company_id', $dir->company_id)->first();
        $this->actingAs($dir)->get('/users/create')->assertOk()->assertDontSee('email aktivasi');
        $base = ['email' => 'rina.wati@finexa.local', 'level' => 'staff', 'division_id' => $div->id, 'is_active' => 1];
        $this->post('/users', $base)->assertSessionHasErrors('password'); // password wajib saat membuat akun
        $this->post('/users', $base + ['password' => 'Rahasia123', 'password_confirmation' => 'Rahasia123'])->assertSessionHasNoErrors();
        Mail::assertNothingSent();
        $this->post('/logout');

        $this->post('/login', ['login' => 'rina.wati@finexa.local', 'password' => 'Rahasia123'])->assertRedirect('/');
        $this->assertAuthenticated();
    }
}
