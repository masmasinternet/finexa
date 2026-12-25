@php
    use App\Support\Access;
    use App\Support\Menu;
    $me = auth()->user();
    $activeCompany = Access::company();
    $holding = (bool) $activeCompany?->is_holding;
    $readOnly = ! Access::canWrite($me);
    $mods = Menu::modules();
    [$curMod, $curTile] = Menu::current($mods);
    $pendingCount = Access::canApproveAny() ? \App\Models\Transaction::where('company_id', $activeCompany?->id)->where('status', 'submitted')->count() : 0;
    $entities = Access::canSwitchCompany($me) ? \App\Models\Company::where('is_active', true)->orderByDesc('is_holding')->orderBy('code')->get() : collect();
    $entityLabel = $holding ? 'Semua PT · Konsolidasi' : $activeCompany?->shortName();
    $entityInitials = $holding ? 'MSA' : collect(preg_split('/\s+/', $activeCompany?->shortName() ?? 'PT'))->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
    $pageTitle = trim($__env->yieldContent('title', 'Beranda'));
@endphp
<!DOCTYPE html>
<html lang="id" data-theme="{{ $activeCompany?->themeKey() ?? 'msa' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    @include('partials.mobile-head')
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $pageTitle }} · {{ \App\Support\AppInfo::NAME }}</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}?v={{ \App\Support\AppInfo::VERSION }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}?v={{ \App\Support\AppInfo::VERSION }}">
    <script>try{localStorage.removeItem('finexa-dark')}catch(e){}</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased min-h-screen flex flex-col"
      data-ws-title="{{ $pageTitle }}" data-ws-url="{{ request()->fullUrl() }}" data-ws-key="{{ $activeCompany?->id }}" data-ws-home="{{ route('dashboard') }}">

