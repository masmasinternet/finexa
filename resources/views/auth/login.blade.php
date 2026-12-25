@extends('layouts.guest')

@section('form')
    <form method="POST" action="{{ url('/login') }}" class="space-y-5">
        @csrf
        <div class="pt-2">
            <h1 class="text-[26px] font-extrabold tracking-tight text-slate-900">Masuk ke portal Finexa</h1>
            <p class="text-sm text-slate-500 mt-1">Masuk dengan email perusahaan Anda. Setelah masuk, Anda langsung diarahkan ke perusahaan tempat akun Anda terdaftar.</p>
        </div>
        @error('login')<div class="fs-note fs-note-err">{{ $message }}</div>@enderror
        <div>
            <label class="label" for="login">Email perusahaan</label>
            <input id="login" type="email" name="login" value="{{ old('login') }}" class="input" placeholder="nama@perusahaan.co.id" autocomplete="username" required autofocus>
        </div>
        <div>
            <div class="flex items-center justify-between"><label class="label" for="password">Password</label><a href="{{ route('password.forgot') }}" class="text-xs font-semibold text-brand-600 hover:underline">Lupa password?</a></div>
            <input id="password" type="password" name="password" class="input" required>
        </div>
        <label class="flex items-center gap-2 text-sm text-slate-600">
            <input type="checkbox" name="remember" class="rounded border-slate-300"> Ingat saya
        </label>
        <button class="btn btn-primary w-full py-3 text-[15px]">Masuk</button>
    </form>
@endsection
