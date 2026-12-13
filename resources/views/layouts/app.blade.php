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
        <x-chatbot-widget />
    </body>
</html>
