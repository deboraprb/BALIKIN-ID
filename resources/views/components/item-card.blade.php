@props([
    'title',
    'category',
    'location',
    'date',
    'status' => 'found',
    'image' => null,
    'alt' => '',
    'description' => null,
])

<article class="item-card h-100">
    <div class="item-card__image-wrap">
        @if ($image)
            <img class="item-card__image" src="{{ $image }}" alt="{{ $alt ?: $title }}" loading="lazy">
        @else
            <div class="item-card__placeholder" role="img" aria-label="{{ $alt ?: $title }}"></div>
        @endif
        <div class="item-card__status">
            <x-status-badge :status="$status" />
        </div>
        <button class="item-card__save" type="button" data-save-toggle data-item-label="{{ $title }}" aria-label="Simpan {{ $title }}" aria-pressed="false">
            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <path d="M20.4 8.8c0 4.1-8.4 10-8.4 10s-8.4-5.9-8.4-10A4.4 4.4 0 0 1 12 6.7a4.4 4.4 0 0 1 8.4 2.1Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/>
            </svg>
        </button>
    </div>
    <div class="item-card__body">
        <p class="item-card__category">{{ $category }}</p>
        <h3>{{ $title }}</h3>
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
