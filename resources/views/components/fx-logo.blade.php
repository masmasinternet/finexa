@props(['tone' => 'light', 'size' => 'md', 'sub' => true])
{{-- Logo Finexa: monogram FX + FINEXA + FINANCE EXCHANGE ACCOUNTING --}}
@php
    $s = ['sm' => ['m' => 'w-8 h-8', 't' => 'text-[15px]', 'u' => 'text-[6.5px]'], 'md' => ['m' => 'w-10 h-10', 't' => 'text-[19px]', 'u' => 'text-[7.5px]'], 'lg' => ['m' => 'w-16 h-16', 't' => 'text-[34px]', 'u' => 'text-[11px]'], 'xl' => ['m' => 'w-24 h-24', 't' => 'text-[52px]', 'u' => 'text-[15px]']][$size];
    $c = $tone === 'dark' ? 'text-[#0f2238]' : 'text-white';
    $c2 = $tone === 'dark' ? 'text-slate-500' : 'text-[#9fe7d8]';
@endphp
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5']) }}>
    <x-fx-mark :tone="$tone" class="{{ $s['m'] }} shrink-0" />
    <span class="leading-none">
        <span class="block fx-brand-font {{ $s['t'] }} {{ $c }} tracking-[0.06em]">FINEXA</span>
        @if($sub)<span class="block mt-1 font-semibold {{ $s['u'] }} {{ $c2 }} tracking-[0.22em] whitespace-nowrap">FINANCE EXCHANGE ACCOUNTING</span>@endif
    </span>
</span>
