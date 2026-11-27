@extends('layouts.app')

@section('title', 'Balikin.ID — A little light can lead you home')

@section('content')
    <section class="hero-section">
        <div class="container">
            <div class="row align-items-center g-5">
                <div class="col-lg-6">
                    <p class="eyebrow"><span class="eyebrow-spark" aria-hidden="true"></span> LOST SOMETHING? FOUND SOMETHING?</p>
                    <h1>A little light can <span>lead you home.</span></h1>
                    <p class="hero-copy">Good things find their way back. Share what you lost, help someone find what matters, and let a little hope do its thing.</p>

                    <div class="hero-actions">
                        <x-primary-button href="#browse">
                            Find an item
                            <span aria-hidden="true">↗</span>
                        </x-primary-button>
                        <x-secondary-button href="#reportModal" data-bs-toggle="modal" data-bs-target="#reportModal">
                            Share a report
                        </x-secondary-button>
                    </div>

                    <div class="hero-note">
                        <span class="hero-note__avatars" aria-hidden="true">
                            <span>R</span><span>A</span><span>M</span>
                        </span>
                        <p>A kinder way to bring things — and people — together.</p>
                    </div>
                </div>

                <div class="col-lg-6">
                    <div class="hero-art" aria-label="A hopeful found-item story">
                        <span class="hero-art__sun" aria-hidden="true"></span>
                        <span class="hero-art__spark hero-art__spark--one" aria-hidden="true">✦</span>
                        <span class="hero-art__spark hero-art__spark--two" aria-hidden="true">✦</span>
                        <div class="hero-story-card">
                            <div class="hero-story-card__top">
                                <span class="story-kicker">A LITTLE GOOD NEWS</span>
                                <span class="story-heart" aria-hidden="true">♡</span>
                            </div>
                            <div class="hero-object" aria-hidden="true">
                                <span class="hero-object__strap"></span>
                                <span class="hero-object__pocket"></span>
                            </div>
                            <div class="hero-story-card__bottom">
                                <div>
                                    <span class="story-kicker">FOUND NEAR THE GARDEN</span>
                                    <h2>One blue backpack.<br>One step closer.</h2>
                                </div>
                                <span class="story-arrow" aria-hidden="true">↗</span>
                            </div>
                        </div>
                        <div class="hero-floating-note">
                            <span class="floating-note__icon" aria-hidden="true">✓</span>
                            <span><strong>Hope is on its way</strong><small>Community match found</small></span>
                        </div>
                        <span class="hero-art__caption">Small moments. Happier endings.</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="how-section section-space" id="how-it-works">
        <div class="container">
            <div class="section-heading text-center">
                <p class="eyebrow">A SIMPLE WAY BACK</p>
                <h2>Lost things happen.<br><span>Finding them shouldn’t be hard.</span></h2>
            </div>
            <div class="row g-4 how-steps">
                <div class="col-md-4">
                    <article class="how-step">
                        <span class="how-step__number">01</span>
                        <span class="how-step__icon how-step__icon--yellow" aria-hidden="true">✳</span>
                        <h3>Tell us the little details</h3>
                        <p>Post a lost or found item with the details that help it stand out.</p>
                    </article>
                </div>
                <div class="col-md-4">
                    <article class="how-step">
                        <span class="how-step__number">02</span>
                        <span class="how-step__icon how-step__icon--cream" aria-hidden="true">⌕</span>
                        <h3>Let hope make a match</h3>
                        <p>Browse nearby reports and spot the one that feels familiar.</p>
                    </article>
                </div>
                <div class="col-md-4">
                    <article class="how-step">
                        <span class="how-step__number">03</span>
                        <span class="how-step__icon how-step__icon--navy" aria-hidden="true">♡</span>
                        <h3>Bring a good thing home</h3>
                        <p>Connect safely, confirm the details, and make someone’s day.</p>
                    </article>
                </div>
            </div>
        </div>
    </section>

    <section class="browse-section section-space" id="browse">
        <div class="container">
            <div class="browse-heading">
                <div>
                    <p class="eyebrow">A LITTLE HOPE, CLOSE BY</p>
                    <h2>Recently reported</h2>
                    <p class="section-copy">A few things the community is helping find their way home.</p>
                </div>
                <a class="text-link" href="#browse">Explore all items <span aria-hidden="true">↗</span></a>
            </div>

            <x-search-bar />

            <div class="browse-filters" aria-label="Filter item reports">
                <button class="filter-chip filter-chip--active" type="button" aria-pressed="true">All items</button>
                <button class="filter-chip" type="button" aria-pressed="false">Lost</button>
                <button class="filter-chip" type="button" aria-pressed="false">Found</button>
                <span class="filter-divider" aria-hidden="true"></span>
                <span class="filter-caption">Showing a few recent stories</span>
            </div>

            <div class="row g-4">
                <div class="col-sm-6 col-xl-3">
                    <x-item-card
                        title="Blue daypack"
                        category="Bags & backpacks"
                        location="North Park"
                        date="Today, 9:40 AM"
                        status="found"
                        image="https://images.unsplash.com/photo-1553062407-98eeb64c6a62?auto=format&amp;fit=crop&amp;w=800&amp;q=80"
                        alt="Blue backpack resting on a neutral background"
                        description="Found near the garden entrance."
                    />
                </div>
                <div class="col-sm-6 col-xl-3">
                    <x-item-card
                        title="Wireless headphones"
                        category="Electronics"
                        location="Riverside Cafe"
                        date="Yesterday"
                        status="lost"
                        image="https://images.unsplash.com/photo-1505740420928-5e560c06d30e?auto=format&amp;fit=crop&amp;w=800&amp;q=80"
                        alt="Wireless headphones on a warm neutral surface"
                        description="A much-loved pair, last seen after lunch."
                    />
                </div>
                <div class="col-sm-6 col-xl-3">
                    <x-item-card
                        title="Everyday watch"
                        category="Accessories"
                        location="City Library"
                        date="Yesterday"
                        status="found"
                        image="https://images.unsplash.com/photo-1523275335684-37898b6baf30?auto=format&amp;fit=crop&amp;w=800&amp;q=80"
                        alt="Minimal wristwatch photographed on a light background"
                        description="Handed in at the front desk."
                    />
                </div>
                <div class="col-sm-6 col-xl-3">
                    <x-item-card
                        title="Canvas tote"
                        category="Bags & backpacks"
                        location="Maple Street"
                        date="Monday"
                        status="lost"
                        image="https://images.unsplash.com/photo-1544816155-12df9643f363?auto=format&amp;fit=crop&amp;w=800&amp;q=80"
                        alt="Canvas bag with a notebook"
                        description="A small tote with a very big day inside."
                    />
                </div>
            </div>
        </div>
    </section>

    <section class="kindness-section section-space">
        <div class="container">
            <div class="kindness-card">
                <div class="kindness-card__sun" aria-hidden="true"></div>
                <div class="kindness-card__content">
                    <p class="eyebrow">GOOD THINGS COME FULL CIRCLE</p>
                    <h2>Be someone’s<br>little light today.</h2>
                    <p>Found something? A few thoughtful details can turn a long search into a lovely reunion.</p>
                    <x-primary-button href="#reportModal" data-bs-toggle="modal" data-bs-target="#reportModal">
                        Share a found item
                        <span aria-hidden="true">↗</span>
                    </x-primary-button>
                </div>
                <div class="kindness-illustration" aria-hidden="true">
                    <span class="kindness-illustration__halo"></span>
                    <span class="kindness-illustration__bag">
                        <span></span>
                    </span>
                    <span class="kindness-illustration__spark kindness-illustration__spark--a">✦</span>
                    <span class="kindness-illustration__spark kindness-illustration__spark--b">✦</span>
                    <span class="kindness-illustration__ground"></span>
                </div>
            </div>
        </div>
    </section>

    <section class="component-preview section-space">
        <div class="container">
            <div class="browse-heading">
                <div>
                    <p class="eyebrow">THE BALIKIN DESIGN SYSTEM</p>
                    <h2>Warm by nature. Clear by design.</h2>
                    <p class="section-copy">A shared set of friendly, accessible building blocks for every page.</p>
                </div>
            </div>

            <div class="component-sample">
                <div class="component-sample__group">
                    <span class="component-label">BUTTONS</span>
                    <div class="d-flex flex-wrap gap-2">
                        <x-primary-button>Primary action <span aria-hidden="true">↗</span></x-primary-button>
                        <x-secondary-button>Secondary action</x-secondary-button>
                    </div>
                </div>
                <div class="component-sample__group">
                    <span class="component-label">STATUS</span>
                    <div class="d-flex flex-wrap gap-2">
                        <x-status-badge status="lost" />
                        <x-status-badge status="found" />
                        <x-status-badge status="proposed" />
                        <x-status-badge status="resolved" />
                    </div>
                </div>
                <div class="component-sample__group component-sample__group--input">
                    <span class="component-label">FORM INPUT</span>
                    <x-form-input
                        name="design_search"
                        label="A helpful little label"
                        placeholder="Type something here"
                        help="Clear labels make every next step feel easier."
                    />
                </div>
                <div class="component-sample__group component-sample__group--modal">
                    <span class="component-label">MODAL</span>
                    <x-secondary-button data-bs-toggle="modal" data-bs-target="#reportModal">
                        Preview report modal
                    </x-secondary-button>
                </div>
            </div>
        </div>
    </section>

    <x-modal
        id="reportModal"
        title="Let’s help it find its way home."
        description="Start with a few details. You can add the rest in the next step."
    >
        <div class="modal-form-preview">
            <x-form-input
                name="item_title"
                label="What did you lose or find?"
                placeholder="e.g. Blue backpack"
                required
            />
            <div class="form-field">
                <label class="form-label" for="report-type">I’m reporting</label>
                <select class="form-select" id="report-type" name="report_type">
                    <option value="lost">Something I lost</option>
                    <option value="found">Something I found</option>
                </select>
            </div>
            <x-primary-button type="button" class="w-100 justify-content-center">
                Continue
                <span aria-hidden="true">↗</span>
            </x-primary-button>
            <p class="modal-privacy-note">Your private details stay private. Always.</p>
        </div>
    </x-modal>
@endsection
