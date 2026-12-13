@extends('layouts.app')

@section('title', 'Pengaturan Profil – Balikin.ID')

@push('styles')
    @vite('resources/css/pages/user-profile.css')
@endpush

@section('content')
<section class="user-profile-section">
    <div class="container">
        <div class="row justify-content-center g-4">
            <div class="col-lg-6">
                <div class="card user-profile-card">
                    <div class="user-profile-card__header d-flex justify-content-between align-items-center gap-2">
                        <h1 class="mb-0">Informasi Profil</h1>
                        <a href="{{ route('user.dashboard') }}" class="text-link">← Kembali ke Dasbor</a>
                    </div>

                    @if (session('success'))
                        <div class="alert alert-success small">{{ session('success') }}</div>
                    @endif

                    <form method="POST" action="{{ route('user.profile.update') }}" class="d-grid gap-3">
                        @csrf
                        @method('PUT')

                        <x-form-input name="name" label="Nama Lengkap" :value="$user->name" required />
                        <x-form-input
                            name="username"
                            label="Username"
                            :value="$user->username"
                            placeholder="Contoh: nama_pengguna"
                            help="Opsional. Dapat digunakan sebagai pengganti email saat masuk."
                        />
                        <x-form-input name="email" label="Alamat Email" type="email" :value="$user->email" required />
                        <x-form-input name="phone" label="Nomor Telepon / WhatsApp" :value="$user->phone" />

                        <button type="submit" class="btn btn-warning fw-semibold rounded-pill py-2">
                            Simpan Perubahan Profil
                        </button>
                    </form>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="card user-profile-card">
                    <div class="user-profile-card__header">
                        <h2 class="mb-0">Ubah Kata Sandi</h2>
                    </div>

                    @if (session('password_success'))
                        <div class="alert alert-success small">{{ session('password_success') }}</div>
                    @endif

                    <form method="POST" action="{{ route('user.password.update') }}" class="d-grid gap-3">
                        @csrf
                        @method('PUT')

                        <x-form-input name="current_password" label="Kata Sandi Saat Ini" type="password" required />
                        <x-form-input name="password" label="Kata Sandi Baru" type="password" placeholder="Minimal 8 karakter" required />
                        <x-form-input name="password_confirmation" label="Konfirmasi Kata Sandi Baru" type="password" required />

                        <button type="submit" class="btn btn-dark fw-semibold rounded-pill py-2">
                            Perbarui Kata Sandi
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection