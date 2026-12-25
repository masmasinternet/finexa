@extends('layouts.guest')
@section('title', 'Lupa Password')

@section('form')
    <form method="POST" action="{{ route('password.forgot') }}" class="space-y-5">
        @csrf
        <div>
            <h1 class="text-[24px] font-extrabold tracking-tight text-slate-900">Lupa password</h1>
            <p class="text-sm text-slate-500">Masukkan email perusahaan yang terhubung dengan akun Anda. Kode verifikasi akan dikirim ke email tersebut.</p>
        </div>
        @error('email')<div class="fs-note fs-note-err">{{ $message }}</div>@enderror
        <div>
            <label class="label" for="email">Email perusahaan</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" class="input" required autofocus>
        </div>
        <button class="btn btn-primary w-full py-3">Kirim kode</button>
        <p class="text-center text-sm"><a href="{{ route('login') }}" class="font-semibold text-brand-600 hover:underline">← Kembali ke halaman masuk</a></p>
    </form>
@endsection
