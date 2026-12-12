@extends('layouts.app')

@section('title', 'Hasil SmartMatch – Balikin.ID')

@section('content')
<section class="py-5">
    <div class="container">
        @if (session('success'))
            <div class="alert alert-success rounded-3 mb-4" role="status">{{ session('success') }}</div>
        @endif

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <a href="{{ route('user.dashboard') }}" class="small text-decoration-underline">← Kembali ke Dasbor</a>
                <h1 class="h3 fw-bold mt-2 mb-1">Rekomendasi SmartMatch</h1>
                <p class="text-muted mb-0">
                    Hasil pencocokan otomatis antara laporan barang hilang dan barang temuan berdasarkan kategori, nama, warna, lokasi, dan waktu kejadian.
                </p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('user.matches.index') }}" class="btn btn-sm {{ $statusFilter === '' ? 'btn-dark' : 'btn-outline-dark' }} rounded-pill px-3">Aktif</a>
                <a href="{{ route('user.matches.index', ['status' => 'proposed']) }}" class="btn btn-sm {{ $statusFilter === 'proposed' ? 'btn-dark' : 'btn-outline-dark' }} rounded-pill px-3">Kemungkinan Cocok</a>
                <a href="{{ route('user.matches.index', ['status' => 'accepted']) }}" class="btn btn-sm {{ $statusFilter === 'accepted' ? 'btn-dark' : 'btn-outline-dark' }} rounded-pill px-3">Diterima</a>
                <a href="{{ route('user.matches.index', ['status' => 'rejected']) }}" class="btn btn-sm {{ $statusFilter === 'rejected' ? 'btn-dark' : 'btn-outline-dark' }} rounded-pill px-3">Diabaikan</a>
            </div>
        </div>

        @if ($matches->isEmpty())
            <div class="card border-0 shadow-sm rounded-4 p-5 bg-white text-center">
                <p class="fw-semibold mb-1">Belum ada rekomendasi SmartMatch yang sesuai.</p>
                <p class="text-muted small mb-3">
                    Sistem akan secara otomatis membandingkan laporan Anda saat laporan baru dipublikasikan dan mengirimkan notifikasi bila ditemukan kecocokan.
                </p>
                <div>
                    <a href="{{ route('search.index') }}" class="btn btn-warning fw-semibold rounded-pill px-4">Cari Barang Secara Manual</a>
                </div>
            </div>
        @else
            <div class="d-grid gap-4">
                @foreach ($matches as $match)
                    @php
                        $isLostOwner = (int) $match->lostReport?->user_id === (int) auth()->id();
                        $ownReport = $isLostOwner ? $match->lostReport : $match->foundReport;
                        $suggestedReport = $isLostOwner ? $match->foundReport : $match->lostReport;
                        $suggestedIsFound = $suggestedReport?->type === \App\Enums\ReportType::FOUND;
                        $suggestedUrl = $suggestedReport
                            ? ($suggestedIsFound ? route('found.show', $suggestedReport->id) : route('lost.show', $suggestedReport->id))
                            : null;
                        $percent = $match->scorePercentage();
                        $reasons = $reasonsMap[$match->id] ?? [];
                    @endphp
                    <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-3 mb-3 border-bottom">
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <span class="badge rounded-pill px-3 py-2" style="background: {{ $percent >= 70 ? '#eaf5ee' : '#fff6d8' }}; color: {{ $percent >= 70 ? '#2f765c' : '#7b6119' }}; font-size: 0.85rem;">
                                    ✦ {{ $percent }}% Cocok
                                </span>
                                <x-status-badge :status="$match->status" />
                            </div>
                            <span class="small text-muted">Dideteksi {{ $match->created_at->translatedFormat('d M Y, H:i') }} WIB</span>
                        </div>

                        @if ($reasons !== [])
                            <div class="d-flex flex-wrap gap-2 mb-3">
                                @foreach ($reasons as $reason)
                                    <span class="badge rounded-pill text-bg-light border fw-normal px-3 py-2">{{ $reason }}</span>
                                @endforeach
                            </div>
                        @endif

                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="border rounded-4 p-3 h-100" style="background: #fffdf6;">
                                    <div class="small text-muted fw-semibold text-uppercase mb-1">
                                        Laporan Anda ({{ $isLostOwner ? 'Barang Hilang' : 'Barang Temuan' }})
                                    </div>
                                    <div class="fw-bold">{{ $ownReport?->title ?? '-' }}</div>
                                    <div class="small text-muted mt-1">
                                        {{ $ownReport?->category?->name ?? 'Lainnya' }}
                                        @if ($ownReport?->color) • {{ $ownReport->color }} @endif
                                        • {{ $ownReport?->location_area ?? '-' }}
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="border rounded-4 p-3 h-100" style="border-color: #ffdf80 !important; background: #fffbed;">
                                    <div class="small fw-semibold text-uppercase mb-1" style="color: #87421b;">
                                        Rekomendasi ({{ $suggestedIsFound ? 'Barang Temuan' : 'Barang Hilang' }})
                                    </div>
                                    <div class="d-flex gap-3 align-items-start">
                                        @if ($suggestedReport?->photo)
                                            <img
                                                src="{{ asset('storage/' . $suggestedReport->photo) }}"
                                                alt="{{ $suggestedReport->title }}"
                                                style="width: 68px; height: 68px; object-fit: cover; border-radius: 10px; flex-shrink: 0;"
                                            >
                                        @endif
                                        <div>
                                            <div class="fw-bold">{{ $suggestedReport?->title ?? '-' }}</div>
                                            <div class="small text-muted mt-1">
                                                {{ $suggestedReport?->category?->name ?? 'Lainnya' }}
                                                @if ($suggestedReport?->color) • {{ $suggestedReport->color }} @endif
                                                • {{ $suggestedReport?->location_area ?? '-' }}
                                            </div>
                                            @if ($suggestedReport?->event_at)
                                                <div class="small text-muted">{{ $suggestedReport->event_at->translatedFormat('d M Y') }}</div>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex flex-wrap justify-content-end gap-2 mt-3">
                            @if ($match->status === \App\Enums\MatchStatus::PROPOSED)
                                <form method="POST" action="{{ route('user.matches.dismiss', $match) }}" onsubmit="return confirm('Abaikan rekomendasi ini karena bukan barang yang dimaksud?');">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-sm btn-outline-secondary rounded-pill px-3">Bukan Barang Ini</button>
                                </form>
                            @endif
                            @if ($suggestedUrl)
                                <a href="{{ $suggestedUrl }}#form-klaim" class="btn btn-sm btn-warning fw-semibold rounded-pill px-4">
                                    Lihat Detail &amp; Ajukan Klaim →
                                </a>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="mt-4">
                {{ $matches->links() }}
            </div>
        @endif
    </div>
</section>
@endsection
