<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lapor Barang Temuan — balikin.id</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-[#FFFDF5] text-slate-900 min-h-screen">
    <header class="bg-white/90 backdrop-blur border-b border-amber-100 sticky top-0 z-10">
        <div class="max-w-4xl mx-auto px-4 py-4 flex items-center justify-between gap-4">
            <a href="{{ url('/found-items') }}" class="text-xl font-extrabold tracking-tight flex items-center gap-2">
                <span class="inline-block w-3 h-3 rounded-full bg-amber-400"></span>
                <span>balikin<span class="text-amber-500">.id</span></span>
            </a>
            <a href="{{ url('/found-items') }}" class="text-sm font-semibold text-slate-600 hover:text-slate-900">
                ← Kembali ke Daftar
            </a>
        </div>
    </header>

    <main class="max-w-4xl mx-auto px-4 py-8">
        <div class="bg-white border border-amber-200/80 rounded-3xl p-6 sm:p-8 shadow-sm">
            <span class="inline-block text-xs font-bold uppercase tracking-wider bg-amber-200/80 text-amber-900 px-3 py-1 rounded-full mb-2">
                Form Barang Temuan
            </span>
            <h1 class="text-2xl font-extrabold text-slate-900">Lapor Barang Temuan</h1>
            <p class="text-sm text-slate-600 mt-1">
                Isi informasi umum barang agar mudah dicocokkan. Detail rahasia hanya dipakai saat verifikasi klaim.
            </p>

            @if ($errors->any())
                <div class="mt-5 bg-red-50 border border-red-200 text-red-700 text-sm rounded-2xl p-4">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ url('/found-items') }}" method="POST" enctype="multipart/form-data" class="mt-6 space-y-5">
                @csrf

                <div>
                    <label class="block text-sm font-semibold text-slate-800 mb-1.5">Nama / Judul Barang *</label>
                    <input type="text" name="title" value="{{ old('title', request('title')) }}" required
                           placeholder="Contoh: Dompet kulit hitam, Tumbler stainless..."
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-amber-400">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-semibold text-slate-800 mb-1.5">Kategori *</label>
                        <select name="category_id" required
                                class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-amber-400">
                            <option value="">Pilih Kategori</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->id }}" {{ old('category_id') == $cat->id ? 'selected' : '' }}>
                                    {{ $cat->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-800 mb-1.5">Lokasi Area Ditemukan *</label>
                        <input type="text" name="location_area" value="{{ old('location_area') }}" required
                               placeholder="Contoh: Gedung Teknik Lt. 2, Kantin Pusat"
                               class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-amber-400">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-semibold text-slate-800 mb-1.5">Waktu Ditemukan</label>
                        <input type="datetime-local" name="event_at" value="{{ old('event_at') }}"
                               class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-amber-400">
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-800 mb-1.5">Foto Barang *</label>
                        <input type="file" name="photo" id="photoInput" accept="image/jpeg,image/png,image/webp" required
                               class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-amber-100 file:text-amber-900 hover:file:bg-amber-200 focus:outline-none focus:ring-2 focus:ring-amber-400">
                        <p class="text-xs text-slate-500 mt-1">Format JPG, PNG, atau WEBP — maksimal 10 MB.</p>
                    </div>
                </div>

                <div id="photoPreviewWrap" class="hidden">
                    <p class="text-xs font-semibold text-slate-700 mb-1.5">Pratinjau Foto:</p>
                    <img id="photoPreviewImg" src="" alt="Pratinjau foto barang"
                         class="h-44 w-auto rounded-2xl border border-amber-200 object-cover bg-amber-50/40">
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-800 mb-1.5">Deskripsi Umum Barang *</label>
                    <textarea name="description" rows="3" required
                              placeholder="Ciri fisik umum yang aman dilihat publik (warna, ukuran, merek)..."
                              class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-amber-400">{{ old('description') }}</textarea>
                </div>

                <div class="bg-amber-50/70 border border-amber-200/80 rounded-2xl p-4 space-y-4">
                    <div class="text-xs font-bold uppercase tracking-wider text-amber-900">
                        Detail Rahasia (Tidak Ditampilkan ke Publik)
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-800 mb-1">Detail Titik Lokasi Spesifik</label>
                        <input type="text" name="private_location_details" value="{{ old('private_location_details') }}"
                               placeholder="Contoh: Di bawah kursi baris ke-3 pojok kanan"
                               class="w-full rounded-xl border border-amber-200 bg-white px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-amber-400">
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-800 mb-1">Ciri Khusus / Bukti Identifikasi</label>
                        <input type="text" name="private_identification_details" value="{{ old('private_identification_details') }}"
                               placeholder="Contoh: Isi kartu di dalam slot, stiker atau goresan khusus"
                               class="w-full rounded-xl border border-amber-200 bg-white px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-amber-400">
                    </div>
                </div>

                <div class="pt-2 flex items-center justify-end gap-3">
                    <a href="{{ url('/found-items') }}"
                       class="px-4 py-2.5 rounded-xl border border-slate-200 text-sm font-medium text-slate-700 hover:bg-slate-50">
                        Batal
                    </a>
                    <button type="submit"
                            class="px-5 py-2.5 rounded-xl bg-amber-400 hover:bg-amber-500 text-slate-950 text-sm font-bold transition">
                        Simpan Laporan Temuan
                    </button>
                </div>
            </form>
        </div>
    </main>

    <script>
        const photoInput = document.getElementById('photoInput');
        const wrap = document.getElementById('photoPreviewWrap');
        const img = document.getElementById('photoPreviewImg');

        photoInput?.addEventListener('change', function () {
            const file = this.files && this.files[0];
            if (!file) {
                wrap.classList.add('hidden');
                img.src = '';
                return;
            }
            img.src = URL.createObjectURL(file);
            wrap.classList.remove('hidden');
        });
    </script>
</body>
</html>