@props(['value', 'label' => null])
<span {{ $attributes->merge(['class' => 'badge '.\App\Support\Options::badge($value)]) }}>{{ $label ?? $value }}</span>
