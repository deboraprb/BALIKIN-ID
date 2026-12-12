@extends('layouts.app')

@section('title', 'Masuk – Balikin.ID')

@section('content')
<section class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5">
                <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 bg-white">
                    <div class="mb-4 text-center">
                        <h1 class="h3 fw-bold mb-1">Selamat Datang Kembali</h1>
                        <p class="text-muted small mb-0">Masuk untuk mengelola laporan dan klaim barang Anda.</p>
                    </div>

                    @if (session('success'))
                        <div class="alert alert-success small">{{ session('success') }}</div>
                    @endif

                    <form method="POST" action="{{ route('login') }}" class="d-grid gap-3">
                        @csrf

                        <x-form-input
                            name="login"
                            label="Email atau Username"
                            type="text"
                            placeholder="nama@email.com atau username"
                            autocomplete="username"
                            required
                        />

                        <x-form-input
                            name="password"
                            label="Kata Sandi"
                            type="password"
                            placeholder="Masukkan kata sandi"
                            autocomplete="current-password"
                            required
                        />

                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="remember" id="remember">
                            <label class="form-check-label small" for="remember">Ingat saya</label>
                        </div>

                        <button type="submit" class="btn btn-warning fw-semibold rounded-pill py-2 mt-1">
                            Masuk ke Akun
                        </button>
                    </form>

                    <p class="text-center small text-muted mt-4 mb-0">
                        Belum punya akun?
                        <a href="{{ route('register') }}" class="fw-semibold text-dark">Daftar sekarang</a>
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection