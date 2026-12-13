<footer class="balikin-footer">
    <div class="container">
        <div class="footer-main">
            <div class="footer-brand">
                <x-brand-logo class="balikin-brand--footer" />
                <p>Cahaya kecil yang menuntun barangmu pulang.</p>
            </div>

            <div class="footer-links">
                <div>
                    <h2>Jelajahi</h2>
                    <a href="{{ route('search.index') }}">Jelajahi barang</a>
                    <a href="{{ route('lost.index') }}">Barang hilang</a>
                    <a href="{{ route('found.index') }}">Barang temuan</a>
                    <a href="{{ url('/#how-it-works') }}">Cara kerja</a>
                </div>
                <div>
                    <h2>Laporkan</h2>
                    <a href="{{ route('lost.create') }}">Lapor barang hilang</a>
                    <a href="{{ route('found.create') }}">Lapor barang temuan</a>
                </div>
            </div>
        </div>

        <div class="footer-bottom">
            <span>© {{ date('Y') }} Balikin.ID</span>
            <span>Dibuat dengan sepenuh hati, untuk hal-hal yang berarti.</span>
        </div>
    </div>
</footer>