{{-- ============ BAR ATAS: logo · entitas · cari menu · aksi ============ --}}
<header class="fx-top">
    <div class="flex items-center gap-2 lg:gap-3 h-15 px-3 lg:px-5">
        <button type="button" class="fs-iconbtn lg:hidden" data-drawer-open aria-label="Menu"><x-icon name="menu" class="w-5 h-5" /></button>
        <a href="{{ route('dashboard') }}" class="shrink-0 mr-1 lg:mr-3" title="Finexa · Finance Exchange Accounting">
            <x-fx-logo size="md" class="hidden sm:inline-flex" />
            <x-fx-mark class="w-9 h-9 sm:hidden" />
        </a>

        {{-- Pemilih entitas: Semua PT (Konsolidasi) atau satu PT --}}
        <div class="relative" data-dropdown>
            <button type="button" class="fx-entity" @if($entities->isNotEmpty()) data-toggle="#entity-menu" @endif title="{{ $activeCompany?->name }}">
                <span class="fx-entity-dot">{{ $entityInitials }}</span>
                <span class="min-w-0 hidden sm:block">
                    <span class="block text-[10px] font-semibold uppercase tracking-wider text-white/55 leading-none mb-0.5">{{ $holding ? 'Entitas' : 'Perusahaan' }}</span>
                    <span class="flex items-center gap-1.5 text-[13px] font-bold text-white leading-none max-w-44 truncate">{{ $entityLabel }}
                        @if(! $holding && $activeCompany)<span class="{{ $activeCompany->is_pkp ? 'fx-pkp' : 'fx-nonpkp' }}">{{ $activeCompany->is_pkp ? 'PKP' : 'Non-PKP' }}</span>@endif
                    </span>
                </span>
                @if($entities->isNotEmpty())<x-icon name="chevron" class="w-3.5 h-3.5 text-white/60" />@endif
            </button>
            @if($entities->isNotEmpty())
                <div id="entity-menu" class="hidden fs-pop left-0 w-80">
                    <form method="POST" action="{{ route('company.switch') }}">@csrf
                        @foreach($entities as $c)
                            @if($c->is_holding)
                                <button name="company_id" value="{{ $c->id }}" class="fs-drop-item w-full {{ $activeCompany?->id === $c->id ? 'active' : '' }}">
                                    <span class="fs-drop-ico"><x-icon name="layers" class="w-4 h-4" /></span>
                                    <span class="flex-1">Semua PT · Konsolidasi<span class="block text-[11px] font-normal text-slate-400">{{ $c->name }} — rekap seluruh PT</span></span>
                                </button>
                                <div class="my-1.5 border-t border-slate-100"></div>
                                <div class="px-2.5 pb-1 text-[10px] font-bold uppercase tracking-wider text-slate-400">Perusahaan</div>
                            @else
                                <button name="company_id" value="{{ $c->id }}" class="fs-drop-item w-full {{ $activeCompany?->id === $c->id ? 'active' : '' }}">
                                    <span class="fs-drop-ico text-[10px] font-extrabold">{{ $c->doc_prefix ?: $c->code }}</span>
                                    <span class="flex-1 min-w-0"><span class="block truncate">{{ $c->shortName() }}</span><span class="block text-[11px] font-normal text-slate-400 truncate">{{ $c->name }}</span></span>
                                    <span class="{{ $c->is_pkp ? 'fx-pkp' : 'fx-nonpkp' }}">{{ $c->is_pkp ? 'PKP' : 'Non-PKP' }}</span>
                                </button>
                            @endif
                        @endforeach
                    </form>
                </div>
            @endif
        </div>

        <button type="button" class="fx-search ml-1" data-cmd-open><x-icon name="search" class="w-4 h-4" /> Cari menu… <span class="fx-kbd">Ctrl K</span></button>

        <div class="ml-auto flex items-center gap-1.5">
            <button type="button" class="fs-iconbtn md:hidden" data-cmd-open aria-label="Cari menu"><x-icon name="search" class="w-5 h-5" /></button>
            @if(Access::canApproveAny())
                <a href="{{ route('transactions.approvals') }}" class="fs-iconbtn relative" title="Transaksi menunggu persetujuan">
                    <x-icon name="bell" class="w-5 h-5" />@if($pendingCount)<span class="absolute -top-1 -right-1 fs-count">{{ $pendingCount }}</span>@endif
                </a>
            @endif
            @if(Access::canCreateTx() || Access::canCreateJournal())
                <div class="relative hidden sm:block" data-dropdown>
                    <button type="button" data-toggle="#quick-add" class="btn btn-primary btn-sm h-9"><x-icon name="plus" class="w-4 h-4" /> Buat <x-icon name="chevron" class="w-3 h-3" /></button>
                    <div id="quick-add" class="hidden fs-pop right-0 w-64">
                        @if(Access::canCreateTx())
                            <a href="{{ route('transactions.create', ['type' => 'in']) }}" class="fs-drop-item"><span class="fs-drop-ico text-teal-700 bg-teal-50"><x-icon name="in" class="w-4 h-4" /></span><span>Kas Masuk<span class="block text-[11px] text-slate-400 font-normal">Penerimaan uang</span></span></a>
                            <a href="{{ route('transactions.create', ['type' => 'out']) }}" class="fs-drop-item"><span class="fs-drop-ico text-orange-700 bg-orange-50"><x-icon name="out" class="w-4 h-4" /></span><span>Kas Keluar<span class="block text-[11px] text-slate-400 font-normal">Pembayaran / biaya</span></span></a>
                            <a href="{{ route('transactions.create', ['type' => 'transfer']) }}" class="fs-drop-item"><span class="fs-drop-ico text-sky-700 bg-sky-50"><x-icon name="swap" class="w-4 h-4" /></span><span>Pindah Buku<span class="block text-[11px] text-slate-400 font-normal">Antar rekening sendiri</span></span></a>
                        @endif
                        @if(Access::canCreateJournal())
                            <a href="{{ route('journals.create') }}" class="fs-drop-item"><span class="fs-drop-ico text-indigo-700 bg-indigo-50"><x-icon name="journal" class="w-4 h-4" /></span><span>Jurnal Umum<span class="block text-[11px] text-slate-400 font-normal">Penyesuaian, koreksi, non-kas</span></span></a>
                        @endif
                    </div>
                </div>
            @endif
            <div class="relative" data-dropdown>
                <button type="button" data-toggle="#user-menu" class="flex items-center gap-2 rounded-full p-0.5 pr-2 hover:bg-white/10 transition" aria-label="Menu akun">
                    <span class="fs-avatar">{{ $me->initials() }}</span>
                    <x-icon name="chevron" class="hidden md:block w-3.5 h-3.5 text-white/60" />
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

