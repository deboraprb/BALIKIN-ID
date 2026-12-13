<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#fff8e7">
        <meta name="description" content="@yield('description', 'Panel Administrasi Balikin.ID')">
        <title>@yield('title', 'Panel Admin — Balikin.ID')</title>

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:ital,wght@0,400;0,500;0,600;0,700;1,400&family=Plus+Jakarta+Sans:wght@600;700;800&family=Space+Mono:ital,wght@0,400;0,700;1,400&display=swap" rel="stylesheet">
        @fonts
        @vite(['resources/css/app.css', 'resources/css/pages/admin.css', 'resources/js/app.js'])
        @stack('styles')
    </head>
    <body class="admin-body">
        <a class="skip-link" href="#konten-admin">Lewati ke konten utama</a>

        <header class="admin-topbar sticky-top">
            <div class="container d-flex align-items-center justify-content-between py-3 gap-3">
                <div class="d-flex align-items-center gap-3">
                    <x-brand-logo :href="route('admin.dashboard')" label="Dasbor Admin Balikin.ID" />
                    <span class="admin-badge-role d-none d-sm-inline-flex">Administrator</span>
                </div>

                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <a href="{{ url('/') }}" class="btn btn-sm btn-outline-dark rounded-pill px-3">Beranda</a>
                    <a href="{{ route('user.dashboard') }}" class="btn btn-sm btn-outline-dark rounded-pill px-3">Dasbor Pengguna</a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-light border rounded-pill px-3">Keluar</button>
                    </form>
                </div>
            </div>
        </header>

        <div class="container admin-layout">
            <aside class="admin-sidebar" aria-label="Navigasi Admin">
                <a class="admin-nav-link {{ request()->routeIs('admin.dashboard') ? 'admin-nav-link--active' : '' }}" href="{{ route('admin.dashboard') }}">
                    Dasbor Admin
                </a>
                <a class="admin-nav-link {{ request()->routeIs('admin.reports.*') ? 'admin-nav-link--active' : '' }}" href="{{ route('admin.reports.index') }}">
                    Manajemen Laporan
                </a>
                <a class="admin-nav-link {{ request()->routeIs('admin.claims.*') ? 'admin-nav-link--active' : '' }}" href="{{ route('admin.claims.index') }}">
                    <span>Manajemen Klaim</span>
                    @php
                        $pendingClaimsBadge = \App\Models\Claim::query()->where('status', \App\Enums\ClaimStatus::PENDING->value)->count();
                    @endphp
                    @if ($pendingClaimsBadge > 0)
                        <span class="badge rounded-pill text-bg-dark">{{ $pendingClaimsBadge }}</span>
                    @endif
                </a>
                <a class="admin-nav-link {{ request()->routeIs('admin.matches.*') ? 'admin-nav-link--active' : '' }}" href="{{ route('admin.matches.index') }}">
                    <span>SmartMatch</span>
                    @php
                        $proposedMatchesBadge = \Illuminate\Support\Facades\Schema::hasTable('matches')
                            ? \App\Models\ReportMatch::query()->where('status', \App\Enums\MatchStatus::PROPOSED->value)->count()
                            : 0;
                    @endphp
                    @if ($proposedMatchesBadge > 0)
                        <span class="badge rounded-pill text-bg-dark">{{ $proposedMatchesBadge }}</span>
                    @endif
                </a>
                <a class="admin-nav-link {{ request()->routeIs('admin.flags.*') ? 'admin-nav-link--active' : '' }}" href="{{ route('admin.flags.index') }}">
                    <span>Laporan Mencurigakan</span>
                    @php
                        $openFlagsBadge = \Illuminate\Support\Facades\Schema::hasTable('report_flags')
                            ? \App\Models\ReportFlag::query()->where('status', \App\Enums\ReportFlagStatus::OPEN->value)->count()
                            : 0;
                    @endphp
                    @if ($openFlagsBadge > 0)
                        <span class="badge rounded-pill text-bg-danger">{{ $openFlagsBadge }}</span>
                    @endif
                </a>
                <a class="admin-nav-link {{ request()->routeIs('admin.users.*') ? 'admin-nav-link--active' : '' }}" href="{{ route('admin.users.index') }}">
                    Manajemen Pengguna
                </a>
                <a class="admin-nav-link {{ request()->routeIs('admin.categories.*') ? 'admin-nav-link--active' : '' }}" href="{{ route('admin.categories.index') }}">
                    Manajemen Kategori
                </a>
                <a class="admin-nav-link {{ request()->routeIs('admin.activities.*') ? 'admin-nav-link--active' : '' }}" href="{{ route('admin.activities.index') }}">
                    Log Aktivitas
                </a>
            </aside>

            <main id="konten-admin" class="min-w-0">
                @if (session('success'))
                    <div class="alert alert-success mb-4" role="status">{{ session('success') }}</div>
                @endif

                @if ($errors->any())
                    <div class="alert alert-danger mb-4" role="alert">
                        <ul class="mb-0 ps-3">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </body>
</html>
