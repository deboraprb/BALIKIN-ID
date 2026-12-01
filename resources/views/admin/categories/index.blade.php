@extends('layouts.admin')

@section('title', 'Manajemen Kategori — Admin Balikin.ID')

@section('content')
    <div class="mb-4">
        <h1 class="h3 fw-bold mb-1">Manajemen Kategori</h1>
        <p class="text-muted mb-0">Tambah, ubah, dan atur keaktifan kategori barang hilang dan temuan.</p>
    </div>

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="admin-card p-4">
                <h2 class="h5 fw-bold mb-3">Tambah Kategori Baru</h2>
                <form method="POST" action="{{ route('admin.categories.store') }}" class="d-grid gap-3">
                    @csrf
                    <div>
                        <label for="cat-name" class="form-label">Nama Kategori <span class="form-required">*</span></label>
                        <input id="cat-name" type="text" name="name" value="{{ old('name') }}" class="form-control" placeholder="Contoh: Elektronik" required>
                    </div>
                    <div>
                        <label for="cat-desc" class="form-label">Deskripsi Singkat</label>
                        <textarea id="cat-desc" name="description" rows="2" class="form-control" placeholder="Keterangan kategori (opsional)">{{ old('description') }}</textarea>
                    </div>
                    <div>
                        <label for="cat-order" class="form-label">Urutan Tampilan</label>
                        <input id="cat-order" type="number" name="sort_order" value="{{ old('sort_order', 0) }}" min="0" class="form-control">
                    </div>
                    <button type="submit" class="btn balikin-btn balikin-btn--primary w-100">Tambah Kategori</button>
                </form>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="admin-card p-3 p-md-4">
                <div class="table-responsive">
                    <table class="table admin-table mb-0">
                        <thead>
                            <tr>
                                <th>Kategori</th>
                                <th>Urutan</th>
                                <th>Laporan</th>
                                <th>Status</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($categories as $category)
                                <tr>
                                    <td>
                                        <div class="fw-semibold">{{ $category->name }}</div>
                                        @if ($category->description)
                                            <div class="text-muted small">{{ $category->description }}</div>
                                        @endif
                                    </td>
                                    <td>{{ $category->sort_order }}</td>
                                    <td>{{ $category->reports_count }}</td>
                                    <td>
                                        <x-status-badge :status="$category->is_active ? 'active' : 'suspended'" :label="$category->is_active ? 'Aktif' : 'Nonaktif'" />
                                    </td>
                                    <td class="text-end">
                                        <div class="d-inline-flex gap-2">
                                            <button type="button" class="btn btn-sm btn-outline-dark rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#editCategoryModal-{{ $category->id }}">
                                                Ubah
                                            </button>
                                            <form method="POST" action="{{ route('admin.categories.toggle', $category) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn btn-sm {{ $category->is_active ? 'btn-outline-secondary' : 'btn-warning' }} rounded-pill px-3">
                                                    {{ $category->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">Belum ada kategori terdaftar.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    @foreach ($categories as $category)
        <x-modal id="editCategoryModal-{{ $category->id }}" title="Ubah Kategori" description="Perbarui informasi kategori barang.">
            <form method="POST" action="{{ route('admin.categories.update', $category) }}" class="d-grid gap-3">
                @csrf
                @method('PUT')
                <div>
                    <label for="edit-name-{{ $category->id }}" class="form-label">Nama Kategori <span class="form-required">*</span></label>
                    <input id="edit-name-{{ $category->id }}" type="text" name="name" value="{{ $category->name }}" class="form-control" required>
                </div>
                <div>
                    <label for="edit-desc-{{ $category->id }}" class="form-label">Deskripsi Singkat</label>
                    <textarea id="edit-desc-{{ $category->id }}" name="description" rows="2" class="form-control">{{ $category->description }}</textarea>
                </div>
                <div>
                    <label for="edit-order-{{ $category->id }}" class="form-label">Urutan Tampilan</label>
                    <input id="edit-order-{{ $category->id }}" type="number" name="sort_order" value="{{ $category->sort_order }}" min="0" class="form-control">
                </div>
                <button type="submit" class="btn balikin-btn balikin-btn--primary w-100">Simpan Perubahan</button>
            </form>
        </x-modal>
    @endforeach
@endsection
