<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#fff8e7">
        <meta name="description" content="Balikin.ID membantu barang yang hilang menemukan jalan pulang.">

        <title>@yield('title', 'Balikin.ID — A little light can lead you home')</title>

        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body>
        <a class="skip-link" href="#main-content">Skip to content</a>
        <x-navbar />
        <main id="main-content">
            @yield('content')
        </main>
        <x-footer />
    </body>
</html>