<div class="fx-shell">
{{-- ============ REL IKON KIRI + PANEL UBIN (klik ikon → panel modul) ============ --}}
<div class="fx-side-backdrop" data-drawer-close></div>
<aside class="fx-rail" data-side>
    <nav class="fx-rail-nav">
        @foreach($mods as $m)
            @if(! $m['groups'])
                <a href="{{ $m['url'] }}" class="fx-ri {{ $m['active'] ? 'active' : '' }}" title="{{ $m['label'] }}">
                    <x-art :name="$m['art']" class="w-[26px] h-[26px]" /><span class="fx-ri-label">{{ $m['label'] }}</span>
                </a>
            @else
                @php $badge = collect($m['groups'])->flatMap(fn ($g) => $g['items'])->sum(fn ($i) => $i['badge'] ?? 0); @endphp
                <button type="button" class="fx-ri {{ $m['active'] ? 'active' : '' }}" data-mod="{{ $m['key'] }}" title="{{ $m['label'] }}">
                    <x-art :name="$m['art']" class="w-[26px] h-[26px]" /><span class="fx-ri-label">{{ $m['label'] }}</span>
                    @if($badge)<span class="fx-ri-badge">{{ $badge }}</span>@endif
                </button>
            @endif
        @endforeach
    </nav>
