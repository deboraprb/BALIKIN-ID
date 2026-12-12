@props([
    'action',
    'categories',
    'showType' => false,
    'selectedType' => null,
    'searchPlaceholder' => 'Cari nama barang, ciri, atau lokasi',
])

<form class="lost-filter-form lost-filter-form--advanced" action="{{ $action }}" method="GET" role="search">
    <div class="lost-filter-form__field lost-filter-form__field--wide">
        <label class="lost-visually-hidden" for="filter-q">Cari nama barang</label>
        <input
            class="lost-control"
            id="filter-q"
            type="search"
            name="q"
            value="{{ request('q') }}"
            placeholder="{{ $searchPlaceholder }}"
        >
    </div>

    @if ($showType)
        <div class="lost-filter-form__field">
            <label class="lost-visually-hidden" for="filter-jenis">Jenis laporan</label>
            <select class="lost-control" id="filter-jenis" name="type">
                <option value="">Semua Jenis</option>
                <option value="lost" @selected(strtolower((string) $selectedType) === 'lost')>Barang Hilang</option>
                <option value="found" @selected(strtolower((string) $selectedType) === 'found')>Barang Temuan</option>
            </select>
        </div>
    @endif

    <div class="lost-filter-form__field">
        <label class="lost-visually-hidden" for="filter-kategori">Pilih kategori</label>
        <select class="lost-control" id="filter-kategori" name="category">
            <option value="">Semua Kategori</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected(request('category') == $category->id)>
                    {{ $category->name }}
                </option>
            @endforeach
        </select>
    </div>

    <div class="lost-filter-form__field">
        <label class="lost-visually-hidden" for="filter-warna">Warna barang</label>
        <input
            class="lost-control"
            id="filter-warna"
            type="text"
            name="color"
            value="{{ request('color') }}"
            list="filter-warna-saran"
            placeholder="Warna barang"
            autocomplete="off"
        >
        <datalist id="filter-warna-saran">
            @foreach (\App\Models\Report::colorSuggestions() as $colorOption)
                <option value="{{ $colorOption }}"></option>
            @endforeach
        </datalist>
    </div>

    <div class="lost-filter-form__field lost-filter-form__field--wide">
        <label class="lost-visually-hidden" for="filter-lokasi">Cari berdasarkan lokasi</label>
        <input
            class="lost-control"
            id="filter-lokasi"
            type="search"
            name="location"
            value="{{ request('location') }}"
            placeholder="Cari lokasi, misalnya Gedung A atau kantin"
        >
    </div>

    <div class="lost-filter-form__field">
        <label class="lost-filter-form__label" for="filter-tanggal-dari">Tanggal dari</label>
        <input class="lost-control" id="filter-tanggal-dari" type="date" name="date_from" value="{{ request('date_from') }}">
    </div>

    <div class="lost-filter-form__field">
        <label class="lost-filter-form__label" for="filter-tanggal-sampai">Tanggal sampai</label>
        <input class="lost-control" id="filter-tanggal-sampai" type="date" name="date_to" value="{{ request('date_to') }}">
    </div>

    <div class="lost-filter-form__actions">
        <button class="lost-button lost-button--navy" type="submit">Terapkan Filter</button>
        <a class="lost-button lost-button--light" href="{{ $action }}">Atur Ulang</a>
    </div>
</form>
