@props(['tone' => 'light'])
{{-- Monogram FX Finexa. tone=light → untuk latar gelap (F putih); tone=dark → untuk latar terang (F navy). --}}
<svg viewBox="0 0 100 100" aria-hidden="true" {{ $attributes }}>
    <path fill="{{ $tone === 'dark' ? '#0f2238' : '#ffffff' }}" d="M10 14h50l-6 14H24v14h22l-5 12H24v32H10z"/>
    <path fill="{{ $tone === 'dark' ? '#0f2238' : '#ffffff' }}" d="M45 32h15l34 54H79z"/>
    <path fill="{{ $tone === 'dark' ? '#13a68a' : '#2ec4a6' }}" d="M50 86h15l33-72H83z"/>
</svg>
