<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Division;
use App\Models\User;
use App\Support\EmailCode;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;

/**
 * Lupa / reset password dengan kode verifikasi email.
 * Akun dibuat admin (email + password), tanpa aktivasi.
 */
class RegistrationController extends Controller
{
    /* ===================== Lupa / reset password ===================== */

    public function forgotForm()
    {
        return view('auth.forgot');
    }

    public function forgotSend(Request $request)
    {
        $email = strtolower(trim((string) $request->validate(['email' => ['required', 'email', 'max:255']])['email']));
        $user = User::where('email', $email)->where('is_active', true)->whereNotNull('activated_at')->first();
        if ($user) {
            EmailCode::send($email, 'reset', $user->company);
        }
        $request->session()->put('reset_email', $email);

        // Pesan sama untuk email terdaftar/tidak, agar daftar email tidak bisa ditebak.
        return redirect()->route('password.reset')->with('status', "Jika $email terdaftar dan aktif, kode verifikasi telah dikirim ke email tersebut.");
    }

    public function resetForm(Request $request)
    {
        $email = $request->session()->get('reset_email');
        if (! $email) {
            return redirect()->route('password.forgot');
        }

        return view('auth.reset', ['email' => $email]);
    }

    public function resetResend(Request $request)
    {
        $email = $request->session()->get('reset_email');
        if (! $email) {
            return redirect()->route('password.forgot');
        }
        $user = User::where('email', $email)->where('is_active', true)->whereNotNull('activated_at')->first();
        $wait = $user ? EmailCode::send($email, 'reset', $user->company) : 0;

        return back()->with('status', $wait ? "Tunggu $wait detik sebelum kirim ulang." : 'Jika email terdaftar, kode baru telah dikirim.');
    }

    public function reset(Request $request)
    {
        $email = $request->session()->get('reset_email');
        if (! $email) {
            return redirect()->route('password.forgot');
        }
        $data = $request->validate([
            'code' => ['required', 'digits:6'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ], [], ['code' => 'kode']);

        $user = User::where('email', $email)->where('is_active', true)->whereNotNull('activated_at')->first();
        if (! $user || ($err = EmailCode::verify($email, 'reset', $data['code']))) {
            return back()->withErrors(['code' => $err ?? 'Kode tidak ditemukan. Silakan kirim ulang kode.']);
        }
        $user->forceFill([
            'password' => $data['password'],
            'remember_token' => \Illuminate\Support\Str::random(60),
            'email_verified_at' => $user->email_verified_at ?? now(),
        ])->save();
        $request->session()->forget('reset_email');

        return redirect()->route('login', ['pt' => $user->company?->code])->with('status', 'Password berhasil diganti. Silakan masuk dengan password baru.');
    }
}
