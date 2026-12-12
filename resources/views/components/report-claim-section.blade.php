@props([
    'report',
    'existingClaim' => null,
    'handoverClaim' => null,
])

@php
    $isFoundReport = ($report->type instanceof \App\Enums\ReportType
        ? $report->type
        : \App\Enums\ReportType::tryFrom(strtoupper((string) $report->type))) === \App\Enums\ReportType::FOUND;

    $isDraft = $report->status === \App\Enums\ReportStatus::DRAFT;
    $isResolved = $report->status === \App\Enums\ReportStatus::RESOLVED;
    $isOwner = auth()->check() && (int) auth()->id() === (int) $report->user_id;

    $handoverStatus = $handoverClaim?->status instanceof \BackedEnum
        ? $handoverClaim->status->value
        : (string) ($handoverClaim?->status ?? '');
    $counterpart = $handoverClaim
        ? ($isOwner ? $handoverClaim->claimant : $handoverClaim->report?->user)
        : null;

    $claimStatusValue = $existingClaim?->status instanceof \BackedEnum
        ? $existingClaim->status->value
        : (string) ($existingClaim?->status ?? '');

    $hasBlockingClaim = $existingClaim !== null && in_array($claimStatusValue, ['pending', 'more_info_requested', 'approved', 'completed'], true);

    $buttonLabel = $isFoundReport ? 'Ajukan Klaim Kepemilikan' : 'Saya Menemukan Barang Ini';
    $panelTitle = $isFoundReport ? 'Formulir Klaim Kepemilikan Barang' : 'Formulir Klaim Penemuan Barang';
    $panelIntro = $isFoundReport
        ? 'Merasa barang ini milik Anda? Jelaskan bukti kepemilikan atau ciri khusus barang agar admin dapat memverifikasi kecocokan.'
        : 'Apakah Anda menemukan barang ini? Berikan ciri khusus barang yang Anda temukan agar admin dapat memverifikasi kecocokan dengan pelapor.';
    $proofLabel = $isFoundReport ? 'Bukti Kepemilikan / Ciri Khusus Barang' : 'Ciri Khusus Barang yang Ditemukan';
    $proofPlaceholder = $isFoundReport
        ? 'Contoh: Terdapat stiker kecil di bagian belakang, isi dompet berupa kartu identitas atas nama..., nomor seri...'
        : 'Contoh: Ditemukan di dekat meja baca lantai 2, warna bagian dalam..., ada gantungan kunci...';
@endphp

@if (session('success'))
    <div class="lost-alert lost-alert--success mt-4" role="status">{{ session('success') }}</div>
@endif

