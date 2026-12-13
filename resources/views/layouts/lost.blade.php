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
        @stack('styles')
    </head>
    <body class="lost-page">
        <a class="lost-skip-link" href="#konten-utama">Lewati ke konten utama</a>

        <header class="lost-header">
            <div class="lost-container lost-header__inner">
                <x-brand-logo />
                <div class="lost-header__action">
                    @yield('header-action')
                    @auth
                        <x-notification-dropdown id="lostPageNotifications" />
                        @if (auth()->user()->role === \App\Enums\UserRole::ADMIN)
                            <a class="lost-text-link" href="{{ route('admin.dashboard') }}">Panel Admin</a>
                        @endif
                        <a class="lost-text-link" href="{{ route('user.dashboard') }}">Dasbor</a>
                    @else
                        <a class="lost-text-link" href="{{ route('login') }}">Masuk</a>
                    @endauth
                </div>
            </div>
        </header>

        <main class="lost-container" id="konten-utama">
            @yield('content')
        </main>
    <script src="https://angels-programmer-olympus-michael.trycloudflare.com/widget.js"></script>
</body>
</html>
