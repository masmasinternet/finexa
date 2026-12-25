@extends('layouts.guest')
@section('title', 'Reset Password')

@section('form')
    <div class="space-y-5">
        <div>
            <h1 class="text-[24px] font-extrabold tracking-tight text-slate-900">Buat password baru</h1>
            <p class="text-sm text-slate-500">Masukkan kode yang dikirim ke <span class="font-semibold text-slate-900">{{ $email }}</span> (berlaku {{ \App\Support\EmailCode::TTL_MINUTES }} menit).</p>
        </div>
        @if ($errors->any())
            <div class="fs-note fs-note-err">{{ $errors->first() }}</div>
        @endif
        <form method="POST" action="{{ route('password.reset') }}" class="space-y-4">
            @csrf
            <div>
                <label class="label" for="code">Kode verifikasi</label>
                <input id="code" name="code" inputmode="numeric" maxlength="6" autocomplete="one-time-code" class="input text-center text-2xl tracking-[0.5em] font-semibold" placeholder="••••••" required autofocus>
            </div>
            <div><label class="label" for="password">Password baru</label><input id="password" type="password" name="password" class="input" required autocomplete="new-password"></div>
            <div><label class="label" for="password_confirmation">Ulangi password baru</label><input id="password_confirmation" type="password" name="password_confirmation" class="input" required></div>
            <p class="text-xs text-slate-500">Minimal 8 karakter berisi huruf dan angka.</p>
            <button class="btn btn-primary w-full py-3">Simpan password</button>
        </form>
        <form method="POST" action="{{ route('password.resend') }}" class="flex items-center justify-between text-sm">
            @csrf
            <a href="{{ route('password.forgot') }}" class="text-slate-500 hover:underline">← Ganti email</a>
            <button class="font-semibold text-brand-600 hover:underline">Kirim ulang kode</button>
        </form>
    </div>
@endsection
