@php
    // Portal Finexa: halaman masuk selalu atas nama Management Satu Atap (perusahaan induk).
    // Setelah login, pengguna diarahkan ke perusahaan tempat akunnya didaftarkan.
    $portal = \App\Models\Company::where('is_holding', true)->orderBy('code')->first()
        ?? \App\Models\Company::orderBy('code')->first();
    $style = in_array(config('app.login_style'), ['gelap', 'terang', 'split'], true) ? config('app.login_style') : 'gelap';
    $philo = [['FIN', 'Finance'], ['EX', 'Exchange'], ['A', 'Accounting']];
@endphp
<!DOCTYPE html>
<html lang="id" data-theme="{{ $portal?->themeKey() ?? 'msa' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    @include('partials.mobile-head')
    <title>@yield('title', 'Masuk') · {{ \App\Support\AppInfo::NAME }}</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}?v={{ \App\Support\AppInfo::VERSION }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}?v={{ \App\Support\AppInfo::VERSION }}">
    @vite(['resources/css/app.css'])
</head>
@if($style === 'split')
<body class="min-h-screen font-sans antialiased bg-white lg:grid lg:grid-cols-[1.15fr_1fr]">
    <aside class="fx-login-side hidden lg:flex flex-col min-h-screen p-12 xl:p-14">
        <div class="flex items-center justify-between">
            <x-fx-logo size="lg" />
            <span class="rounded-full bg-white/10 ring-1 ring-white/15 px-2.5 py-0.5 text-[11px] font-semibold text-white/80">v{{ \App\Support\AppInfo::VERSION }}</span>
        </div>
        <div class="mt-10 text-[26px] xl:text-[30px] font-semibold text-white tracking-tight">One System, Connects in Real Time.</div>
        <div class="mt-1.5 text-[14px] text-white/60">Satu sistem keuangan untuk seluruh grup Management Satu Atap.</div>
        <div class="mt-9 fx-login-label">Filosofi nama</div>
        <div class="mt-3 grid grid-cols-3 gap-3">
            @foreach([['FIN', 'Finance', 'Pengelolaan keuangan grup'], ['EX', 'Exchange', 'Pertukaran & sinkronisasi data antar-PT'], ['A', 'Accounting', 'Pembukuan & laporan konsolidasi']] as [$k, $w, $d])
                <div class="fx-login-box"><div class="text-[17px] font-bold text-white"><span class="text-[#2ec4a6]">{{ $k }}</span> = {{ $w }}</div><div class="mt-1 text-[11.5px] leading-snug text-white/60">{{ $d }}</div></div>
            @endforeach
        </div>
        <div class="mt-auto pt-8 text-[11.5px] text-white/45">Finance Exchange Accounting · Management Satu Atap</div>
    </aside>
    <main class="min-h-screen flex flex-col">
        <div class="h-1.5 lg:hidden" style="background: linear-gradient(90deg, #0f2238, #2ec4a6)"></div>
        <div class="flex-1 flex items-center justify-center p-6 sm:p-10">
            <div class="w-full max-w-sm space-y-5">
                <x-fx-logo tone="dark" size="lg" />
                @if (session('status'))<div class="fs-note fs-note-ok">{{ session('status') }}</div>@endif
                @yield('form')
            </div>
        </div>
        <p class="text-center text-xs text-slate-400 pb-6">© {{ date('Y') }} {{ $portal?->name }} · Finexa v{{ \App\Support\AppInfo::VERSION }}</p>
    </main>
</body>
@else
{{-- Form di tengah: gelap (latar navy) atau terang --}}
<body class="min-h-screen font-sans antialiased fx-center-{{ $style }}">
    <div class="fx-center-bg" aria-hidden="true">
        <span class="fx-orb o1"></span><span class="fx-orb o2"></span><span class="fx-orb o3"></span>
        <span class="fx-dots"></span>
        <svg class="fx-wm" viewBox="0 0 100 100"><path d="M10 14h50l-6 14H24v14h22l-5 12H24v32H10z"/><path d="M45 32h15l34 54H79z"/><path d="M50 86h15l33-72H83z"/></svg>
        <svg class="fx-wave" viewBox="0 0 1440 260" preserveAspectRatio="none"><path d="M0 160C240 90 420 230 720 170S1200 60 1440 120V260H0Z"/><path d="M0 200C260 150 480 260 760 210S1220 130 1440 170V260H0Z"/></svg>
    </div>
    {{-- Kartu hiasan bertema akuntansi (tanpa data) --}}
    <div class="fx-float f1 hidden xl:flex" aria-hidden="true"><span class="fx-float-ico"><x-art name="journal-new" class="w-6 h-6" /></span><span><b>Jurnal otomatis</b><i>Transaksi kas langsung terjurnal</i></span></div>
    <div class="fx-float f2 hidden xl:flex" aria-hidden="true"><span class="fx-float-ico"><x-art name="trial" class="w-6 h-6" /></span><span><b>Debit = Kredit</b><i>Neraca saldo selalu seimbang</i></span><em class="fx-float-ok">✓</em></div>
    <div class="fx-float f3 hidden xl:block" aria-hidden="true"><b>Konsolidasi 5 PT</b><span class="fx-spark"><s style="height:40%"></s><s style="height:62%"></s><s style="height:48%"></s><s style="height:78%"></s><s style="height:66%"></s><s style="height:92%"></s></span></div>
    <div class="fx-float f4 hidden xl:flex" aria-hidden="true"><span class="fx-float-ico"><x-art name="close-month" class="w-6 h-6" /></span><span><b>Tutup buku bulanan</b><i>Periode terkunci, data aman</i></span></div>
    <main class="relative min-h-screen flex flex-col items-center justify-center px-5 py-10">
        <div class="text-center">
            <x-fx-logo :tone="$style === 'gelap' ? 'light' : 'dark'" size="lg" class="justify-center" />
            <div class="mt-4 text-[17px] font-medium {{ $style === 'gelap' ? 'text-white/85' : 'text-[#0f2238]/80' }}">One System, Connects in Real Time.</div>
        </div>
        <div class="fx-center-card mt-7 w-full max-w-[26rem]">
            @if (session('status'))<div class="fs-note fs-note-ok mb-4">{{ session('status') }}</div>@endif
            @yield('form')
        </div>
        <div class="mt-7 flex flex-wrap justify-center gap-2">
            @foreach($philo as [$k, $w])
                <span class="fx-center-pill"><b>{{ $k }}</b> = {{ $w }}</span>
            @endforeach
        </div>
        <p class="mt-6 text-center text-xs {{ $style === 'gelap' ? 'text-white/45' : 'text-slate-400' }}">© {{ date('Y') }} {{ $portal?->name }} · Finexa v{{ \App\Support\AppInfo::VERSION }}</p>
    </main>
</body>
@endif
</html>