@if ($errors->any())
    <div class="lost-alert lost-alert--error mt-4" role="alert">
        <p class="lost-alert__title">Pengajuan klaim belum dapat diproses:</p>
        <ul>
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<section class="lost-claim-panel" id="form-klaim" aria-labelledby="judul-klaim">
    <div class="lost-claim-panel__header">
        <div>
            <span class="lost-eyebrow">{{ $isFoundReport ? 'KLAIM KEPEMILIKAN' : 'KLAIM PENEMUAN' }}</span>
            <h2 id="judul-klaim">{{ $panelTitle }}</h2>
        </div>

        @if (! $isDraft && ! $isResolved && auth()->check() && ! $isOwner && ! $hasBlockingClaim)
            <button
                type="button"
                class="lost-button lost-button--primary"
                id="btn-toggle-klaim"
                aria-expanded="true"
                aria-controls="form-pengajuan-klaim"
            >
                {{ $buttonLabel }}
            </button>
        @endif
    </div>

    @if ($isDraft)
        <div class="lost-detail-notice mb-0">
            <strong>Menunggu Verifikasi Admin:</strong> Laporan ini belum tampil di daftar publik. Pengajuan klaim akan dibuka setelah admin memverifikasi dan mempublikasikan laporan ini.
        </div>
    @elseif ($handoverClaim)
        <div class="lost-claim-status-box">
            <div class="lost-claim-status-box__top">
                <strong>Koordinasi Serah Terima Barang</strong>
                <x-status-badge :status="$handoverClaim->status" />
            </div>

            <p class="lost-page-intro mt-2 mb-2">
                @if ($handoverStatus === 'completed')
                    Serah terima barang telah dikonfirmasi selesai (Completed). Terima kasih telah menggunakan Balikin.ID.
                @else
                    Klaim telah disetujui oleh admin. Silakan hubungi pihak terkait di bawah ini untuk proses pengembalian barang, lalu konfirmasi setelah barang diterima.
                @endif
            </p>

            @if ($counterpart)
                <div class="lost-detail-notice mb-3">
                    <strong>Kontak {{ $isOwner ? 'Pengklaim' : 'Pembuat Laporan' }}:</strong><br>
                    Nama: {{ $counterpart->name }}<br>
                    Email: {{ $counterpart->email }}<br>
                    Telepon / WhatsApp: {{ $counterpart->phone ?: 'Tidak dicantumkan' }}
                </div>
            @endif

            @if ($handoverStatus === 'approved')
                <form method="POST" action="{{ route('claims.complete', $handoverClaim) }}" onsubmit="return confirm('Konfirmasi bahwa barang telah diterima dan serah terima selesai?');">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="lost-button lost-button--primary">
                        Konfirmasi Barang Sudah Diterima (Selesai)
                    </button>
                </form>
            @endif
        </div>
    @elseif ($isResolved)
        <div class="lost-alert lost-alert--success mb-0" role="status">
            <strong>Laporan Selesai:</strong> Barang pada laporan ini telah berhasil diklaim dan dinyatakan selesai melalui verifikasi admin.
        </div>
    @elseif (auth()->guest())
        <p class="lost-page-intro mb-3">{{ $panelIntro }}</p>
        <div class="lost-detail-notice">
            Anda harus masuk terlebih dahulu untuk dapat mengajukan klaim dan memantau status verifikasinya.
        </div>
        <div class="lost-form-actions mt-3">
            <a class="lost-button lost-button--primary" href="{{ route('login') }}">
                Masuk untuk {{ $buttonLabel }}
            </a>
        </div>
    @elseif ($isOwner)
        <div class="lost-detail-notice mb-0">
            <strong>Laporan Anda Sendiri:</strong> Anda adalah pembuat laporan ini. Pengajuan klaim hanya dapat dikirim oleh pengguna lain.
        </div>
    @elseif ($hasBlockingClaim)
        <div class="lost-claim-status-box">
            <div class="lost-claim-status-box__top">
                <strong>Status Pengajuan Klaim Anda</strong>
                <x-status-badge :status="$existingClaim->status" />
            </div>
            <p class="lost-page-intro mt-2 mb-0">
                Dikirim pada {{ $existingClaim->created_at->translatedFormat('d M Y, H:i') }} WIB.
                @if ($claimStatusValue === 'pending')
                    Pengajuan klaim Anda sedang menunggu verifikasi dari admin.
                @elseif ($claimStatusValue === 'approved' || $claimStatusValue === 'completed')
                    Selamat! Klaim Anda telah disetujui dan dinyatakan cocok oleh admin.
                @endif
            </p>
            @if ($existingClaim->review_notes)
                <p class="lost-page-intro mt-2 mb-0">
                    <strong>Catatan Admin:</strong> {{ $existingClaim->review_notes }}
                </p>
            @endif
        </div>
    @else
        @if ($existingClaim && $claimStatusValue === 'rejected')
            <div class="lost-alert lost-alert--error mb-3" role="status">
                <strong>Klaim Sebelumnya Ditolak:</strong>
                {{ $existingClaim->review_notes ?: 'Bukti yang dikirim belum mencukupi.' }}
                Anda dapat mengajukan klaim ulang dengan bukti yang lebih lengkap di bawah ini.
            </div>
        @endif

        <p class="lost-page-intro mb-3">{{ $panelIntro }}</p>

        <form
            id="form-pengajuan-klaim"
            class="lost-report-form"
            action="{{ route('claims.store', $report->id) }}"
            method="POST"
            enctype="multipart/form-data"
        >
            @csrf

            <div class="lost-field">
                <label for="ownership_proof">{{ $proofLabel }} <span>*</span></label>
                <textarea
                    class="lost-control lost-control--textarea"
                    id="ownership_proof"
                    name="ownership_proof"
                    rows="3"
                    required
                    placeholder="{{ $proofPlaceholder }}"
                >{{ old('ownership_proof') }}</textarea>
                <span class="lost-field__hint">Informasi ini bersifat rahasia dan hanya dapat dilihat oleh admin saat proses verifikasi.</span>
                @error('ownership_proof')
                    <span class="lost-field__error">{{ $message }}</span>
                @enderror
            </div>

            <div class="lost-field">
                <label for="claimant_message">Keterangan Tambahan</label>
                <textarea
                    class="lost-control lost-control--textarea"
                    id="claimant_message"
                    name="claimant_message"
                    rows="2"
                    placeholder="Tambahkan informasi pendukung seperti perkiraan waktu/lokasi kejadian atau kontak yang dapat dihubungi."
                >{{ old('claimant_message') }}</textarea>
                @error('claimant_message')
                    <span class="lost-field__error">{{ $message }}</span>
                @enderror
            </div>

            <div class="lost-field">
                <label for="evidence">Foto Bukti Pendukung (Opsional)</label>
                <input
                    class="lost-control"
                    id="evidence"
                    type="file"
                    name="evidence"
                    accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                >
                <span class="lost-field__hint">Unggah foto barang, nota pembelian, atau bukti lain (JPG, JPEG, PNG, atau WEBP, maks. 10 MB).</span>
                <span class="lost-field__error" id="evidence-error-client" role="alert" style="display: none;"></span>
                @error('evidence')
                    <span class="lost-field__error">{{ $message }}</span>
                @enderror
                <img
                    id="evidence-preview"
                    src="#"
                    alt="Pratinjau foto bukti klaim"
                    style="display: none; margin-top: 10px; max-height: 200px; border-radius: 10px; object-fit: cover; border: 1px solid #e5e7eb;"
                >
            </div>

            <div class="lost-form-actions">
                <button class="lost-button lost-button--primary" type="submit">
                    Kirim Pengajuan Klaim
                </button>
            </div>
        </form>
    @endif
