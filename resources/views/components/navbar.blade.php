<nav class="navbar navbar-expand-lg balikin-navbar sticky-top" aria-label="Navigasi utama">
    <div class="container">
        <x-brand-logo class="navbar-brand" />

        <button class="navbar-toggler balikin-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#balikinNavigation" aria-controls="balikinNavigation" aria-expanded="false" aria-label="Buka atau tutup navigasi">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="balikinNavigation">
            <ul class="navbar-nav ms-auto me-lg-4">
                <li class="nav-item"><a class="nav-link" href="{{ route('search.index') }}">Jelajahi barang</a></li>
                <li class="nav-item"><a class="nav-link" href="{{ route('lost.index') }}">Barang Hilang</a></li>
                <li class="nav-item"><a class="nav-link" href="{{ route('found.index') }}">Barang Temuan</a></li>
                <li class="nav-item"><a class="nav-link" href="{{ url('/#how-it-works') }}">Cara kerja</a></li>
                <li class="nav-item"><a class="nav-link" href="{{ url('/#community') }}">Komunitas kami</a></li>
            </ul>

            <div class="navbar-actions">
                @auth
                    <x-notification-dropdown />
                    @if (auth()->user()->role === \App\Enums\UserRole::ADMIN)
                        <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-dark rounded-pill px-3">
                            Panel Admin
                        </a>
                    @endif
                    <a href="{{ route('user.dashboard') }}" class="btn btn-outline-dark rounded-pill px-3">
                        Dasbor
                    </a>
                @else
                    <a href="{{ route('login') }}" class="btn btn-outline-dark rounded-pill px-3">
                        Masuk
                    </a>
                @endauth

                <x-primary-button href="{{ url('/#reportModal') }}" data-bs-toggle="modal" data-bs-target="#reportModal">
                    Laporkan barang
                    <span aria-hidden="true">↗</span>
                </x-primary-button>
            </div>
        </div>
    </div>
</nav>
