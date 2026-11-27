@props(['status' => 'found', 'label' => null])

@php
    $statusValue = $status instanceof \BackedEnum ? $status->value : (string) $status;
    $statusKey = strtolower($statusValue);
    $statusLabels = [
        'lost' => 'Lost',
        'found' => 'Found',
        'proposed' => 'Possible match',
        'matched' => 'Matched',
        'resolved' => 'Reunited',
        'published' => 'Active',
        'pending' => 'Pending',
        'completed' => 'Returned',
        'rejected' => 'Closed',
    ];
    $statusLabel = $label ?? ($statusLabels[$statusKey] ?? ucfirst(str_replace('_', ' ', $statusKey)));
@endphp

<span {{ $attributes->class(['status-badge', 'status-badge--'.$statusKey]) }} aria-label="Status: {{ $statusLabel }}">
    <span class="status-badge__dot" aria-hidden="true"></span>
    {{ $statusLabel }}
</span>