</section>

@once
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const toggleButton = document.getElementById('btn-toggle-klaim');
            const claimForm = document.getElementById('form-pengajuan-klaim');
            const proofField = document.getElementById('ownership_proof');

            if (toggleButton && claimForm) {
                toggleButton.addEventListener('click', function () {
                    claimForm.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    if (proofField) {
                        proofField.focus();
                    }
                });
            }

            const evidenceInput = document.getElementById('evidence');
            const evidenceError = document.getElementById('evidence-error-client');
            const evidencePreview = document.getElementById('evidence-preview');

            if (evidenceInput && evidenceError && evidencePreview) {
                const maxSizeBytes = 10 * 1024 * 1024;
                const allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
                const allowedMimeTypes = ['image/jpeg', 'image/png', 'image/webp'];

                evidenceInput.addEventListener('change', function () {
                    const file = this.files[0];
                    evidenceError.style.display = 'none';
                    evidenceError.textContent = '';

                    if (!file) {
                        evidencePreview.style.display = 'none';
                        evidencePreview.src = '#';
                        return;
                    }

                    const fileExtension = file.name.split('.').pop().toLowerCase();
                    const hasAllowedExtension = allowedExtensions.includes(fileExtension);
                    const hasAllowedMimeType = !file.type || allowedMimeTypes.includes(file.type);

                    if (!hasAllowedExtension || !hasAllowedMimeType) {
                        evidenceError.textContent = 'Format foto bukti harus JPG, JPEG, PNG, atau WEBP.';
                        evidenceError.style.display = 'block';
                        evidencePreview.style.display = 'none';
                        evidencePreview.src = '#';
                        this.value = '';
                        return;
                    }

                    if (file.size > maxSizeBytes) {
                        evidenceError.textContent = 'Ukuran foto bukti maksimal 10 MB.';
                        evidenceError.style.display = 'block';
                        evidencePreview.style.display = 'none';
                        evidencePreview.src = '#';
                        this.value = '';
                        return;
                    }

                    const reader = new FileReader();
                    reader.onload = function (event) {
                        evidencePreview.src = event.target.result;
                        evidencePreview.style.display = 'block';
                    };
                    reader.readAsDataURL(file);
                });
            }
        });
    </script>
@endonce
