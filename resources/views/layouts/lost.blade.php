<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#fff8e7">
        <meta name="description" content="@yield('description', 'Laporkan barang hilang di Balikin.ID.')">
        <title>@yield('title', 'Barang Hilang — Balikin.ID')</title>

        @fonts
        @vite(['resources/css/app.css', 'resources/css/lost-items.css', 'resources/js/app.js'])
    </head>
    <body class="lost-page">
        <a class="lost-skip-link" href="#konten-utama">Lewati ke konten utama</a>

        <header class="lost-header">
            <div class="lost-container lost-header__inner">
                <a class="balikin-brand" href="{{ url('/') }}" aria-label="Beranda Balikin.ID">
                    <span class="brand-mark" aria-hidden="true">
                        <svg viewBox="0 0 40 40" fill="none">
                            <circle cx="20" cy="20" r="8" fill="currentColor"/>
                            <path d="M20 2v5M20 33v5M2 20h5m26 0h5M7.3 7.3l3.6 3.6m18.2 18.2 3.6 3.6m0-25.4-3.6 3.6m-18.2 18.2-3.6 3.6" stroke="currentColor" stroke-width="3" stroke-linecap="round"/>
                        </svg>
                    </span>
                    <span>balikin<span class="brand-period">.</span>id</span>
                </a>
                <div class="lost-header__action">
                    @yield('header-action')
                </div>
            </div>
        </header>

        <main class="lost-container" id="konten-utama">
            @yield('content')
        </main>
    </body>
</html>
