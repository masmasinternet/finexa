@props(['label', 'value', 'icon' => 'cash', 'edge' => null, 'hint' => null, 'href' => null])
<{{ $href ? 'a href='.$href : 'div' }} class="kpi block {{ $href ? 'hover:shadow-md transition' : '' }}" style="--edge: {{ $edge ?? 'var(--color-navy-200)' }}">
    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
            <div class="text-xs font-medium text-slate-500">{{ $label }}</div>
            <div class="mt-1.5 text-lg xl:text-xl 2xl:text-2xl font-semibold text-navy-900 tabular-nums break-words leading-tight">{{ $value }}</div>
            @if($hint)<div class="mt-1 text-[11px] text-slate-400">{{ $hint }}</div>@endif
        </div>
        <span class="grid place-items-center w-10 h-10 shrink-0 rounded-xl bg-navy-50 text-navy-600 ring-1 ring-inset ring-navy-100"><x-icon :name="$icon" class="w-5 h-5" /></span>
    </div>
    {{ $slot }}
</{{ $href ? 'a' : 'div' }}>
