@extends('layouts.guest')

@section('form')
    <form method="POST" action="{{ url('/login') }}" class="fx-lform">
        @csrf
        <div class="fx-lhead">
            <span class="fx-lhead-mark"><x-fx-mark class="w-7 h-7" /></span>
            <div class="min-w-0">
                <h1 class="text-[20px] font-extrabold tracking-tight text-white leading-tight">Masuk ke portal Finexa</h1>
                <p class="text-[12.5px] text-white/70 mt-0.5">Gunakan email perusahaan Anda</p>
            </div>
        </div>
        <div class="fx-lbody space-y-4">
            <p class="text-[12.5px] text-slate-500 leading-relaxed">Setelah masuk, Anda langsung diarahkan ke perusahaan tempat akun Anda terdaftar.</p>
            @error('login')<div class="fs-note fs-note-err">{{ $message }}</div>@enderror
            <div>
                <label class="label" for="login">Email perusahaan</label>
                <div class="fx-lfield">
                    <x-icon name="mail" class="fx-lfield-ico" />
                    <input id="login" type="email" name="login" value="{{ old('login') }}" placeholder="nama@perusahaan.co.id" autocomplete="username" required autofocus>
                </div>
            </div>
            <div>
                <div class="flex items-center justify-between"><label class="label" for="password">Password</label><a href="{{ route('password.forgot') }}" class="text-xs font-semibold text-[#0f8f78] hover:underline">Lupa password?</a></div>
                <div class="fx-lfield">
                    <x-icon name="lock" class="fx-lfield-ico" />
                    <input id="password" type="password" name="password" placeholder="••••••••" autocomplete="current-password" required>
                    <button type="button" class="fx-lfield-eye" onclick="const i=document.getElementById('password');i.type=i.type==='password'?'text':'password';this.classList.toggle('on')" aria-label="Tampilkan password"><x-icon name="eye" class="w-4 h-4" /></button>
                </div>
            </div>
            <label class="flex items-center gap-2 text-sm text-slate-600 select-none">
                <input type="checkbox" name="remember" class="rounded border-slate-300 text-[#0f8f78]"> Ingat saya di perangkat ini
            </label>
            <button class="fx-lbtn">Masuk <x-icon name="arrow-right" class="w-4 h-4" /></button>
            <div class="fx-lsecure"><x-icon name="shield" class="w-4 h-4" /> Akun dibuat & dikelola admin perusahaan · koneksi terenkripsi</div>
        </div>
    </form>
@endsection
