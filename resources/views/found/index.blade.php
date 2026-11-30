<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Barang Temuan — balikin.id</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-[#FFFDF5] text-slate-900 min-h-screen">
    {{-- Navbar --}}
    <header class="bg-white/90 backdrop-blur border-b border-amber-100 sticky top-0 z-10">
        <div class="max-w-6xl mx-auto px-4 py-4 flex items-center justify-between gap-4">
            <a href="{{ url('/') }}" class="text-xl font-extrabold tracking-tight flex items-center gap-2">
                <span class="inline-block w-3 h-3 rounded-full bg-amber-400"></span>
                <span>balikin<span class="text-amber-500">.id</span></span>
            </a>

            <div class="flex items-center gap-3">
                <a href="{{ url('/') }}" class="text-sm font-medium text-slate-600 hover:text-slate-900 px-3 py-2">
                    Beranda
                </a>
                <a href="{{ url('/found-items/create') }}"
                   class="text-sm font-semibold bg-amber-400 hover:bg-amber-500 text-slate-950 px-4 py-2 rounded-full transition">
                    + Lapor Barang Temuan
                </a>
            </div>
        </div>
    </header>

    <main class="max-w-6xl mx-auto px-4 py-8">
        @if (session('success'))
            <div class="mb-6 bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-medium rounded-2xl px-4 py-3">
                {{ session('success') }}
            </div>
        @endif

        {{-- Header & Filter --}}
        <div class="bg-amber-50/80 border border-amber-200/70 rounded-3xl p-6 mb-8">
            <span class="inline-block text-xs font-bold uppercase tracking-wider bg-amber-200/80 text-amber-900 px-3 py-1 rounded-full mb-2">
                Modul Barang Temuan
            </span>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900">
                Daftar Barang Temuan
            </h1>
            <p class="text-sm text-slate-600 mt-1">
                Temukan barang yang berhasil diamankan dan cocokkan dengan laporan kehilangan.
            </p>

            <form action="{{ url('/found-items') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-3 gap-3 mt-5">
                <select name="category" class="w-full rounded-xl border border-amber-200 bg-white px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-amber-400">
                    <option value="">Semua Kategori</option>
                    @foreach ($categories ?? [] as $cat)
                        <option value="{{ $cat->id }}" {{ request('category') == $cat->id ? 'selected' : '' }}>
                            {{ $cat->name }}
                        </option>
                    @endforeach
                </select>

                <input type="text"
                       name="location"
                       value="{{ request('location') }}"
                       placeholder="Filter lokasi (misal: Gedung A, Kantin)..."
                       class="w-full rounded-xl border border-amber-200 bg-white px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-amber-400">

                <div class="flex gap-2">
                    <button type="submit"
                            class="flex-1 bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold rounded-xl px-4 py-2.5 transition">
                        Filter
                    </button>
                    <a href="{{ url('/found-items') }}"
                       class="bg-white hover:bg-slate-100 border border-slate-200 text-slate-700 text-sm font-medium rounded-xl px-4 py-2.5 transition flex items-center">
                        Reset
                    </a>
                </div>
            </form>
        </div>

        {{-- Daftar Item --}}
        @if ($items->isEmpty())
            <div class="bg-white border border-dashed border-amber-300 rounded-3xl p-10 text-center">
                <p class="font-semibold text-slate-800">Belum ada data barang temuan yang ditampilkan.</p>
                <p class="text-sm text-slate-500 mt-1">
                    Coba tambah data di tabel <code class="font-mono">reports</code> (dengan <code class="font-mono">type = 'found'</code>) atau buat form lapor barang temuan.
                </p>
            </div>
        @else
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                @foreach ($items as $item)
                    <div class="bg-white border border-slate-200/80 rounded-2xl overflow-hidden shadow-sm hover:shadow-md transition flex flex-col">
                        <div class="relative h-44 bg-amber-100/60 flex items-center justify-center overflow-hidden">
                            @if (!empty($item->photo_path))
                                <img src="{{ asset('storage/' . $item->photo_path) }}"
                                     alt="{{ $item->title ?? 'Foto barang temuan' }}"
                                     class="w-full h-full object-cover">
                            @else
                                <span class="text-xs font-semibold text-amber-900 bg-amber-200/80 px-3 py-1 rounded-full">
                                    {{ $item->category_name ?? 'Barang Temuan' }}
                                </span>
                            @endif

                            @if (!empty($item->photo_path))
                                <span class="absolute top-2.5 left-2.5 text-[11px] font-semibold text-amber-950 bg-white/90 backdrop-blur px-2.5 py-0.5 rounded-full shadow-sm">
                                    {{ $item->category_name ?? 'Barang Temuan' }}
                                </span>
                            @endif
                        </div>

                        <div class="p-4 flex-1 flex flex-col justify-between">
                            <div>
                                <div class="text-xs font-semibold text-amber-600 mb-1">
                                    {{ $item->location_area ?? 'Lokasi belum diisi' }}
                                </div>
                                <h2 class="font-bold text-lg text-slate-900 line-clamp-1">
                                    {{ $item->title ?? 'Nama Barang' }}
                                </h2>
                                <p class="text-sm text-slate-600 mt-1 line-clamp-2">
                                    {{ $item->description ?? 'Deskripsi umum barang temuan.' }}
                                </p>
                            </div>

                            <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                                <span>{{ $item->event_at ?? '' }}</span>
                                <a href="{{ url('/found-items/' . $item->id) }}"
                                   class="font-semibold text-slate-900 hover:text-amber-600">
                                    Lihat Detail →
                                </a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </main>
</body>
</html>