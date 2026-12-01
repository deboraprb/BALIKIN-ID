@props([
    'name',
    'label',
    'type' => 'text',
    'id' => null,
    'placeholder' => '',
    'value' => null,
    'help' => null,
    'required' => false,
    'autocomplete' => null,
])

@php
    $inputId = $id ?? 'input-'.\Illuminate\Support\Str::slug($name);
    $hasError = $errors->has($name);
@endphp

<div class="form-field">
    <label class="form-label" for="{{ $inputId }}">
        {{ $label }}
        @if ($required)
            <span class="form-required" aria-hidden="true">*</span>
        @endif
    </label>

    @if ($type === 'textarea')
        <textarea
            id="{{ $inputId }}"
            name="{{ $name }}"
            class="form-control{{ $hasError ? ' is-invalid' : '' }}"
            placeholder="{{ $placeholder }}"
            @if ($required) required @endif
            @if ($autocomplete) autocomplete="{{ $autocomplete }}" @endif
            @if ($help) aria-describedby="{{ $inputId }}-help" @endif
        >{{ old($name, $value) }}</textarea>
    @else
        <input
            id="{{ $inputId }}"
            type="{{ $type }}"
            name="{{ $name }}"
            value="{{ old($name, $value) }}"
            class="form-control{{ $hasError ? ' is-invalid' : '' }}"
            placeholder="{{ $placeholder }}"
            @if ($required) required @endif
            @if ($autocomplete) autocomplete="{{ $autocomplete }}" @endif
            @if ($help) aria-describedby="{{ $inputId }}-help" @endif
        >
    @endif

    @if ($help)
        <div class="form-text" id="{{ $inputId }}-help">{{ $help }}</div>
    @endif
    @error($name)
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>
