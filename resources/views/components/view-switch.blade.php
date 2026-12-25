@props(['current', 'views' => ['table' => 'Tabel', 'list' => 'Daftar', 'grid' => 'Kartu']])
@php $icons = ['table' => 'table', 'list' => 'rows', 'grid' => 'grid', 'board' => 'board', 'chart' => 'sitemap']; @endphp
<div {{ $attributes->merge(['class' => 'view-switch']) }} role="group" aria-label="Pilihan tampilan">
    @foreach($views as $k => $label)
        <a href="{{ request()->fullUrlWithQuery(['view' => $k, 'page' => null]) }}" class="{{ $current === $k ? 'active' : '' }}" title="Tampilan {{ $label }}">
            <x-icon :name="$icons[$k] ?? 'list'" class="w-4 h-4" /><span class="hidden sm:inline">{{ $label }}</span>
        </a>
    @endforeach
</div>