</aside>
@foreach($mods as $m)
    @continue(! $m['groups'])
    <div class="fx-panel" data-panel="{{ $m['key'] }}">
        <div class="fx-panel-head">
            <span>{{ $m['label'] }}</span>
            <button type="button" class="fs-iconbtn" data-panel-close aria-label="Tutup"><x-icon name="x" class="w-5 h-5" /></button>
        </div>
        @foreach($m['groups'] as $gi => $g)
            @continue(! $g['items'])
            @php $tone = ! empty($g['flow']) ? 'g' : ($g['title'] === 'Kontrol' ? 'b' : ($g['title'] === 'Master' ? 'o' : (['b', 'p', 'o'][$gi % 3]))); @endphp
            <div class="fx-pgroup">
                <div class="fx-pgt">{{ ! empty($g['flow']) ? 'Alur kerja — berurutan' : $g['title'] }}</div>
                <div class="fx-tiles {{ ! empty($g['flow']) ? 'flow' : '' }}">
                    @foreach($g['items'] as $it)
                        <a href="{{ $it['soon'] ? '#' : $it['url'] }}" class="fx-tile t-{{ $tone }} {{ $it['active'] ? 'active' : '' }} {{ $it['soon'] ? 'soon' : '' }}" title="{{ $it['soon'] ? 'Tersedia di Tahap 2' : $it['desc'] }}">
                            @if($it['badge'])<span class="fx-tile-badge">{{ $it['badge'] }}</span>@endif
                            @if($it['soon'])<span class="fx-tile-soon">Tahap 2</span>@endif
                            <span class="fx-tile-art"><x-art :name="$it['art']" class="w-11 h-11" /></span>
                            <span class="fx-tile-label">{{ $it['label'] }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
@endforeach

<div class="fx-main">
{{-- ============ TAB RUANG KERJA (halaman yang dibuka, diingat di browser) ============ --}}
<div class="fx-tabs hidden lg:block">
    <div class="fx-tabs-inner" data-ws-tabs></div>
</div>

{{-- ============ JUDUL HALAMAN ============ --}}
<section class="fx-head">
    <div class="fx-head-inner">
        <div class="min-w-0">
            <div class="fx-crumb mb-0.5">
                <span class="fs-dot"></span>{{ $holding ? 'Semua PT · Konsolidasi' : $activeCompany?->name }}
                @if($curMod && $curMod['groups'])<span class="text-slate-300">/</span>{{ $curMod['label'] }}@endif
            </div>
            <h1 class="fx-title">{{ $pageTitle }}</h1>
            @hasSection('subtitle')<p class="text-sm text-slate-500 mt-0.5 max-w-3xl">@yield('subtitle')</p>@endif
        </div>
        <div class="flex flex-wrap items-center gap-2">@yield('actions')</div>
    </div>
</section>

{{-- ============ BILAH INFO AKUNTANSI (periode, tahun buku, kontrol) ============ --}}
@php
    try {
        $infoIds = $holding ? \App\Models\Company::subsidiaries()->pluck('id')->all() : [$activeCompany->id];
        $info = \App\Support\Insight::strip($infoIds, $holding);
    } catch (\Throwable $e) { $info = null; }
@endphp
@if($info)
<div class="fx-info">
    <div class="fx-info-inner">
        <span class="fx-chip"><x-icon name="calendar" class="w-3.5 h-3.5" /> Periode <b>{{ $info['period'] }}</b>
            @php $ps = $info['period_status']; @endphp
            <span class="fx-dot {{ $ps === 'open' ? 'ok' : ($ps === 'closed' ? 'lock' : 'warn') }}"></span>{{ $ps === 'open' ? 'Terbuka' : ($ps === 'closed' ? 'Ditutup' : $info['open_count'].'/'.$info['entities'].' PT terbuka') }}
        </span>
        <span class="fx-chip"><x-icon name="book" class="w-3.5 h-3.5" /> Tahun buku <b>{{ $info['fy_label'] }}</b></span>
        <span class="fx-chip">Basis <b>Akrual</b> · <b>IDR</b></span>
        @if(! $holding && $activeCompany)
            <span class="fx-chip">{{ $activeCompany->is_pkp ? 'PKP' : 'Non-PKP' }} @if($activeCompany->npwp) · NPWP <b>{{ $activeCompany->npwp }}</b> @endif</span>
        @else
            <span class="fx-chip"><b>{{ $info['entities'] }}</b> entitas dikonsolidasi</span>
        @endif
        <span class="flex-1"></span>
        @if($info['prev_open'])
            <a href="{{ route('periods.index', $holding ? ['entitas' => 'grup'] : []) }}" class="fx-chip warn"><x-icon name="lock" class="w-3.5 h-3.5" /> {{ $info['prev_label'] }} belum ditutup{{ $holding ? ' ('.$info['prev_open'].' PT)' : '' }}</a>
        @endif
        <a href="{{ route('journals.index', ['status' => 'draft']) }}" class="fx-chip {{ $info['drafts'] ? 'warn' : '' }}"><x-icon name="journal" class="w-3.5 h-3.5" /> <b>{{ $info['drafts'] }}</b> jurnal draf</a>
        @if(! $holding)
            <a href="{{ route('transactions.approvals') }}" class="fx-chip {{ $info['pending_tx'] ? 'warn' : '' }}"><x-icon name="check" class="w-3.5 h-3.5" /> <b>{{ $info['pending_tx'] }}</b> menunggu persetujuan</a>
        @endif
        <a href="{{ route('ledger.trial', $holding ? ['entitas' => 'grup'] : []) }}" class="fx-chip {{ $info['balanced'] ? 'ok' : 'bad' }}">
            <x-icon name="{{ $info['balanced'] ? 'check' : 'alert' }}" class="w-3.5 h-3.5" /> {{ $info['balanced'] ? 'Debit = Kredit' : 'Selisih '.\App\Support\Finance::rupiah($info['diff']) }}
        </a>
    </div>
</div>
@endif

<main class="w-full max-w-[1440px] mx-auto px-4 lg:px-8 flex-1 py-6 pb-24 lg:pb-8 space-y-6">
    @if($readOnly && ! $holding)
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

<footer class="border-t border-slate-200 bg-white">
    <div class="max-w-[1440px] mx-auto px-4 lg:px-8 py-3.5 flex flex-wrap items-center gap-3 text-xs text-slate-500">
        <span class="font-semibold text-slate-700">Finexa v{{ \App\Support\AppInfo::VERSION }}</span>
        <span>{{ \App\Support\AppInfo::TAGLINE }}</span>
        <span class="ml-auto">© {{ date('Y') }} Management Satu Atap</span>
    </div>
</footer>
</div>{{-- /fx-main --}}
</div>{{-- /fx-shell --}}

{{-- ============ CARI MENU (Ctrl+K) ============ --}}
<div class="fx-cmd" data-cmd>
    <div class="fx-cmd-box">
        <div class="flex items-center gap-2 px-4 border-b border-slate-100">
            <x-icon name="search" class="w-4 h-4 text-slate-400" />
            <input type="text" class="w-full py-3.5 text-sm bg-transparent focus:outline-none" placeholder="Ketik nama menu, mis. jurnal, neraca, rekening…" data-cmd-input>
            <span class="fx-kbd">Esc</span>
        </div>
        <div class="max-h-80 overflow-y-auto py-1" data-cmd-list></div>
    </div>
    <script type="application/json" data-cmd-index>@json(Menu::searchIndex($mods))</script>
</div>
</body>
</html>
