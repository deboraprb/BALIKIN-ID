@props([
    'value' => null,
    'id' => 'warna-barang',
])

<div class="lost-field">
    <label for="{{ $id }}">Warna Barang</label>
    <input
        class="lost-control"
        id="{{ $id }}"
        type="text"
        name="color"
        value="{{ old('color', $value) }}"
        maxlength="50"
        list="{{ $id }}-saran"
        placeholder="Contoh: Hitam, Biru Dongker"
        autocomplete="off"
    >
    <datalist id="{{ $id }}-saran">
        @foreach (\App\Models\Report::colorSuggestions() as $colorOption)
            <option value="{{ $colorOption }}"></option>
        @endforeach
    </datalist>
    <span class="lost-field__hint">Warna utama barang. Membantu pencarian dan pencocokan laporan.</span>
    @error('color')
        <span class="lost-field__error">{{ $message }}</span>
    @enderror
</div>
