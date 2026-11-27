@props(['href' => null, 'type' => 'button'])

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class(['btn', 'balikin-btn', 'balikin-btn--secondary']) }}>
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->class(['btn', 'balikin-btn', 'balikin-btn--secondary']) }}>
        {{ $slot }}
    </button>
@endif
