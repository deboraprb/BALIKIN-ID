@props([
    'eyebrow',
    'title',
    'description',
    'action',
    'method' => 'POST',
    'cancelUrl',
    'submitLabel',
    'disabled' => false,
])

<section class="lost-form-card" aria-labelledby="judul-formulir">
    <span class="lost-eyebrow">{{ $eyebrow }}</span>
    <h1 id="judul-formulir">{{ $title }}</h1>
    <p class="lost-page-intro">{{ $description }}</p>

    @if ($errors->any())
        <div class="lost-alert lost-alert--error" role="alert">
            <p class="lost-alert__title">Periksa kembali informasi yang Anda isi.</p>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form class="lost-report-form" action="{{ $action }}" method="{{ strtoupper($method) === 'GET' ? 'GET' : 'POST' }}" enctype="multipart/form-data">
        @if (strtoupper($method) !== 'GET')
            @csrf
            @if (!in_array(strtoupper($method), ['GET', 'POST'], true))
                @method($method)
            @endif
        @endif

        {{ $slot }}

        <div class="lost-form-actions">
            <a class="lost-button lost-button--light" href="{{ $cancelUrl }}">Batal</a>
            <button class="lost-button lost-button--primary" type="submit" @disabled($disabled)>
                {{ $submitLabel }}
            </button>
        </div>
    </form>
</section>
