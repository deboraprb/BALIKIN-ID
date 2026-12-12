@extends('layouts.app')

@section('title', 'Daftar Akun – Balikin.ID')

@section('content')
<section class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-7 col-lg-5">
                <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 bg-white">
                    <div class="mb-4 text-center">
                        <h1 class="h3 fw-bold mb-1">Buat Akun Baru</h1>
                        <p class="text-muted small mb-0">Bergabung dengan komunitas Balikin.id untuk membantu sesama.</p>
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

                    <p class="text-center small text-muted mt-4 mb-0">
                        Sudah punya akun?
                        <a href="{{ route('login') }}" class="fw-semibold text-dark">Masuk di sini</a>
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection