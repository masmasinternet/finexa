@php
    use App\Support\Access;
    $me = auth()->user();
    $activeCompany = Access::company();
    $holding = (bool) $activeCompany?->is_holding;
    $readOnly = ! Access::canWrite($me);
    $is = fn (...$p) => request()->routeIs(...$p);
    $ttype = request('type');
    $pendingCount = Access::canApproveAny() ? \App\Models\Transaction::where('company_id', $activeCompany?->id)->where('status', 'submitted')->count() : 0;
    $menu = [
        ['label' => 'Beranda', 'icon' => 'home', 'route' => 'dashboard', 'active' => $is('dashboard')],
    ];
    if (! $holding) {
        $menu[] = ['key' => 'trx', 'label' => 'Transaksi Harian', 'icon' => 'cash', 'active' => $is('transactions.*'), 'items' => array_filter([
            ['Daftar Transaksi', 'list', route('transactions.index'), $is('transactions.index', 'transactions.show', 'transactions.edit')],
            Access::canCreateTx() ? ['Catat Kas Masuk', 'in', route('transactions.create', ['type' => 'in']), $is('transactions.create') && $ttype === 'in'] : null,
            Access::canCreateTx() ? ['Catat Kas Keluar', 'out', route('transactions.create', ['type' => 'out']), $is('transactions.create') && $ttype !== 'in' && $ttype !== 'transfer'] : null,
            Access::canCreateTx() ? ['Pindah Buku', 'swap', route('transactions.create', ['type' => 'transfer']), $is('transactions.create') && $ttype === 'transfer'] : null,
            Access::canApproveAny() ? ['Persetujuan', 'check', route('transactions.approvals'), $is('transactions.approvals'), $pendingCount] : null,
        ])];
        $menu[] = ['key' => 'cash', 'label' => 'Kas & Bank', 'icon' => 'bank', 'active' => $is('cash-accounts.*', 'cashbook', 'closings.*'), 'items' => array_filter([
            ['Rekening Kas & Bank', 'bank', route('cash-accounts.index'), $is('cash-accounts.*')],
            Access::canViewReports() ? ['Buku Kas / Mutasi', 'book', route('cashbook'), $is('cashbook')] : null,
            ['Tutup Buku Harian', 'lock', route('closings.index'), $is('closings.*')],
        ])];
        if (Access::canViewReports()) {
            $menu[] = ['key' => 'reports', 'label' => 'Laporan', 'icon' => 'chart', 'active' => $is('reports.*'), 'items' => [
                ['Laporan Kas Harian', 'doc', route('reports.daily'), $is('reports.daily')],
                ['Arus Kas per Akun', 'chart', route('reports.cashflow'), $is('reports.cashflow')],
            ]];
        }
    }
    if (Access::canViewConsolidation()) {
        $menu[] = ['key' => 'msa', 'label' => 'Konsolidasi MSA', 'icon' => 'layers', 'active' => $is('consolidation.*'), 'items' => [
            ['Rekap Harian Grup', 'calendar', route('consolidation.daily'), $is('consolidation.daily')],
            ['Rekap Bulanan', 'table', route('consolidation.monthly'), $is('consolidation.monthly')],
            ['Rekap per Akun', 'chart', route('consolidation.accounts'), $is('consolidation.accounts')],
            ['Saldo Kas & Bank Grup', 'bank', route('consolidation.balances'), $is('consolidation.balances')],
        ]];
    }
    if ($me->atLeast('lead') || $readOnly) {
        $menu[] = ['key' => 'master', 'label' => 'Master', 'icon' => 'users', 'active' => $is('accounts.*', 'users.*', 'divisions.*', 'companies.*', 'policies.*'), 'items' => array_filter([
            ['Bagan Akun', 'book', route('accounts.index'), $is('accounts.*')],
            ['Pengguna', 'users', route('users.index'), $is('users.*')],
            ['Struktur Divisi', 'sitemap', route('divisions.index'), $is('divisions.*')],
            $me->isSuperAdmin() ? ['Perusahaan & Logo', 'building', route('companies.index'), $is('companies.*')] : null,
            ['Kebijakan Akses', 'shield', route('policies.index'), $is('policies.*')],
        ])];
    } else {
        $menu[] = ['key' => 'master', 'label' => 'Master', 'icon' => 'book', 'active' => $is('accounts.*'), 'items' => [
            ['Bagan Akun', 'book', route('accounts.index'), $is('accounts.*')],
        ]];
    }
@endphp
@php
    // Seksi aktif → judul remah roti & tab sub-menu di bawah judul halaman
    $activeSection = collect($menu)->first(fn ($m) => $m['active']);
    $subTabs = isset($activeSection['items']) && count($activeSection['items']) > 1 ? $activeSection['items'] : [];
    $initials = collect(preg_split('/\s+/', $activeCompany?->shortName() ?? 'FS'))->take(2)->map(fn ($w) => mb_substr($w, 0, 1))->implode('');
@endphp
<!DOCTYPE html>
<html lang="id" data-theme="{{ $activeCompany?->themeKey() ?? 'msa' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    @include('partials.mobile-head')
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Beranda') · {{ \App\Support\AppInfo::NAME }}</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}?v={{ \App\Support\AppInfo::VERSION }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}?v={{ \App\Support\AppInfo::VERSION }}">
    <script>try{if(localStorage.getItem('finexa-sidebar')==='mini')document.documentElement.classList.add('sb-collapsed')}catch(e){}</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="fs-body font-sans antialiased min-h-screen">
{{-- ============ SIDEBAR KIRI: logo · perusahaan · menu (bisa diciutkan) ============ --}}
<div class="fs-side-backdrop lg:hidden" data-side-close></div>
<aside id="fs-side" class="fs-side">
    <div class="fs-side-brand">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 min-w-0" title="{{ $activeCompany?->name }}">
            <img src="{{ asset('images/logo-fin-icon.png') }}" alt="Finexa" class="w-9 h-9 shrink-0 rounded-lg shadow-sm">
            <span class="fs-side-text leading-tight min-w-0">
                <span class="block fs-logo-font text-[18px] leading-none text-[#1e2f5c]">F<span class="text-[#c9972b]">I</span>N</span>
                <span class="block text-[10.5px] font-medium text-slate-500 truncate">Portal Management Satu Atap</span>
            </span>
        </a>
        <button type="button" class="fs-iconbtn ml-auto lg:hidden" data-side-close aria-label="Tutup menu"><x-icon name="x" class="w-5 h-5" /></button>
    </div>

    {{-- Kartu perusahaan aktif --}}
    <div class="fs-side-co">
        <div class="fs-side-co-card" title="{{ $activeCompany?->name }}">
            <x-icon name="building" class="w-4 h-4 shrink-0 opacity-80" />
            <div class="fs-side-text min-w-0 flex-1">
                <div class="text-[10px] font-semibold uppercase tracking-wider text-white/70">{{ $holding ? 'Perusahaan induk' : 'Perusahaan aktif' }}</div>
                @if(Access::canSwitchCompany($me))
                    <form method="POST" action="{{ route('company.switch') }}">@csrf
                        <select name="company_id" data-autosubmit class="fs-side-co-select" title="Ganti perusahaan">
                            @foreach(\App\Models\Company::orderByDesc('is_holding')->orderBy('code')->get() as $c)
                                <option value="{{ $c->id }}" @selected($activeCompany?->id === $c->id)>{{ $c->is_holding ? 'MSA · Induk' : $c->shortName() }}</option>
                            @endforeach
                        </select>
                    </form>
                @else
                    <div class="text-[13px] font-bold truncate">{{ $activeCompany?->shortName() }}</div>
                @endif
            </div>
        </div>
    </div>

    <nav class="fs-side-nav">
        @foreach($menu as $m)
            @if(isset($m['items']))
                @php $groupCount = collect($m['items'])->sum(fn ($it) => $it[4] ?? 0); @endphp
                <div class="fs-sg {{ $m['active'] ? 'open' : '' }}" data-sg="{{ $m['key'] }}">
                    <button type="button" class="fs-sl {{ $m['active'] ? 'active' : '' }}" data-sg-toggle title="{{ $m['label'] }}">
                        <span class="fs-sl-ico"><x-icon :name="$m['icon']" class="w-[18px] h-[18px]" /></span>
                        <span class="fs-side-text flex-1 text-left">{{ $m['label'] }}</span>
                        @if($groupCount)<span class="fs-count fs-side-text">{{ $groupCount }}</span>@endif
                        <x-icon name="chevron" class="fs-sg-caret fs-side-text w-3.5 h-3.5" />
                        @if($groupCount)<span class="fs-sl-dot"></span>@endif
                    </button>
                    <div class="fs-sg-items">
                        <div class="fs-sg-title">{{ $m['label'] }}</div>
                        @foreach($m['items'] as $it)
                            @php [$label, $icon, $href, $act] = $it; $count = $it[4] ?? 0; @endphp
                            <a href="{{ $href }}" class="fs-si {{ $act ? 'active' : '' }}"><span class="fs-si-dot"></span><span class="flex-1">{{ $label }}</span>@if($count)<span class="fs-count">{{ $count }}</span>@endif</a>
                        @endforeach
                    </div>
                </div>
            @else
                <a href="{{ route($m['route']) }}" class="fs-sl {{ $m['active'] ? 'active' : '' }}" title="{{ $m['label'] }}">
                    <span class="fs-sl-ico"><x-icon :name="$m['icon']" class="w-[18px] h-[18px]" /></span>
                    <span class="fs-side-text flex-1">{{ $m['label'] }}</span>
                </a>
            @endif
        @endforeach
    </nav>

    <div class="fs-side-foot">
        <button type="button" class="fs-side-collapse max-lg:hidden!" data-sidebar-collapse title="Ciutkan / lebarkan menu (Ctrl+B)">
            <x-icon name="chevrons-left" class="w-4 h-4 shrink-0" /><span class="fs-side-text">Ciutkan menu</span>
        </button>
        <div class="fs-side-text px-3 pt-2 text-[10.5px] text-slate-400">Finexa v{{ \App\Support\AppInfo::VERSION }}</div>
    </div>
</aside>

<div class="fs-shell min-h-screen flex flex-col">
{{-- ============ BAR ATAS: tombol menu · aksi cepat · akun ============ --}}
<header class="fs-topbar sticky top-0 z-30">
    <div class="flex items-center gap-2 h-14 px-4 lg:px-6">
        <button type="button" class="fs-iconbtn lg:hidden" data-side-open aria-label="Buka menu"><x-icon name="menu" class="w-5 h-5" /></button>
        <button type="button" class="fs-iconbtn hidden lg:grid" data-sidebar-collapse aria-label="Ciutkan menu" title="Ciutkan / lebarkan menu (Ctrl+B)"><x-icon name="menu" class="w-5 h-5" /></button>
        <div class="min-w-0 text-sm text-slate-500 truncate hidden sm:block"><span class="font-semibold text-slate-800">{{ $activeCompany?->name }}</span> · {{ now()->translatedFormat('l, d F Y') }}</div>
        <div class="ml-auto flex items-center gap-2">
            @if(Access::canApproveAny())
                <a href="{{ route('transactions.approvals') }}" class="fs-iconbtn relative" title="Transaksi menunggu persetujuan">
                    <x-icon name="bell" class="w-5 h-5" />@if($pendingCount)<span class="absolute -top-1 -right-1 fs-count">{{ $pendingCount }}</span>@endif
                </a>
            @endif
            @if(Access::canCreateTx())
                <div class="relative hidden sm:block" data-dropdown>
                    <button type="button" data-toggle="#quick-add" class="btn btn-primary btn-sm"><x-icon name="plus" class="w-4 h-4" /> Catat <x-icon name="chevron" class="w-3 h-3" /></button>
                    <div id="quick-add" class="hidden fs-pop right-0 w-60">
                        <a href="{{ route('transactions.create', ['type' => 'in']) }}" class="fs-drop-item"><span class="fs-drop-ico text-teal-700 bg-teal-50"><x-icon name="in" class="w-4 h-4" /></span><span>Kas Masuk<span class="block text-[11px] text-slate-400 font-normal">Penerimaan uang</span></span></a>
                        <a href="{{ route('transactions.create', ['type' => 'out']) }}" class="fs-drop-item"><span class="fs-drop-ico text-orange-700 bg-orange-50"><x-icon name="out" class="w-4 h-4" /></span><span>Kas Keluar<span class="block text-[11px] text-slate-400 font-normal">Pembayaran / biaya</span></span></a>
                        <a href="{{ route('transactions.create', ['type' => 'transfer']) }}" class="fs-drop-item"><span class="fs-drop-ico text-sky-700 bg-sky-50"><x-icon name="swap" class="w-4 h-4" /></span><span>Pindah Buku<span class="block text-[11px] text-slate-400 font-normal">Antar rekening sendiri</span></span></a>
                    </div>
                </div>
            @elseif($holding && Access::canViewConsolidation())
                <a href="{{ route('consolidation.daily') }}" class="btn btn-primary btn-sm hidden sm:inline-flex"><x-icon name="layers" class="w-4 h-4" /> Rekap Harian</a>
            @endif
            <div class="relative" data-dropdown>
                <button type="button" data-toggle="#user-menu" class="flex items-center gap-2 rounded-full p-0.5 pr-2 hover:bg-slate-100 transition" aria-label="Menu akun">
                    <span class="fs-avatar">{{ $me->initials() }}</span>
                    <x-icon name="chevron" class="hidden md:block w-3.5 h-3.5 text-slate-400" />
                </button>
                <div id="user-menu" class="hidden fs-pop right-0 w-72">
                    <div class="flex items-center gap-3 px-3 py-3 mb-1 rounded-lg bg-slate-50">
                        <span class="fs-avatar">{{ $me->initials() }}</span>
                        <div class="min-w-0">
                            <div class="text-sm font-semibold text-slate-900 truncate">{{ $me->name }}</div>
                            <div class="text-[11px] text-slate-500 truncate">{{ $me->levelLabel() }} · {{ $me->company?->shortName() }}</div>
                            <div class="text-[11px] text-slate-400 truncate">{{ $me->email }}</div>
                        </div>
                    </div>
                    <a href="{{ route('profile.edit') }}" class="fs-drop-item"><span class="fs-drop-ico"><x-icon name="user" class="w-4 h-4" /></span> Profil & Ganti Password</a>
                    <form method="POST" action="{{ route('logout') }}">@csrf
                        <button class="fs-drop-item w-full text-red-600!"><span class="fs-drop-ico text-red-600 bg-red-50"><x-icon name="logout" class="w-4 h-4" /></span> Keluar</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</header>

{{-- ============ PITA JUDUL: remah roti · judul · aksi · tab sub-menu ============ --}}
<section class="fs-pagebar">
    <div class="fs-wrap pt-6 {{ $subTabs ? 'pb-0' : 'pb-6' }}">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div class="min-w-0">
                <div class="flex items-center gap-1.5 text-[11.5px] font-medium text-slate-500 mb-1">
                    <span class="fs-dot"></span>{{ $activeCompany?->name }}
                    @if($activeSection && isset($activeSection['items']))<span class="text-slate-300">/</span>{{ $activeSection['label'] }}@endif
                </div>
                <h1 class="text-[22px] lg:text-[26px] font-extrabold tracking-tight text-slate-900">@yield('title', 'Beranda')</h1>
                @hasSection('subtitle')<p class="text-sm text-slate-500 mt-0.5 max-w-3xl">@yield('subtitle')</p>@endif
            </div>
            <div class="flex flex-wrap items-center gap-2">@yield('actions')</div>
        </div>
        @if($subTabs)
            <nav class="fs-tabs mt-5 -mb-px">
                @foreach($subTabs as $it)
                    @php [$label, $icon, $href, $act] = $it; $count = $it[4] ?? 0; @endphp
                    <a href="{{ $href }}" class="fs-tab {{ $act ? 'active' : '' }}"><x-icon :name="$icon" class="w-4 h-4" />{{ $label }}@if($count)<span class="fs-count">{{ $count }}</span>@endif</a>
                @endforeach
            </nav>
        @endif
    </div>
