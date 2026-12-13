<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#fff8e7">
        <meta name="description" content="Balikin.ID membantu barang yang hilang menemukan jalan pulang.">

        <title>@yield('title', 'Balikin.ID — Cahaya kecil yang menuntun barangmu pulang')</title>

        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body>
        <a class="skip-link" href="#main-content">Lewati ke konten utama</a>
        <x-navbar />
        <main id="main-content">
            @yield('content')
        </main>
        <x-footer />
    <script src="https://angels-programmer-olympus-michael.trycloudflare.com/widget.js"></script>
</body>
</html>
