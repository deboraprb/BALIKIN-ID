@props([
    'action' => '#browse',
    'name' => 'q',
    'id' => 'item-search',
    'label' => 'Search lost and found items',
    'placeholder' => 'Try “blue backpack” or “Central Park”',
])

<form class="search-bar" action="{{ $action }}" method="GET" role="search">
    <label class="visually-hidden" for="{{ $id }}">{{ $label }}</label>
    <svg class="search-bar__icon" viewBox="0 0 24 24" fill="none" aria-hidden="true">
        <circle cx="10.8" cy="10.8" r="6.8" stroke="currentColor" stroke-width="1.8"/>
        <path d="m16 16 4.2 4.2" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
    </svg>
    <input id="{{ $id }}" type="search" name="{{ $name }}" value="{{ request($name) }}" placeholder="{{ $placeholder }}">
    <button type="submit" class="search-bar__submit">Search</button>
</form>