</section>

<main class="fs-wrap flex-1 w-full py-6 pb-28 lg:pb-8 space-y-6">
    @if($readOnly)
        <div class="fs-note"><x-icon name="eye" class="w-4 h-4 shrink-0" /> <span>Mode baca: Anda membuka data <b>{{ $activeCompany?->name }}</b> sebagai pengguna {{ $me->company?->name }}. Data hanya dapat dilihat.</span></div>
    @endif
    @if(session('success'))
        <div data-flash class="fs-note fs-note-ok"><x-icon name="check" class="w-4 h-4 shrink-0" /> {{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="fs-note fs-note-err"><x-icon name="alert" class="w-4 h-4 shrink-0 mt-0.5" /><ul class="list-disc pl-4">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif
    @yield('content')
</main>

{{-- Navigasi bawah (HP): bilah mengambang dengan tombol catat di tengah --}}
@php
    $tabs = [
        ['Beranda', 'home', route('dashboard'), $is('dashboard')],
        $holding ? ['Rekap', 'layers', route('consolidation.daily'), $is('consolidation.daily')] : ['Transaksi', 'list', route('transactions.index'), $is('transactions.index', 'transactions.show', 'transactions.approvals')],
        null,
        $holding ? ['Saldo', 'bank', route('consolidation.balances'), $is('consolidation.balances')] : ['Kas & Bank', 'bank', route('cash-accounts.index'), $is('cash-accounts.*', 'cashbook', 'closings.*')],
    ];
@endphp
<nav class="fs-bottombar lg:hidden">
    @foreach($tabs as $t)
        @if($t === null)
            @if(Access::canCreateTx())
                <a href="{{ route('transactions.create', ['type' => 'out']) }}" class="fs-fab" aria-label="Catat transaksi"><x-icon name="plus" class="w-6 h-6" /></a>
            @else
                <a href="{{ Access::canViewConsolidation() ? route('consolidation.monthly') : route('reports.daily') }}" class="fs-fab" aria-label="Rekap"><x-icon name="table" class="w-6 h-6" /></a>
            @endif
            @continue
        @endif
        @php [$label, $icon, $href, $act] = $t; @endphp
        <a href="{{ $href }}" class="fs-bottom-item {{ $act ? 'active' : '' }}"><x-icon :name="$icon" class="w-5 h-5" />{{ $label }}</a>
    @endforeach
    <button type="button" data-side-open class="fs-bottom-item"><x-icon name="grid" class="w-5 h-5" />Menu</button>
</nav>

<footer class="border-t border-slate-200 bg-white">
    <div class="fs-wrap py-4 flex flex-wrap items-center gap-3 text-xs text-slate-500">
        <span class="font-semibold text-slate-700">Fin<span class="text-brand-600">exa</span> v{{ \App\Support\AppInfo::VERSION }}</span>
        <span>{{ \App\Support\AppInfo::TAGLINE }}</span>
        <span class="ml-auto">© {{ date('Y') }} {{ $activeCompany?->name }}</span>
    </div>
</footer>
</div>
</body>
</html>
