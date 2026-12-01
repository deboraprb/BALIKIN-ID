@props([
    'href' => url('/'),
    'label' => 'Beranda Balikin.ID',
])

<a href="{{ $href }}" {{ $attributes->class(['balikin-brand']) }} aria-label="{{ $label }}">
    <span class="brand-mark" aria-hidden="true">
        <svg viewBox="0 0 40 40" fill="none">
            <circle cx="20" cy="20" r="8" fill="currentColor"/>
            <path d="M20 2v5M20 33v5M2 20h5m26 0h5M7.3 7.3l3.6 3.6m18.2 18.2 3.6 3.6m0-25.4-3.6 3.6m-18.2 18.2-3.6 3.6" stroke="currentColor" stroke-width="3" stroke-linecap="round"/>
        </svg>
    </span>
    <span>balikin<span class="brand-period">.</span>id</span>
</a>
