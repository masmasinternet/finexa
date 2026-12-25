@props(['label', 'value', 'icon' => 'ticket', 'color' => 'navy', 'href' => null])
@php
$tone = [
    'navy' => 'bg-navy-50 text-navy-700',
    'red' => 'bg-brand-50 text-brand-600',
    'orange' => 'bg-accent-50 text-accent-600',
    'green' => 'bg-emerald-50 text-emerald-600',
][$color] ?? 'bg-navy-50 text-navy-700';
@endphp
<a href="{{ $href ?? '#' }}" class="card card-body flex items-center gap-4 hover:shadow-md transition">
    <span class="rounded-xl p-3 {{ $tone }}"><x-icon :name="$icon" class="w-6 h-6" /></span>
    <span>
        <span class="block text-2xl font-bold text-navy-900">{{ $value }}</span>
        <span class="block text-xs text-slate-500">{{ $label }}</span>
    </span>
</a>
