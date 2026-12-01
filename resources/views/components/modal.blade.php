@props(['id', 'title', 'description' => null, 'size' => ''])

<div class="modal fade balikin-modal" id="{{ $id }}" tabindex="-1" aria-labelledby="{{ $id }}Title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered {{ $size === 'large' ? 'modal-lg' : '' }}">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h2 class="modal-title" id="{{ $id }}Title">{{ $title }}</h2>
                    @if ($description)
                        <p class="modal-description">{{ $description }}</p>
                    @endif
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                {{ $slot }}
            </div>
        </div>
    </div>
</div>
