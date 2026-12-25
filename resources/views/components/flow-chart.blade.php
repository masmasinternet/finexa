@props(['series' => [], 'height' => 200])
{{-- Grafik batang ganda: kas masuk (teal) vs kas keluar (oranye) per hari, dengan tooltip. --}}
@php
    use App\Support\Finance;
    $n = max(count($series), 1);
    $max = max(1, collect($series)->flatMap(fn ($v) => [$v['in'], $v['out']])->max());
    // skala "rapi" untuk garis bantu
    $pow = 10 ** floor(log10($max));
    $step = collect([1, 2, 2.5, 5, 10])->map(fn ($m) => $m * $pow)->first(fn ($s) => $max / $s <= 4) ?? $pow * 10;
    $top = ceil($max / $step) * $step;
    $W = 760; $H = $height; $padL = 58; $padB = 22; $padT = 8;
    $plotW = $W - $padL - 6; $plotH = $H - $padB - $padT;
    $slot = $plotW / $n; $bw = max(2, min(14, ($slot - 6) / 2));
    $y = fn ($v) => $padT + $plotH - ($v / $top) * $plotH;
    $everyLabel = (int) ceil($n / 8);
    $tin = collect($series)->sum('in'); $tout = collect($series)->sum('out');
@endphp
<div class="relative" data-flow-chart>
    <div class="flex flex-wrap items-center gap-4 text-xs text-slate-600 mb-2">
        <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded-sm bar-in"></span>Kas masuk · <b class="text-navy-900 tabular-nums">{{ Finance::rupiah($tin, true) }}</b></span>
        <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded-sm bar-out"></span>Kas keluar · <b class="text-navy-900 tabular-nums">{{ Finance::rupiah($tout, true) }}</b></span>
    </div>
    <svg viewBox="0 0 {{ $W }} {{ $H }}" class="w-full h-auto overflow-visible" role="img" aria-label="Grafik kas masuk dan kas keluar harian">
        @for($g = 0; $g <= $top; $g += $step)
            <line x1="{{ $padL }}" x2="{{ $W - 4 }}" y1="{{ $y($g) }}" y2="{{ $y($g) }}" stroke="#e2e8f0" stroke-width="1" @if($g > 0) stroke-dasharray="3 4" @endif />
            <text x="{{ $padL - 8 }}" y="{{ $y($g) + 3.5 }}" text-anchor="end" font-size="10" fill="#94a3b8">{{ str_replace('Rp ', '', Finance::rupiah($g, true)) }}</text>
        @endfor
        @foreach($series as $d => $v)
            @php $i = $loop->index; $x0 = $padL + $i * $slot + ($slot - (2 * $bw + 2)) / 2; @endphp
            <g data-tip="{{ \Illuminate\Support\Carbon::parse($d)->translatedFormat('D, d M Y') }}|{{ Finance::rupiah($v['in']) }}|{{ Finance::rupiah($v['out']) }}">
                <rect x="{{ $padL + $i * $slot }}" y="{{ $padT }}" width="{{ $slot }}" height="{{ $plotH }}" fill="transparent" class="hover:fill-navy-50" />
                @if($v['in'] > 0)<path class="bar-in" fill="#0d9488" d="M{{ $x0 }},{{ $y(0) }} V{{ min($y(0) - 1, $y($v['in']) + min(4, $bw / 2)) }} q0,-{{ min(4, $bw / 2) }} {{ min(4, $bw / 2) }},-{{ min(4, $bw / 2) }} h{{ $bw - 2 * min(4, $bw / 2) }} q{{ min(4, $bw / 2) }},0 {{ min(4, $bw / 2) }},{{ min(4, $bw / 2) }} V{{ $y(0) }} Z" />@endif
                @if($v['out'] > 0)<path fill="#ea580c" d="M{{ $x0 + $bw + 2 }},{{ $y(0) }} V{{ min($y(0) - 1, $y($v['out']) + min(4, $bw / 2)) }} q0,-{{ min(4, $bw / 2) }} {{ min(4, $bw / 2) }},-{{ min(4, $bw / 2) }} h{{ $bw - 2 * min(4, $bw / 2) }} q{{ min(4, $bw / 2) }},0 {{ min(4, $bw / 2) }},{{ min(4, $bw / 2) }} V{{ $y(0) }} Z" />@endif
            </g>
            @if($i % $everyLabel === 0 || ($loop->last && $i % $everyLabel >= $everyLabel / 2 + 0.5))
                <text x="{{ $padL + $i * $slot + $slot / 2 }}" y="{{ $H - 6 }}" text-anchor="middle" font-size="10" fill="#94a3b8">{{ \Illuminate\Support\Carbon::parse($d)->format('d/m') }}</text>
            @endif
        @endforeach
        <line x1="{{ $padL }}" x2="{{ $W - 4 }}" y1="{{ $y(0) }}" y2="{{ $y(0) }}" stroke="#cbd5e1" stroke-width="1" />
    </svg>
    <div data-chart-tip class="pointer-events-none absolute z-20 hidden rounded-xl bg-white px-3 py-2 text-xs shadow-xl ring-1 ring-slate-200 whitespace-nowrap"></div>
</div>
