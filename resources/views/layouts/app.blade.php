<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#fff8e7">
        <meta name="description" content="Balikin.ID membantu barang yang hilang menemukan jalan pulang.">

        <title>@yield('title', 'Balikin.ID — Cahaya kecil yang menuntun barangmu pulang')</title>

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:ital,wght@0,400;0,500;0,600;0,700;1,400&family=Plus+Jakarta+Sans:wght@600;700;800&family=Space+Mono:ital,wght@0,400;0,700;1,400&display=swap" rel="stylesheet">
        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @stack('styles')
    </head>
    <body>
        <a class="skip-link" href="#main-content">Lewati ke konten utama</a>
        <x-navbar />
        <main id="main-content">
            @yield('content')
        </main>
        <x-footer />

        <x-modal
            id="reportModal"
            title="Mari bantu barang ini menemukan jalan pulang."
            description="Mulai dengan beberapa detail awal. Anda dapat melengkapinya di langkah berikutnya."
        >
            <form
                id="report-start-form"
                class="modal-form-preview"
                action="{{ route('found.create') }}"
                data-found-action="{{ route('found.create') }}"
                data-lost-action="{{ route('lost.create') }}"
                method="GET"
            >
                <x-form-input
                    name="title"
                    label="Barang apa yang hilang atau ditemukan?"
                    placeholder="Contoh: Tas punggung biru"
                    required
                />
                <div class="form-field">
                    <label class="form-label" for="report-type">Saya ingin melaporkan</label>
                    <select class="form-select" id="report-type" name="report_type" required>
                        <option value="found" selected>Barang yang saya temukan</option>
                        <option value="lost">Barang yang hilang</option>
                    </select>
                </div>
                <x-primary-button type="submit" class="w-100 justify-content-center">
                    Lanjutkan
                    <span aria-hidden="true">↗</span>
                </x-primary-button>
                <p class="modal-privacy-note">Detail pribadi Anda akan selalu terjaga kerahasiaannya.</p>
            </form>
        </x-modal>

        <x-chatbot-widget />
    </body>
</html>
