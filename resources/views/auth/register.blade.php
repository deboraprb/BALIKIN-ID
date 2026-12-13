@extends('layouts.app')

@section('title', 'Daftar Akun – Balikin.ID')

@push('styles')
    @vite('resources/css/pages/auth.css')
@endpush

@section('content')
<section class="auth-section">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-7 col-lg-5">
                <div class="card auth-card">
                    <div class="auth-card__header">
                        <span class="auth-card__eyebrow">REGISTRASI KOMUNITAS</span>
                        <h1>Buat Akun Baru</h1>
                        <p>Bergabung dengan komunitas Balikin.id untuk membantu sesama.</p>
                    </div>

                    @error('google')
                        <div class="alert alert-danger small" role="alert">{{ $message }}</div>
                    @enderror

                    <a href="{{ route('auth.google.redirect') }}" class="btn auth-google-btn w-100">
                        <svg class="auth-google-btn__icon" viewBox="0 0 24 24" aria-hidden="true">
                            <path fill="#4285F4" d="M23.49 12.27c0-.79-.07-1.54-.2-2.27H12v4.3h6.44a5.51 5.51 0 0 1-2.39 3.62v3h3.87c2.26-2.08 3.57-5.15 3.57-8.65Z"/>
                            <path fill="#34A853" d="M12 24c3.24 0 5.95-1.07 7.93-2.91l-3.87-3a7.17 7.17 0 0 1-10.67-3.77H1.39v3.1A12 12 0 0 0 12 24Z"/>
                            <path fill="#FBBC05" d="M5.39 14.32a7.2 7.2 0 0 1 0-4.64v-3.1H1.39a12 12 0 0 0 0 10.84l4-3.1Z"/>
                            <path fill="#EA4335" d="M12 4.75c1.76 0 3.34.61 4.59 1.8l3.44-3.44C17.95 1.19 15.24 0 12 0A12 12 0 0 0 1.39 6.58l4 3.1A7.15 7.15 0 0 1 12 4.75Z"/>
                        </svg>
                        <span>Daftar dengan Google</span>
                    </a>

                    <div class="auth-divider" aria-hidden="true">
                        <span>atau daftar dengan email</span>
                    </div>

                    <form method="POST" action="{{ route('register') }}" class="d-grid gap-3">
                        @csrf

                        <x-form-input
                            name="name"
                            label="Nama Lengkap"
                            type="text"
                            placeholder="Contoh: Zakariyah"
                            autocomplete="name"
                            required
                        />

                        <x-form-input
                            name="username"
                            label="Username"
                            type="text"
                            placeholder="Contoh: zakariyah_id"
                            help="Opsional. Huruf, angka, tanda hubung (-), atau garis bawah (_). Dapat digunakan untuk masuk."
                            autocomplete="username"
                        />

                        <x-form-input
                            name="email"
                            label="Alamat Email"
                            type="email"
                            placeholder="nama@email.com"
                            autocomplete="email"
                            required
                        />

                        <x-form-input
                            name="phone"
                            label="Nomor WhatsApp / Telepon"
                            type="text"
                            placeholder="081234567890"
                            help="Opsional, memudahkan koordinasi pengembalian barang."
                            autocomplete="tel"
                        />

                        <x-form-input
                            name="password"
                            label="Kata Sandi"
                            type="password"
                            placeholder="Minimal 8 karakter"
                            autocomplete="new-password"
                            required
                        />

                        <x-form-input
                            name="password_confirmation"
                            label="Konfirmasi Kata Sandi"
                            type="password"
                            placeholder="Ulangi kata sandi"
                            autocomplete="new-password"
                            required
                        />

                        <button type="submit" class="btn btn-warning fw-semibold rounded-pill py-2 mt-1">
                            Daftar Sekarang
                        </button>
                    </form>

                    <p class="auth-card__footer mb-0">
                        Sudah punya akun?
                        <a href="{{ route('login') }}">Masuk di sini</a>
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection