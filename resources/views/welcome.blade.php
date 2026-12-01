@extends('layouts.app')

@section('title', 'Balikin.ID — Cahaya kecil yang menuntun barangmu pulang')

@section('content')
    <section class="hero-section">
        <div class="container">
            <div class="row align-items-center g-5">
                <div class="col-lg-6">
                    <p class="eyebrow"><span class="eyebrow-spark" aria-hidden="true"></span> KEHILANGAN BARANG? MENEMUKAN BARANG?</p>
                    <h1>Cahaya kecil yang <span>menuntunnya pulang.</span></h1>
                    <p class="hero-copy">Barang berharga selalu punya jalan kembali. Laporkan barang yang hilang, bantu orang lain menemukan miliknya, dan tumbuhkan harapan bersama.</p>

                    <div class="hero-actions">
                        <x-primary-button href="#browse">
                            Cari barang
                            <span aria-hidden="true">↗</span>
                        </x-primary-button>
                        <x-secondary-button href="#reportModal" data-bs-toggle="modal" data-bs-target="#reportModal">
                            Buat laporan
                        </x-secondary-button>
                    </div>

                    <div class="hero-note">
                        <span class="hero-note__avatars" aria-hidden="true">
                            <span>R</span><span>A</span><span>M</span>
                        </span>
                        <p>Cara yang lebih hangat untuk mempertemukan kembali barang dan pemiliknya.</p>
                    </div>
                </div>

                <div class="col-lg-6">
                    <div class="hero-art" aria-label="Kisah penuh harapan tentang barang temuan">
                        <span class="hero-art__sun" aria-hidden="true"></span>
                        <span class="hero-art__spark hero-art__spark--one" aria-hidden="true">✦</span>
                        <span class="hero-art__spark hero-art__spark--two" aria-hidden="true">✦</span>
                        <div class="hero-story-card">
                            <div class="hero-story-card__top">
                                <span class="story-kicker">KABAR BAIK HARI INI</span>
                                <span class="story-heart" aria-hidden="true">♡</span>
                            </div>
                            <div class="hero-object" aria-hidden="true">
                                <span class="hero-object__strap"></span>
                                <span class="hero-object__pocket"></span>
                            </div>
                            <div class="hero-story-card__bottom">
                                <div>
                                    <span class="story-kicker">DITEMUKAN DI DEKAT TAMAN</span>
                                    <h2>Satu tas punggung biru.<br>Selangkah lebih dekat pulang.</h2>
                                </div>
                                <span class="story-arrow" aria-hidden="true">↗</span>
                            </div>
                        </div>
                        <div class="hero-floating-note">
                            <span class="floating-note__icon" aria-hidden="true">✓</span>
                            <span><strong>Harapan sedang menuju pulang</strong><small>Kecocokan komunitas ditemukan</small></span>
                        </div>
                        <span class="hero-art__caption">Momen kecil. Akhir yang lebih bahagia.</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="how-section section-space" id="how-it-works">
        <div class="container">
            <div class="section-heading text-center">
                <p class="eyebrow">LANGKAH MUDAH KEMBALI PULANG</p>
                <h2>Kehilangan bisa terjadi.<br><span>Menemukannya tak seharusnya sulit.</span></h2>
            </div>
            <div class="row g-4 how-steps">
                <div class="col-md-4">
                    <article class="how-step">
                        <span class="how-step__number">01</span>
                        <span class="how-step__icon how-step__icon--yellow" aria-hidden="true">✳</span>
                        <h3>Ceritakan detail kecilnya</h3>
                        <p>Bagikan laporan barang hilang atau temuan beserta ciri khas yang mudah dikenali.</p>
                    </article>
                </div>
                <div class="col-md-4">
                    <article class="how-step">
                        <span class="how-step__number">02</span>
                        <span class="how-step__icon how-step__icon--cream" aria-hidden="true">⌕</span>
                        <h3>Biarkan harapan mempertemukan</h3>
                        <p>Telusuri laporan di sekitar dan temukan barang yang terasa familier.</p>
                    </article>
                </div>
                <div class="col-md-4">
                    <article class="how-step">
                        <span class="how-step__number">03</span>
                        <span class="how-step__icon how-step__icon--navy" aria-hidden="true">♡</span>
                        <h3>Antarkan kembali ke pemiliknya</h3>
                        <p>Terhubung dengan aman, pastikan detailnya, dan buat hari seseorang menjadi lebih indah.</p>
                    </article>
                </div>
            </div>
        </div>
    </section>

    <section class="browse-section section-space" id="browse">
        <div class="container">
            <div class="browse-heading">
                <div>
                    <p class="eyebrow">HARAPAN KECIL DI SEKITAR ANDA</p>
                    <h2>Baru saja dilaporkan</h2>
                    <p class="section-copy">Beberapa barang yang sedang dibantu komunitas untuk menemukan jalan pulang.</p>
                </div>
                <a class="text-link" href="{{ route('found.index') }}">Lihat barang temuan <span aria-hidden="true">↗</span></a>
            </div>

            <x-search-bar />

            <div class="browse-filters" aria-label="Filter laporan barang">
                <button class="filter-chip filter-chip--active" type="button" aria-pressed="true">Semua barang</button>
                <button class="filter-chip" type="button" aria-pressed="false">Hilang</button>
                <button class="filter-chip" type="button" aria-pressed="false">Ditemukan</button>
                <span class="filter-divider" aria-hidden="true"></span>
                <span class="filter-caption">Menampilkan beberapa laporan terbaru</span>
            </div>

            <div class="row g-4">
                <div class="col-sm-6 col-xl-3">
                    <x-item-card
                        title="Tas punggung biru"
                        category="Tas & ransel"
                        location="Taman Utara"
                        date="Hari ini, 09.40 WIB"
                        status="found"
                        image="https://images.unsplash.com/photo-1553062407-98eeb64c6a62?auto=format&amp;fit=crop&amp;w=800&amp;q=80"
                        alt="Tas punggung biru di atas latar belakang netral"
                        description="Ditemukan di dekat pintu masuk taman."
                    />
                </div>
                <div class="col-sm-6 col-xl-3">
                    <x-item-card
                        title="Headphone nirkabel"
                        category="Elektronik"
                        location="Kafe Tepi Sungai"
                        date="Kemarin"
                        status="lost"
                        image="https://images.unsplash.com/photo-1505740420928-5e560c06d30e?auto=format&amp;fit=crop&amp;w=800&amp;q=80"
                        alt="Headphone nirkabel di atas permukaan hangat yang netral"
                        description="Barang kesayangan, terakhir terlihat setelah makan siang."
                    />
                </div>
                <div class="col-sm-6 col-xl-3">
                    <x-item-card
                        title="Jam tangan harian"
                        category="Aksesori"
                        location="Perpustakaan Kota"
                        date="Kemarin"
                        status="found"
                        image="https://images.unsplash.com/photo-1523275335684-37898b6baf30?auto=format&amp;fit=crop&amp;w=800&amp;q=80"
                        alt="Jam tangan minimalis difoto di atas latar belakang terang"
                        description="Diserahkan ke meja informasi depan."
                    />
                </div>
                <div class="col-sm-6 col-xl-3">
                    <x-item-card
                        title="Tas jinjing kanvas"
                        category="Tas & ransel"
                        location="Jalan Cempaka"
                        date="Senin"
                        status="lost"
                        image="https://images.unsplash.com/photo-1544816155-12df9643f363?auto=format&amp;fit=crop&amp;w=800&amp;q=80"
                        alt="Tas kanvas dengan sebuah buku catatan"
                        description="Tas jinjing kecil berisi barang penting untuk hari yang padat."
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
                    <p class="eyebrow">KEBAIKAN SELALU BERBALAS KEBAIKAN</p>
                    <h2>Jadilah cahaya kecil<br>bagi seseorang hari ini.</h2>
                    <p>Menemukan sesuatu? Beberapa detail kecil yang Anda bagikan dapat mengubah pencarian panjang menjadi pertemuan yang hangat.</p>
                    <x-primary-button href="#reportModal" data-bs-toggle="modal" data-bs-target="#reportModal">
                        Laporkan barang temuan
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
                    <p class="eyebrow">SISTEM DESAIN BALIKIN</p>
                    <h2>Hangat secara alami. Jelas dalam rancangan.</h2>
                    <p class="section-copy">Kumpulan komponen ramah dan mudah diakses yang digunakan di setiap halaman.</p>
                </div>
            </div>

            <div class="component-sample">
                <div class="component-sample__group">
                    <span class="component-label">TOMBOL</span>
                    <div class="d-flex flex-wrap gap-2">
                        <x-primary-button>Aksi utama <span aria-hidden="true">↗</span></x-primary-button>
                        <x-secondary-button>Aksi sekunder</x-secondary-button>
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
                    <span class="component-label">INPUT FORMULIR</span>
                    <x-form-input
                        name="design_search"
                        label="Label kecil yang membantu"
                        placeholder="Ketik sesuatu di sini"
                        help="Label yang jelas membuat setiap langkah berikutnya terasa lebih mudah."
                    />
                </div>
                <div class="component-sample__group component-sample__group--modal">
                    <span class="component-label">KOTAK DIALOG</span>
                    <x-secondary-button data-bs-toggle="modal" data-bs-target="#reportModal">
                        Pratinjau kotak dialog laporan
                    </x-secondary-button>
                </div>
            </div>
        </div>
    </section>

    <x-modal
        id="reportModal"
        title="Mari bantu barang ini menemukan jalan pulang."
        description="Mulai dengan beberapa detail awal. Anda dapat melengkapinya di langkah berikutnya."
    >
        <form
            id="report-start-form"
            class="modal-form-preview"
            action="{{ route('found.create') }}"
            data-found-action="{{ route('found.create') }}"
            data-lost-action="{{ route('lost.create') }}"
            method="GET"
        >
            <x-form-input
                name="title"
                label="Barang apa yang hilang atau ditemukan?"
                placeholder="Contoh: Tas punggung biru"
                required
            />
            <div class="form-field">
                <label class="form-label" for="report-type">Saya ingin melaporkan</label>
                <select class="form-select" id="report-type" name="report_type" required>
                    <option value="found" selected>Barang yang saya temukan</option>
                    <option value="lost">Barang yang hilang</option>
                </select>
            </div>
            <x-primary-button type="submit" class="w-100 justify-content-center">
                Lanjutkan
                <span aria-hidden="true">↗</span>
            </x-primary-button>
            <p class="modal-privacy-note">Detail pribadi Anda akan selalu terjaga kerahasiaannya.</p>
        </form>
    </x-modal>
@endsection
