@php
    // Portal FIN: halaman masuk selalu atas nama Management Satu Atap (perusahaan induk).
    // Setelah login, pengguna diarahkan ke perusahaan tempat akunnya didaftarkan.
    $portal = \App\Models\Company::where('is_holding', true)->orderBy('code')->first()
        ?? \App\Models\Company::orderBy('code')->first();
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
<body class="min-h-screen font-sans antialiased bg-white lg:grid lg:grid-cols-[1.1fr_1fr]">
    {{-- Panel kiri: warna perusahaan --}}
    <aside class="fs-balance hidden lg:flex flex-col justify-between rounded-none! shadow-none! p-12 xl:p-16 min-h-screen">
        <div class="flex items-center gap-3">
            <img src="{{ asset('images/logo-fin-white.png') }}" alt="Finexa · Management Satu Atap" class="h-20 w-auto">
            <span class="rounded-full bg-white/15 px-2 py-0.5 text-[11px] font-semibold">v{{ \App\Support\AppInfo::VERSION }}</span>
        </div>
        <div class="relative max-w-lg">
            <div class="text-[13px] font-bold uppercase tracking-[0.16em] text-white/70">Portal Keuangan · Management Satu Atap</div>
            <span class="mt-4 inline-block rounded-full bg-accent-400 px-2.5 py-0.5 text-[11px] font-bold text-navy-900">Uji Coba</span>
            <h2 class="mt-3 text-[42px] leading-[1.1] font-extrabold tracking-tight text-white">Keuangan grup, rapi dalam satu portal.</h2>
            <ul class="mt-8 space-y-3 text-white/90">
                @foreach(['Kas masuk, kas keluar & pindah buku per perusahaan', 'Persetujuan berjenjang dan tutup buku harian', 'Rekap konsolidasi harian untuk Management Satu Atap'] as $f)
                    <li class="flex items-start gap-3"><span class="mt-0.5 grid place-items-center w-5 h-5 shrink-0 rounded-full bg-white text-brand-700"><x-icon name="check" class="w-3.5 h-3.5" /></span>{{ $f }}</li>
                @endforeach
            </ul>
        </div>
        <div>
            <div class="text-[11px] font-semibold uppercase tracking-wider text-white/60 mb-2">Satu portal untuk</div>
            <div class="flex flex-wrap gap-2">
                @foreach(\App\Models\Company::where('is_active', true)->where('is_holding', false)->orderBy('code')->get() as $c)
                    <span class="rounded-full bg-white/15 px-3 py-1.5 text-xs font-semibold text-white">{{ $c->shortName() }}</span>
                @endforeach
            </div>
        </div>
    </aside>

    {{-- Panel kanan: formulir --}}
    <main class="min-h-screen flex flex-col">
        <div class="h-1.5 lg:hidden" style="background: linear-gradient(90deg, var(--color-brand-600), var(--color-accent-500))"></div>
        <div class="flex-1 flex items-center justify-center p-6 sm:p-10">
            <div class="w-full max-w-sm space-y-5">
                <img src="{{ asset('images/logo-fin.png') }}" alt="Finexa · Management Satu Atap" class="h-20 w-auto max-w-[18rem] object-contain">
                @if (session('status'))<div class="fs-note fs-note-ok">{{ session('status') }}</div>@endif
                @yield('form')
            </div>
        </div>
        <p class="text-center text-xs text-slate-400 pb-6">© {{ date('Y') }} {{ $portal?->name }} · Finexa v{{ \App\Support\AppInfo::VERSION }}</p>
    </main>
</body>
</html>
