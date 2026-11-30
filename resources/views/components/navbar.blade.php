<nav class="navbar navbar-expand-lg balikin-navbar sticky-top" aria-label="Main navigation">
    <div class="container">
        <a class="navbar-brand balikin-brand" href="{{ url('/') }}" aria-label="Balikin.ID home">
            <span class="brand-mark" aria-hidden="true" style="color: #F59E0B;">
                <svg viewBox="0 0 40 40" fill="none">
                    <circle cx="20" cy="20" r="8" fill="#FBBF24"/>
                    <path d="M20 2v5M20 33v5M2 20h5m26 0h5M7.3 7.3l3.6 3.6m18.2 18.2 3.6 3.6m0-25.4-3.6 3.6m-18.2 18.2-3.6 3.6" stroke="#F59E0B" stroke-width="3" stroke-linecap="round"/>
                </svg>
            </span>
            <span>balikin<span class="brand-period" style="color: #FBBF24;">.</span>id</span>
        </a>

        <button class="navbar-toggler balikin-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#balikinNavigation" aria-controls="balikinNavigation" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="balikinNavigation">
            <ul class="navbar-nav mx-auto">
                <li class="nav-item"><a class="nav-link" href="#browse">{{ __('ui.nav_browse') }}</a></li>
                <li class="nav-item"><a class="nav-link" href="#how-it-works">{{ __('ui.nav_how_it_works') }}</a></li>
                <li class="nav-item"><a class="nav-link" href="#community">{{ __('ui.nav_community') }}</a></li>
            </ul>

            <div class="navbar-actions d-flex align-items-center gap-2">
                <div class="btn-group btn-group-sm" role="group" aria-label="Language switcher">
                    <a href="{{ route('lang.switch', 'id') }}"
                       class="btn {{ app()->getLocale() === 'id' ? 'btn-warning fw-semibold' : 'btn-outline-secondary' }}">
                        ID
                    </a>
                    <a href="{{ route('lang.switch', 'en') }}"
                       class="btn {{ app()->getLocale() === 'en' ? 'btn-warning fw-semibold' : 'btn-outline-secondary' }}">
                        EN
                    </a>
                </div>

                <x-notification-dropdown />
                <x-primary-button href="#reportModal" data-bs-toggle="modal" data-bs-target="#reportModal">
                    {{ __('ui.report_item') }}
                    <span aria-hidden="true">↗</span>
                </x-primary-button>
            </div>
        </div>
    </div>
</nav>