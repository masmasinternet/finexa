<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'login' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], ['login.email' => 'Masuk menggunakan email perusahaan Anda.']);
        $field = 'email'; // login hanya dengan email perusahaan
        $data['login'] = strtolower(trim($data['login']));
        $u = \App\Models\User::where('email', $data['login'])->first();

        if (Auth::attempt([$field => $data['login'], 'password' => $data['password'], 'is_active' => true], $request->boolean('remember'))) {
            $request->session()->regenerate();
            $user = $request->user();
            // Portal FIN (MSA): akun harus terdaftar pada perusahaan yang aktif.
            if (! $user->company || ! $user->company->is_active) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()->withErrors(['login' => 'Akun Anda belum terdaftar pada perusahaan yang aktif. Hubungi admin MSA.'])->onlyInput('login');
            }
            // Arahkan ke perusahaan tempat akun didaftarkan (pilihan perusahaan sebelumnya direset).
            $request->session()->put('company_id', $user->company_id);
            \Illuminate\Support\Facades\Cookie::queue('finexa_pt', $user->company->code, 60 * 24 * 365);
            $user->forceFill(['last_login_at' => now()])->save();
            $request->session()->flash('success', 'Selamat datang, '.$user->name.'. Anda masuk ke '.$user->company->name.'.');

            return redirect()->intended(route('dashboard'));
        }

        // Password benar tetapi akun belum aktif: beri tahu statusnya.
        if (Auth::validate([$field => $data['login'], 'password' => $data['password']])) {
            $msg = $u && $u->email_verified_at && ! $u->last_login_at
                ? 'Akun Anda sudah terdaftar dan menunggu persetujuan (aktivasi) oleh admin/atasan.'
                : 'Akun Anda dinonaktifkan. Hubungi admin.';

            return back()->withErrors(['login' => $msg])->onlyInput('login');
        }

        return back()->withErrors(['login' => 'Email atau password salah.'])->onlyInput('login');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
