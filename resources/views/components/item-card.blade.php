@props([
    'title',
    'category',
    'location',
    'date',
    'status' => 'found',
    'image' => null,
    'alt' => '',
    'description' => null,
    'href' => null,
])

<article class="item-card h-100">
    <div class="item-card__image-wrap">
        @if ($href)
            <a href="{{ $href }}" class="d-block w-100 h-100" aria-label="Lihat detail {{ $title }}">
                @if ($image)
                    <img class="item-card__image" src="{{ $image }}" alt="{{ $alt ?: $title }}" loading="lazy">
                @else
                    <div class="item-card__placeholder" role="img" aria-label="{{ $alt ?: $title }}"></div>
                @endif
            </a>
        @else
            @if ($image)
                <img class="item-card__image" src="{{ $image }}" alt="{{ $alt ?: $title }}" loading="lazy">
            @else
                <div class="item-card__placeholder" role="img" aria-label="{{ $alt ?: $title }}"></div>
            @endif
        @endif
        <div class="item-card__status">
            <x-status-badge :status="$status" />
        </div>
    </div>
    <div class="item-card__body">
        <p class="item-card__category">{{ $category }}</p>
        @if ($href)
            <h3><a href="{{ $href }}">{{ $title }}</a></h3>
        @else
            <h3>{{ $title }}</h3>
        @endif
        @if ($description)
            <p class="item-card__description">{{ $description }}</p>
        @endif
        <div class="item-card__meta">
            <span>
                <svg viewBox="0 0 20 20" fill="none" aria-hidden="true">
                    <path d="M16 8.3c0 4.2-6 9-6 9s-6-4.8-6-9a6 6 0 1 1 12 0Z" stroke="currentColor" stroke-width="1.5"/>
                    <circle cx="10" cy="8" r="2" stroke="currentColor" stroke-width="1.5"/>
                </svg>
                {{ $location }}
            </span>
            <span>{{ $date }}</span>
        </div>
    </div>
</article>
