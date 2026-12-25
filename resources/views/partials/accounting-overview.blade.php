{{-- Ringkasan akuntansi (dipakai beranda PT & beranda MSA). Data: $acc (Insight::snapshot), $months (Insight::monthly), $periodGrid, $topEx, $periodCompanies --}}
@php
    use App\Support\Finance;
    $rp = fn ($v) => Finance::rupiah($v, true);
    $max = max(1, collect($months)->flatMap(fn ($m) => [$m['in'], $m['out']])->max());
    $eqTotal = max(1, $acc['liabilities'] + max(0, $acc['equity']));
    $liabPct = round($acc['liabilities'] / $eqTotal * 100);
    $statusCls = ['open' => 'open', 'closed' => 'closed', 'locked' => 'locked'];
@endphp
<section class="space-y-4">
    <div class="fx-sec">
        <span class="fx-sec-title">Ringkasan akuntansi</span>
        <span class="fx-sec-sub">Tahun buku {{ $acc['fy_start']->translatedFormat('M Y') }} – {{ $acc['date']->translatedFormat('d M Y') }} · hanya jurnal yang diposting</span>
        <a href="{{ route('ledger.trial', ($group ?? false) ? ['entitas' => 'grup'] : []) }}" class="ml-auto text-xs font-semibold text-brand-600 hover:underline">Neraca saldo →</a>
    </div>

    <div class="grid grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="fx-kpi">
            <div class="fx-kpi-top"><span class="fx-kpi-art t-g"><x-art name="pnl" class="w-7 h-7" /></span><span class="fx-kpi-lbl">Laba (rugi) bulan ini</span></div>
            <div class="fx-kpi-val {{ $acc['m_profit'] < 0 ? 'text-red-600' : 'text-[#0f2238]' }}">{{ $rp($acc['m_profit']) }}</div>
            <div class="fx-kpi-foot"><span class="text-teal-700">▲ {{ $rp($acc['m_revenue']) }}</span> pendapatan · <span class="text-orange-700">▼ {{ $rp($acc['m_expense']) }}</span> beban</div>
        </div>
        <div class="fx-kpi">
            <div class="fx-kpi-top"><span class="fx-kpi-art t-b"><x-art name="equity" class="w-7 h-7" /></span><span class="fx-kpi-lbl">Laba (rugi) tahun berjalan</span></div>
            <div class="fx-kpi-val {{ $acc['profit'] < 0 ? 'text-red-600' : 'text-[#0f2238]' }}">{{ $rp($acc['profit']) }}</div>
            <div class="fx-kpi-foot">Margin laba <b>{{ $acc['margin'] === null ? '–' : number_format($acc['margin'], 1, ',', '.').'%' }}</b> dari pendapatan {{ $rp($acc['revenue']) }}</div>
        </div>
        <div class="fx-kpi">
            <div class="fx-kpi-top"><span class="fx-kpi-art t-p"><x-art name="balance-sheet" class="w-7 h-7" /></span><span class="fx-kpi-lbl">Total aset</span></div>
            <div class="fx-kpi-val text-[#0f2238]">{{ $rp($acc['assets']) }}</div>
            <div class="fx-kpi-foot">Kas & setara kas <b>{{ $rp($acc['cash']) }}</b></div>
        </div>
        <div class="fx-kpi">
            <div class="fx-kpi-top"><span class="fx-kpi-art t-o"><x-art name="trial" class="w-7 h-7" /></span><span class="fx-kpi-lbl">Rasio keuangan</span></div>
            <div class="fx-kpi-val text-[#0f2238]">{{ $acc['current_ratio'] === null ? '–' : number_format($acc['current_ratio'], 2, ',', '.').'×' }}</div>
            <div class="fx-kpi-foot">Rasio lancar · DER <b>{{ $acc['der'] === null ? '–' : number_format($acc['der'], 2, ',', '.').'×' }}</b></div>
        </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-4">
        {{-- Persamaan akuntansi --}}
        <div class="card">
            <div class="card-header"><span class="card-title">Posisi keuangan</span>
                <span class="fx-chip {{ abs($acc['check']) < 1 ? 'ok' : 'bad' }}">{{ abs($acc['check']) < 1 ? 'Seimbang' : 'Selisih '.$rp($acc['check']) }}</span></div>
            <div class="card-body space-y-4">
                <div class="text-[12px] font-semibold text-slate-500">Aset = Liabilitas + Ekuitas</div>
                <div>
                    <div class="flex justify-between text-[12px] mb-1"><span class="font-semibold text-slate-700">Aset</span><span class="tabular-nums font-bold text-slate-900">{{ Finance::rupiah($acc['assets']) }}</span></div>
                    <div class="fx-eqbar"><span style="width:100%" class="bg-[#0f2238]" title="Aset {{ Finance::rupiah($acc['assets']) }}"></span></div>
                </div>
                <div>
                    <div class="flex justify-between text-[12px] mb-1"><span class="font-semibold text-slate-700">Liabilitas + Ekuitas</span><span class="tabular-nums font-bold text-slate-900">{{ Finance::rupiah($acc['liabilities'] + $acc['equity']) }}</span></div>
                    <div class="fx-eqbar"><span style="width:{{ $liabPct }}%" class="bg-orange-500" title="Liabilitas {{ Finance::rupiah($acc['liabilities']) }}"></span><span style="width:{{ 100 - $liabPct }}%" class="bg-teal-600" title="Ekuitas {{ Finance::rupiah($acc['equity']) }}"></span></div>
                    <div class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-[11.5px] text-slate-600">
                        <span class="inline-flex items-center gap-1.5"><i class="w-2.5 h-2.5 rounded-sm bg-orange-500"></i>Liabilitas <b class="tabular-nums text-slate-800">{{ $rp($acc['liabilities']) }}</b></span>
                        <span class="inline-flex items-center gap-1.5"><i class="w-2.5 h-2.5 rounded-sm bg-teal-600"></i>Ekuitas <b class="tabular-nums text-slate-800">{{ $rp($acc['equity']) }}</b></span>
                    </div>
                </div>
                <p class="text-[11.5px] text-slate-500 leading-relaxed">Ekuitas sudah termasuk laba tahun berjalan {{ $rp($acc['profit']) }}.</p>
            </div>
        </div>

        {{-- Pendapatan vs beban 6 bulan --}}
        <div class="card xl:col-span-2">
            <div class="card-header"><span class="card-title">Pendapatan vs beban · 6 bulan</span>
                <span class="flex items-center gap-3 text-[11.5px] text-slate-600"><span class="inline-flex items-center gap-1.5"><i class="w-2.5 h-2.5 rounded-sm bar-in"></i>Pendapatan</span><span class="inline-flex items-center gap-1.5"><i class="w-2.5 h-2.5 rounded-sm bar-out"></i>Beban</span></span></div>
            <div class="card-body">
                <div class="fx-mbars">
                    @foreach($months as $m)
                        <div class="fx-mcol">
                            <div class="fx-mpair">
                                <span class="bar-in" style="height:{{ max(2, round($m['in'] / $max * 100)) }}%" title="{{ $m['label'] }} · Pendapatan {{ Finance::rupiah($m['in']) }}"></span>
                                <span class="bar-out" style="height:{{ max(2, round($m['out'] / $max * 100)) }}%" title="{{ $m['label'] }} · Beban {{ Finance::rupiah($m['out']) }}"></span>
                            </div>
                            <div class="fx-mlabel">{{ $m['label'] }}</div>
                            <div class="fx-mprofit {{ $m['profit'] < 0 ? 'text-red-600' : 'text-slate-800' }}">{{ $rp($m['profit']) }}</div>
                        </div>
                    @endforeach
                </div>
                <div class="mt-1 text-[11px] text-slate-400">Angka di bawah tiap bulan = laba (rugi) bulan tersebut. Arahkan kursor ke batang untuk nilai lengkap.</div>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-4">
        {{-- Status tutup buku --}}
        <div class="card xl:col-span-2">
            <div class="card-header"><span class="card-title">Tutup buku {{ now()->year }}</span>
                <span class="flex items-center gap-3 text-[11px] text-slate-500"><span class="inline-flex items-center gap-1"><i class="fx-pc open"></i>Terbuka</span><span class="inline-flex items-center gap-1"><i class="fx-pc closed"></i>Ditutup</span><span class="inline-flex items-center gap-1"><i class="fx-pc locked"></i>Dikunci</span></span></div>
            <div class="card-body overflow-x-auto">
                <table class="w-full text-[12px]">
                    <thead><tr><th class="text-left font-semibold text-slate-400 pb-2 pr-3"></th>@for($m = 1; $m <= 12; $m++)<th class="font-semibold text-slate-400 pb-2">{{ \Carbon\Carbon::create(null, $m, 1)->translatedFormat('M') }}</th>@endfor</tr></thead>
                    <tbody>
                        @foreach($periodCompanies as $pc)
                            <tr>
                                <td class="pr-3 py-1 font-semibold text-slate-700 whitespace-nowrap">{{ $pc->shortName() }}</td>
                                @for($m = 1; $m <= 12; $m++)
                                    @php $st = $periodGrid[$pc->id][$m] ?? 'open'; $future = $m > now()->month; @endphp
                                    <td class="py-1 px-0.5"><span class="fx-pcell {{ $future ? 'future' : $statusCls[$st] }} {{ $m === now()->month ? 'now' : '' }}" title="{{ $pc->shortName() }} · {{ \Carbon\Carbon::create(null, $m, 1)->translatedFormat('F') }}: {{ $future ? 'belum berjalan' : \App\Models\FiscalPeriod::STATUS[$st] }}"></span></td>
                                @endfor
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <a href="{{ route('periods.index', ($group ?? false) ? ['entitas' => 'grup'] : []) }}" class="inline-block mt-3 text-xs font-semibold text-brand-600 hover:underline">Buka Tutup Buku Bulanan →</a>
            </div>
        </div>

        {{-- Beban terbesar --}}
        <div class="card">
            <div class="card-header"><span class="card-title">Beban terbesar tahun ini</span></div>
            <div class="card-body space-y-3">
                @php $topMax = max(1, collect($topEx)->max('total')); @endphp
                @forelse($topEx as $e)
                    <div>
                        <div class="flex justify-between gap-3 text-[12px]"><span class="truncate text-slate-700"><span class="text-slate-400">{{ $e['code'] }}</span> {{ $e['name'] }}</span><b class="tabular-nums text-slate-900">{{ $rp($e['total']) }}</b></div>
                        <div class="mt-1 h-1.5 rounded-full bg-slate-100"><div class="h-1.5 rounded-full bar-out" style="width:{{ round($e['total'] / $topMax * 100) }}%"></div></div>
                    </div>
                @empty
                    <p class="text-sm text-slate-500">Belum ada beban yang diposting.</p>
                @endforelse
            </div>
        </div>
    </div>
</section>
