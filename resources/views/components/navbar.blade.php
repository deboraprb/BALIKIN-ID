<nav class="navbar navbar-expand-lg balikin-navbar sticky-top" aria-label="Main navigation">
    <div class="container">
        <a class="navbar-brand balikin-brand" href="/" aria-label="Balikin.ID home">
            <span class="brand-mark" aria-hidden="true">
                <svg viewBox="0 0 40 40" fill="none">
                    <circle cx="20" cy="20" r="8" fill="currentColor"/>
                    <path d="M20 2v5M20 33v5M2 20h5m26 0h5M7.3 7.3l3.6 3.6m18.2 18.2 3.6 3.6m0-25.4-3.6 3.6m-18.2 18.2-3.6 3.6" stroke="currentColor" stroke-width="3" stroke-linecap="round"/>
                </svg>
            </span>
            <span>balikin<span class="brand-period">.</span>id</span>
        </a>

        <button class="navbar-toggler balikin-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#balikinNavigation" aria-controls="balikinNavigation" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="balikinNavigation">
            <ul class="navbar-nav mx-auto">
                <li class="nav-item"><a class="nav-link" href="#browse">Browse items</a></li>
                <li class="nav-item"><a class="nav-link" href="#how-it-works">How it works</a></li>
                <li class="nav-item"><a class="nav-link" href="#community">Our community</a></li>
            </ul>

            <div class="navbar-actions">
                @auth
                     <x-notification-dropdown />
                    <a href="{{ route('user.dashboard') }}" class="btn btn-outline-dark rounded-pill px-3">
                        Dashboard
                     </a>
                @else
                    <a href="{{ route('login') }}" class="btn btn-outline-dark rounded-pill px-3">
                        Masuk
                     </a>
                 @endauth

                <x-primary-button href="#reportModal" data-bs-toggle="modal" data-bs-target="#reportModal">
                    Report an item
                    <span aria-hidden="true">↗</span>
                 </x-primary-button>
            </div>
        </div>
    </div>
</nav>
