<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Peralatan - Admin SBUM</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
        }
    </style>
</head>

<body class="bg-[#F8F9FC] text-[#1E293B] h-screen flex overflow-hidden">

    <!-- SIDEBAR FIXED -->
    @include('layouts.sidebar')

    <!-- MAIN WRAPPER AREA -->
    <div class="flex-grow flex flex-col min-w-0 h-full overflow-hidden">

        <!-- TOP NAVBAR -->
        <header class="h-20 bg-white border-b border-gray-100 flex items-center justify-between px-6 md:px-10 shrink-0">
            <div class="flex items-center gap-4">
                <button class="md:hidden text-gray-500 hover:text-gray-700">
                    <i class="fa-solid fa-bars text-xl"></i>
                </button>
            </div>
            @include('components.profile-dropdown')
        </header>

        <!-- MAIN CONTENT AREA -->
        <main class="p-6 md:p-10 space-y-6 flex-grow overflow-y-auto">

            <!-- Alert Sukses / Error -->
            @if (session('success'))
                <div
                    class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl text-xs font-medium flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <i class="fa-solid fa-circle-check text-emerald-600 text-sm"></i>
                        <span>{{ session('success') }}</span>
                    </div>
                    <button type="button" onclick="this.parentElement.remove()"
                        class="text-emerald-600 hover:text-emerald-800 cursor-pointer">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>
            @endif

            @if ($errors->any())
                <div class="bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 rounded-xl text-xs">
                    <div class="font-bold mb-1 flex items-center gap-1.5">
                        <i class="fa-solid fa-circle-exclamation text-rose-600"></i>
                        <span>Gagal menyimpan data peralatan:</span>
                    </div>
                    <ul class="list-disc list-inside space-y-0.5 text-[11px]">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- Breadcrumb & Header Title + Tombol Tambah -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <nav class="flex text-xs text-gray-400 gap-1.5 mb-2">
                        <a href="{{ route('admin.dashboard') }}" class="hover:text-gray-600">Dashboard</a>
                        <span>&gt;</span>
                        <span class="text-[#006A4E] font-semibold">Kelola Peralatan</span>
                    </nav>
                    <h1 class="text-2xl md:text-3xl font-bold text-gray-800">Kelola Peralatan</h1>
                    <p class="text-xs text-gray-500 mt-1">
                        Manajemen ketersediaan unit, kode aset, kondisi fisik, dan penanggung jawab peralatan.
                    </p>
                </div>

                <button type="button" onclick="openTambahModal()"
                    class="bg-[#006A4E] hover:bg-[#004D39] text-white text-xs font-bold px-5 py-3 rounded-xl transition-all shadow-sm flex items-center justify-center gap-2 shrink-0 cursor-pointer">
                    <i class="fa-solid fa-plus"></i>
                    <span>Tambah Peralatan</span>
                </button>
            </div>

            <!-- Overview Status Cards (3 Columns) -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <!-- Card 1: Siap Digunakan -->
                <div
                    class="bg-white p-5 rounded-2xl border border-gray-100 shadow-[0_2px_10px_rgba(0,0,0,0.02)] flex items-center justify-between">
                    <div>
                        <span class="text-[10px] font-bold text-gray-400 tracking-wider uppercase">SIAP DIGUNAKAN</span>
                        <div class="flex items-baseline gap-2 mt-2">
                            <span class="text-3xl font-bold text-gray-800">{{ $totalTersedia }}</span>
                            <span class="text-xs text-gray-400 font-medium">Stok</span>
                            <span
                                class="px-2.5 py-0.5 bg-emerald-100 text-emerald-700 text-[10px] font-bold rounded-full">
                                Tersedia
                            </span>
                        </div>
                    </div>
                    <div
                        class="w-10 h-10 rounded-xl bg-emerald-100 text-emerald-600 flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-check text-sm"></i>
                    </div>
                </div>

                <!-- Card 2: Total Peralatan -->
                <div
                    class="bg-white p-5 rounded-2xl border border-gray-100 shadow-[0_2px_10px_rgba(0,0,0,0.02)] flex items-center justify-between">
                    <div>
                        <span class="text-[10px] font-bold text-gray-400 tracking-wider uppercase">TOTAL
                            PERALATAN</span>
                        <div class="flex items-baseline gap-2 mt-2">
                            <span class="text-3xl font-bold text-gray-800">{{ $totalAlat }}</span>
                            <span class="text-xs text-gray-400 font-medium">Unit</span>
                            <span
                                class="px-2.5 py-0.5 bg-indigo-100 text-indigo-700 text-[10px] font-bold rounded-full">
                                Terdaftar
                            </span>
                        </div>
                    </div>
                    <div
                        class="w-10 h-10 rounded-xl bg-indigo-100 text-indigo-600 flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-box-archive text-sm"></i>
                    </div>
                </div>

                <!-- Card 3: Tidak Tersedia / Servis -->
                <div
                    class="bg-white p-5 rounded-2xl border border-gray-100 shadow-[0_2px_10px_rgba(0,0,0,0.02)] flex items-center justify-between">
                    <div>
                        <span class="text-[10px] font-bold text-gray-400 tracking-wider uppercase">TIDAK TERSEDIA</span>
                        <div class="flex items-baseline gap-2 mt-2">
                            <span class="text-3xl font-bold text-gray-800">{{ $totalMaintenance }}</span>
                            <span class="text-xs text-gray-400 font-medium">Unit</span>
                            <span class="px-2.5 py-0.5 bg-rose-100 text-rose-700 text-[10px] font-bold rounded-full">
                                Nonaktif
                            </span>
                        </div>
                    </div>
                    <div
                        class="w-10 h-10 rounded-xl bg-rose-100 text-rose-600 flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-wrench text-sm"></i>
                    </div>
                </div>
            </div>

            <!-- Search Bar & Dropdown Filter -->
            <form method="GET" action="{{ route('kelola.peralatan.admin') }}"
                class="flex flex-col md:flex-row items-center justify-between gap-3 bg-white p-2 rounded-2xl border border-gray-100 shadow-[0_2px_10px_rgba(0,0,0,0.02)]">
                <div class="relative w-full md:flex-grow">
                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-gray-400">
                        <i class="fa-solid fa-magnifying-glass text-xs"></i>
                    </span>
                    <input type="text" name="search" value="{{ request('search') }}"
                        placeholder="Cari nama alat, lokasi, atau kode aset (misal: ALT-104)..."
                        class="w-full pl-9 pr-4 py-2 bg-transparent text-xs text-gray-700 placeholder-gray-400 focus:outline-none">
                </div>

                <div class="flex flex-wrap sm:flex-nowrap items-center gap-2 w-full md:w-auto shrink-0">
                    <div class="relative w-full sm:w-44">
                        <select name="status" onchange="this.form.submit()"
                            class="w-full appearance-none bg-[#F8FAFC] border border-gray-100 text-gray-600 text-xs font-semibold py-2 pl-3 pr-8 rounded-xl focus:outline-none cursor-pointer">
                            <option value="">Semua Status</option>
                            <option value="tersedia" {{ request('status') == 'tersedia' ? 'selected' : '' }}>Tersedia
                            </option>
                            <option value="tidak_tersedia" {{ request('status') == 'tidak_tersedia' ? 'selected' : '' }}>
                                Tidak Tersedia</option>
                        </select>
                        <i class="fa-solid fa-chevron-down absolute right-3 top-2.5 text-gray-400 text-[10px]"></i>
                    </div>

                    <a href="{{ route('kelola.peralatan.admin') }}"
                        class="bg-[#F8FAFC] hover:bg-gray-100 text-gray-600 text-xs font-semibold px-4 py-2 rounded-xl transition-all flex items-center gap-1.5 shrink-0 border border-gray-100">
                        <i class="fa-solid fa-rotate text-[10px]"></i> Reset
                    </a>
                </div>
            </form>

            <!-- Cards Grid (3 Columns) -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @forelse ($peralatans as $alat)
                    @php
                        // Ubah isi kolom path_foto (BLOB / Base64 / URL / path lama) menjadi Data URI agar langsung tampil
                        $fotoDataUri = '';
                        if (!empty($alat->path_foto)) {
                            $rawFoto = $alat->path_foto;

                            if (is_string($rawFoto) && str_starts_with($rawFoto, 'data:image')) {
                                $fotoDataUri = $rawFoto;
                            } elseif (is_string($rawFoto) && (str_starts_with($rawFoto, 'http://') || str_starts_with($rawFoto, 'https://'))) {
                                $fotoDataUri = $rawFoto;
                            } elseif (is_string($rawFoto) && strlen($rawFoto) < 500 && preg_match('/\.(jpg|jpeg|png|gif|webp)$/i', trim($rawFoto))) {
                                $cleanPath = ltrim(trim($rawFoto), '/');
                                $fotoDataUri = (str_starts_with($cleanPath, 'storage/') || str_starts_with($cleanPath, 'uploads/') || str_starts_with($cleanPath, 'images/'))
                                    ? asset($cleanPath)
                                    : asset('storage/' . $cleanPath);
                            } elseif (is_string($rawFoto) && base64_decode($rawFoto, true) !== false && preg_match('/^[A-Za-z0-9+\/=\r\n]+$/', $rawFoto)) {
                                $decoded = base64_decode($rawFoto, true);
                                $finfo = new \finfo(FILEINFO_MIME_TYPE);
                                $detectedMime = $finfo->buffer($decoded);
                                $mime = (is_string($detectedMime) && str_starts_with($detectedMime, 'image/'))
                                    ? $detectedMime
                                    : 'image/jpeg';
                                $fotoDataUri = 'data:' . $mime . ';base64,' . preg_replace('/\s+/', '', $rawFoto);
                            } else {
                                $finfo = new \finfo(FILEINFO_MIME_TYPE);
                                $detectedMime = $finfo->buffer($rawFoto);
                                $mime = (is_string($detectedMime) && str_starts_with($detectedMime, 'image/'))
                                    ? $detectedMime
                                    : 'image/jpeg';
                                $fotoDataUri = 'data:' . $mime . ';base64,' . base64_encode($rawFoto);
                            }
                        }

                        $editPayload = [
                            'action' => route('kelola.peralatan.update', $alat->id_alat),
                            'name_alat' => $alat->name_alat,
                            'kode_alat' => $alat->kode_alat,
                            'deskripsi_alat' => $alat->deskripsi_alat ?? '',
                            'stok' => $alat->stok,
                            'jumlah_unit' => $alat->jumlah_unit,
                            'status_alat' => $alat->status_alat,
                            'lokasi_penyimpanan' => $alat->lokasi_penyimpanan ?? '',
                            'id_number_pic' => (string) ($alat->id_number_pic ?? ''),
                            'foto_url' => $fotoDataUri,
                        ];
                    @endphp

                    <div onclick="openEditModal(@js($editPayload))"
                        class="bg-white rounded-2xl border border-gray-100 hover:border-[#006A4E]/40 overflow-hidden shadow-[0_2px_12px_rgba(0,0,0,0.02)] hover:shadow-md transition-all flex flex-col justify-between cursor-pointer group">
                        <div>
                            <!-- Image Container -->
                            <div class="relative h-44 w-full bg-gray-100">
                                @if (!empty($fotoDataUri))
                                    <img src="{{ $fotoDataUri }}" alt="{{ $alat->name_alat }}"
                                        class="w-full h-full object-cover group-hover:scale-[1.02] transition-transform duration-300">
                                @else
                                    <div class="w-full h-full flex flex-col items-center justify-center text-gray-400">
                                        <i class="fa-solid fa-toolbox text-3xl mb-1"></i>
                                        <span class="text-[10px]">Tidak ada foto</span>
                                    </div>
                                @endif

                                <!-- Badge Status -->
                                @if ($alat->status_alat === 'tersedia')
                                    <span
                                        class="absolute top-3 right-3 px-2.5 py-1 bg-emerald-500 text-white text-[10px] font-bold rounded-full shadow-sm flex items-center gap-1">
                                        <span class="w-1.5 h-1.5 rounded-full bg-white"></span> Tersedia
                                    </span>
                                @else
                                    <span
                                        class="absolute top-3 right-3 px-2.5 py-1 bg-rose-500 text-white text-[10px] font-bold rounded-full shadow-sm flex items-center gap-1">
                                        <span class="w-1.5 h-1.5 rounded-full bg-white"></span> Tidak Tersedia
                                    </span>
                                @endif

                                <!-- Lokasi Overlay -->
                                <span
                                    class="absolute bottom-3 left-3 bg-black/60 backdrop-blur-sm text-white text-[10px] font-medium px-2.5 py-1 rounded-lg flex items-center gap-1">
                                    <i class="fa-solid fa-location-dot text-[9px]"></i>
                                    {{ $alat->lokasi_penyimpanan ?? 'Belum ditentukan' }}
                                </span>

                                <!-- Kode Alat -->
                                <span
                                    class="absolute bottom-3 right-3 bg-white/90 text-gray-800 text-[10px] font-bold px-2 py-0.5 rounded shadow-sm">
                                    {{ $alat->kode_alat }}
                                </span>
                            </div>

                            <!-- Card Content -->
                            <div class="p-5 space-y-2.5">
                                <h3 class="font-bold text-gray-800 text-sm group-hover:text-[#006A4E] transition-colors">
                                    {{ $alat->name_alat }}
                                </h3>
                                <p class="text-[11px] text-gray-400 leading-relaxed line-clamp-2">
                                    {{ $alat->deskripsi_alat ?: 'Tidak ada deskripsi peralatan.' }}
                                </p>

                                <div
                                    class="pt-1 flex flex-wrap items-center justify-between gap-2 text-[11px] text-gray-500 border-t border-gray-50">
                                    <span>
                                        <i class="fa-solid fa-boxes-stacked text-gray-400 mr-1"></i>
                                        Stok: <strong class="text-gray-700">{{ $alat->stok }}</strong> /
                                        {{ $alat->jumlah_unit }} Unit
                                    </span>
                                    <span>
                                        <i class="fa-solid fa-user-shield text-gray-400 mr-1"></i>
                                        {{ $alat->pic->name ?? $alat->pic->nama_pic ?? 'Tanpa PIC' }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="p-5 pt-0 flex items-center gap-2">
                            <button type="button" onclick="event.stopPropagation(); openEditModal(@js($editPayload))"
                                class="flex-grow bg-[#006A4E] hover:bg-[#004D39] text-white text-xs font-bold py-2.5 rounded-xl transition-all shadow-sm cursor-pointer flex items-center justify-center gap-1.5">
                                <i class="fa-regular fa-pen-to-square"></i>
                                <span>Edit Peralatan</span>
                            </button>

                            <button type="button" title="Hapus Peralatan"
                                onclick="event.stopPropagation(); openHapusModal(@js(route('kelola.peralatan.destroy', $alat->id_alat)), @js($alat->name_alat), @js($alat->kode_alat))"
                                class="px-3.5 py-2.5 bg-rose-50 hover:bg-rose-600 text-rose-600 hover:text-white border border-rose-200 hover:border-rose-600 text-xs font-bold rounded-xl transition-all cursor-pointer flex items-center justify-center gap-1.5 shrink-0">
                                <i class="fa-regular fa-trash-can"></i>
                                <span>Hapus</span>
                            </button>
                        </div>
                    </div>
                @empty
                    <div class="col-span-full bg-white rounded-2xl border border-gray-100 p-10 text-center">
                        <div
                            class="w-12 h-12 rounded-2xl bg-gray-100 text-gray-400 flex items-center justify-center mx-auto mb-3">
                            <i class="fa-solid fa-box-open text-lg"></i>
                        </div>
                        <h3 class="text-sm font-bold text-gray-800">Belum ada data peralatan</h3>
                        <p class="text-xs text-gray-400 mt-1">Klik tombol <strong>Tambah Peralatan</strong> untuk
                            menambahkan unit aset baru.</p>
                    </div>
                @endforelse
            </div>

            <!-- Footer Pagination -->
            <div class="pt-2 border-t border-gray-100">
                {{ $peralatans->withQueryString()->links() }}
            </div>

        </main>
    </div>

    <!-- ===================================================================== -->
    <!-- MODAL TAMBAH PERALATAN                                                -->
    <!-- ===================================================================== -->
    <div id="modalTambahPeralatan"
        class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4">
        <div
            class="bg-white w-full max-w-4xl max-h-[92vh] flex flex-col rounded-2xl shadow-2xl border border-gray-100 overflow-hidden">

            <!-- Modal Header -->
            <div class="px-6 py-3.5 border-b border-gray-100 flex items-center justify-between bg-[#F8FAFC] shrink-0">
                <div class="flex items-center gap-3">
                    <div
                        class="w-9 h-9 rounded-xl bg-emerald-100 text-[#006A4E] flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-toolbox text-sm"></i>
                    </div>
                    <div>
                        <h2 class="text-sm font-bold text-gray-800">Tambah Data Peralatan</h2>
                        <p class="text-[11px] text-gray-400">Lengkapi informasi aset peralatan SBUM baru</p>
                    </div>
                </div>
                <button type="button" onclick="closeTambahModal()"
                    class="w-8 h-8 rounded-lg text-gray-400 hover:text-gray-600 hover:bg-gray-100 flex items-center justify-center transition cursor-pointer">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <!-- Modal Form -->
            <form action="{{ route('kelola.peralatan.store') }}" method="POST" enctype="multipart/form-data"
                class="flex flex-col flex-grow overflow-hidden">
                @csrf
                <input type="hidden" name="form_mode" value="create">

                <div class="p-5 overflow-y-auto flex-grow">
                    <div class="grid grid-cols-1 md:grid-cols-12 gap-5">

                        <!-- KOLOM KIRI (4 Kolom): Foto & Deskripsi -->
                        <div class="md:col-span-4 flex flex-col gap-3.5">
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1.5">Foto Peralatan</label>
                                <label for="inputFotoAlat"
                                    class="group relative flex flex-col items-center justify-center h-40 border-2 border-dashed border-gray-200 hover:border-[#006A4E] rounded-xl bg-[#F8FAFC] hover:bg-emerald-50/30 cursor-pointer transition overflow-hidden">
                                    <div id="previewPlaceholder" class="flex flex-col items-center text-center px-3">
                                        <div
                                            class="w-9 h-9 rounded-lg bg-white border border-gray-200 text-gray-400 group-hover:text-[#006A4E] flex items-center justify-center mb-1.5 shadow-2xs transition">
                                            <i class="fa-regular fa-image text-base"></i>
                                        </div>
                                        <span
                                            class="text-[11px] font-semibold text-gray-600 group-hover:text-[#006A4E]">
                                            Klik untuk pilih foto
                                        </span>
                                        <span class="text-[10px] text-gray-400 mt-0.5">JPG, PNG, WEBP (Maks. 2MB)</span>
                                    </div>
                                    <img id="previewImage" src="" alt="Preview"
                                        class="w-full h-full object-cover hidden">
                                </label>
                                <input id="inputFotoAlat" type="file" name="foto"
                                    accept="image/png,image/jpeg,image/jpg,image/webp"
                                    onchange="previewFotoPeralatan(event, 'previewImage', 'previewPlaceholder')"
                                    class="hidden">
                            </div>

                            <div class="flex-grow flex flex-col">
                                <label class="block text-xs font-semibold text-gray-700 mb-1.5">
                                    Deskripsi / Spesifikasi
                                </label>
                                <textarea name="deskripsi_alat" rows="4"
                                    placeholder="Spesifikasi singkat, kelengkapan unit, atau kondisi..."
                                    class="w-full flex-grow px-3 py-2 text-xs bg-[#F8FAFC] border border-gray-200 rounded-xl focus:outline-none focus:border-[#006A4E] focus:bg-white transition resize-none">{{ old('form_mode') === 'create' ? old('deskripsi_alat') : '' }}</textarea>
                            </div>
                        </div>

                        <!-- KOLOM KANAN (8 Kolom): Input Data Utama -->
                        <div class="md:col-span-8 flex flex-col gap-3.5">

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
                                <div class="sm:col-span-2">
                                    <label class="block text-xs font-semibold text-gray-700 mb-1.5">
                                        Nama Peralatan <span class="text-rose-500">*</span>
                                    </label>
                                    <input type="text" name="name_alat"
                                        value="{{ old('form_mode') === 'create' ? old('name_alat') : '' }}" required
                                        placeholder="Contoh: Wireless Microphone UHF"
                                        class="w-full px-3.5 py-2 text-xs bg-[#F8FAFC] border border-gray-200 rounded-xl focus:outline-none focus:border-[#006A4E] focus:bg-white transition">
                                </div>

                                <div>
                                    <label for="tambahKodeAlat"
                                        class="flex items-center justify-between text-xs font-semibold text-gray-700 mb-1.5">
                                        <span>Kode Alat / Aset</span>
                                        <span class="text-[10px] font-medium text-gray-400 flex items-center gap-1">
                                        </span>
                                    </label>
                                    <input id="tambahKodeAlat" type="text" name="kode_alat"
                                        value="{{ $autoKodeAlat ?? 'ALT-001' }}" readonly
                                        class="w-full px-3.5 py-2 text-xs font-semibold bg-gray-100 border border-gray-200 rounded-xl text-gray-500 cursor-not-allowed focus:outline-none uppercase">
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 mb-1.5">
                                        Stok Tersedia <span class="text-rose-500">*</span>
                                    </label>
                                    <input type="number" name="stok"
                                        value="{{ old('form_mode') === 'create' ? old('stok', 1) : 1 }}" min="0"
                                        required placeholder="Contoh: 2"
                                        class="w-full px-3.5 py-2 text-xs bg-[#F8FAFC] border border-gray-200 rounded-xl focus:outline-none focus:border-[#006A4E] focus:bg-white transition">
                                </div>

                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 mb-1.5">
                                        Jumlah Unit <span class="text-rose-500">*</span>
                                    </label>
                                    <input type="number" name="jumlah_unit"
                                        value="{{ old('form_mode') === 'create' ? old('jumlah_unit', 1) : 1 }}" min="1"
                                        required placeholder="Contoh: 2"
                                        class="w-full px-3.5 py-2 text-xs bg-[#F8FAFC] border border-gray-200 rounded-xl focus:outline-none focus:border-[#006A4E] focus:bg-white transition">
                                </div>

                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 mb-1.5">
                                        Status Peralatan <span class="text-rose-500">*</span>
                                    </label>
                                    <select name="status_alat" required
                                        class="w-full px-3 py-2 text-xs bg-[#F8FAFC] border border-gray-200 rounded-xl focus:outline-none focus:border-[#006A4E] focus:bg-white transition">
                                        <option value="tersedia" {{ (old('form_mode') === 'create' ? old('status_alat', 'tersedia') : 'tersedia') == 'tersedia' ? 'selected' : '' }}>
                                            Tersedia (Siap Pakai)
                                        </option>
                                        <option value="tidak_tersedia" {{ (old('form_mode') === 'create' ? old('status_alat') : '') == 'tidak_tersedia' ? 'selected' : '' }}>
                                            Tidak Tersedia
                                        </option>
                                    </select>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 mb-1.5">
                                        Lokasi Penyimpanan <span class="text-rose-500">*</span>
                                    </label>
                                    <input type="text" name="lokasi_penyimpanan"
                                        value="{{ old('form_mode') === 'create' ? old('lokasi_penyimpanan') : '' }}"
                                        required placeholder="Contoh: SBUM Gudang Utama"
                                        class="w-full px-3.5 py-2 text-xs bg-[#F8FAFC] border border-gray-200 rounded-xl focus:outline-none focus:border-[#006A4E] focus:bg-white transition">
                                </div>

                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 mb-1.5">
                                        Nama PIC
                                    </label>
                                    <select name="id_number_pic"
                                        class="w-full px-3 py-2 text-xs bg-[#F8FAFC] border border-gray-200 rounded-xl focus:outline-none focus:border-[#006A4E] focus:bg-white transition">
                                        <option value="">-- Pilih Nama PIC --</option>
                                        @foreach ($pics as $pic)
                                            <option value="{{ $pic->id_number }}" {{ (old('form_mode') === 'create' ? old('id_number_pic') : '') == $pic->id_number ? 'selected' : '' }}>
                                                {{ $pic->name ?? $pic->nama_pic }} ({{ $pic->id_number }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div
                                class="p-3 rounded-xl bg-emerald-50/70 border border-emerald-100 flex items-start gap-2.5 mt-auto">
                                <i class="fa-solid fa-circle-info text-[#006A4E] text-xs mt-0.5"></i>
                                <p class="text-[11px] text-emerald-900 leading-relaxed">
                                    <strong>Kode Alat</strong> dibuat secara otomatis oleh sistem agar selalu unik dan
                                    mudah dilacak saat peminjaman.
                                </p>
                            </div>
                        </div>

                    </div>
                </div>

                <!-- Modal Footer -->
                <div
                    class="px-6 py-3.5 border-t border-gray-100 bg-[#F8FAFC] flex items-center justify-end gap-2.5 shrink-0">
                    <button type="button" onclick="closeTambahModal()"
                        class="px-4 py-2 rounded-xl border border-gray-200 bg-white text-xs font-semibold text-gray-600 hover:bg-gray-50 transition cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                        class="px-5 py-2 rounded-xl bg-[#006A4E] hover:bg-[#004D39] text-white text-xs font-bold shadow-sm transition flex items-center gap-1.5 cursor-pointer">
                        <i class="fa-solid fa-floppy-disk"></i>
                        <span>Simpan Peralatan</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ===================================================================== -->
    <!-- MODAL EDIT / UPDATE PERALATAN (PRE-FILLED DATA SEBELUMNYA)            -->
    <!-- ===================================================================== -->
    <div id="modalEditPeralatan"
        class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4">
        <div
            class="bg-white w-full max-w-4xl max-h-[92vh] flex flex-col rounded-2xl shadow-2xl border border-gray-100 overflow-hidden">

            <!-- Modal Header -->
            <div class="px-6 py-3.5 border-b border-gray-100 flex items-center justify-between bg-[#F8FAFC] shrink-0">
                <div class="flex items-center gap-3">
                    <div
                        class="w-9 h-9 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-pen-to-square text-sm"></i>
                    </div>
                    <div>
                        <h2 class="text-sm font-bold text-gray-800">Edit Data Peralatan</h2>
                        <p class="text-[11px] text-gray-400">
                            Perbarui informasi peralatan: <span id="editSubtitleKode"
                                class="font-semibold text-[#006A4E]">-</span>
                        </p>
                    </div>
                </div>
                <button type="button" onclick="closeEditModal()"
                    class="w-8 h-8 rounded-lg text-gray-400 hover:text-gray-600 hover:bg-gray-100 flex items-center justify-center transition cursor-pointer">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <!-- Modal Form -->
            <form id="formEditPeralatan" action="{{ old('form_mode') === 'edit' ? old('edit_action_url') : '' }}"
                method="POST" enctype="multipart/form-data" class="flex flex-col flex-grow overflow-hidden">
                @csrf
                @method('PUT')
                <input type="hidden" name="form_mode" value="edit">
                <input type="hidden" id="editActionUrlInput" name="edit_action_url"
                    value="{{ old('form_mode') === 'edit' ? old('edit_action_url') : '' }}">

                <div class="p-5 overflow-y-auto flex-grow">
                    <div class="grid grid-cols-1 md:grid-cols-12 gap-5">

                        <!-- KOLOM KIRI (4 Kolom): Foto & Deskripsi -->
                        <div class="md:col-span-4 flex flex-col gap-3.5">
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1.5">Foto Peralatan</label>
                                <label for="editInputFotoAlat"
                                    class="group relative flex flex-col items-center justify-center h-40 border-2 border-dashed border-gray-200 hover:border-[#006A4E] rounded-xl bg-[#F8FAFC] hover:bg-emerald-50/30 cursor-pointer transition overflow-hidden">
                                    <div id="editPreviewPlaceholder"
                                        class="flex flex-col items-center text-center px-3">
                                        <div
                                            class="w-9 h-9 rounded-lg bg-white border border-gray-200 text-gray-400 group-hover:text-[#006A4E] flex items-center justify-center mb-1.5 shadow-2xs transition">
                                            <i class="fa-regular fa-image text-base"></i>
                                        </div>
                                        <span
                                            class="text-[11px] font-semibold text-gray-600 group-hover:text-[#006A4E]">
                                            Klik untuk ganti foto
                                        </span>
                                        <span class="text-[10px] text-gray-400 mt-0.5">Kosongkan jika tetap pakai foto
                                            lama</span>
                                    </div>
                                    <img id="editPreviewImage" src="" alt="Preview Foto Peralatan"
                                        class="w-full h-full object-cover hidden">
                                </label>
                                <input id="editInputFotoAlat" type="file" name="foto"
                                    accept="image/png,image/jpeg,image/jpg,image/webp"
                                    onchange="previewFotoPeralatan(event, 'editPreviewImage', 'editPreviewPlaceholder')"
                                    class="hidden">
                            </div>

                            <div class="flex-grow flex flex-col">
                                <label class="block text-xs font-semibold text-gray-700 mb-1.5">
                                    Deskripsi / Spesifikasi
                                </label>
                                <textarea id="editDeskripsiAlat" name="deskripsi_alat" rows="4"
                                    placeholder="Spesifikasi singkat, kelengkapan unit, atau kondisi..."
                                    class="w-full flex-grow px-3 py-2 text-xs bg-[#F8FAFC] border border-gray-200 rounded-xl focus:outline-none focus:border-[#006A4E] focus:bg-white transition resize-none">{{ old('form_mode') === 'edit' ? old('deskripsi_alat') : '' }}</textarea>
                            </div>
                        </div>

                        <!-- KOLOM KANAN (8 Kolom): Input Data Utama -->
                        <div class="md:col-span-8 flex flex-col gap-3.5">

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
                                <div class="sm:col-span-2">
                                    <label class="block text-xs font-semibold text-gray-700 mb-1.5">
                                        Nama Peralatan <span class="text-rose-500">*</span>
                                    </label>
                                    <input id="editNameAlat" type="text" name="name_alat"
                                        value="{{ old('form_mode') === 'edit' ? old('name_alat') : '' }}" required
                                        class="w-full px-3.5 py-2 text-xs bg-[#F8FAFC] border border-gray-200 rounded-xl focus:outline-none focus:border-[#006A4E] focus:bg-white transition">
                                </div>

                                <div>
                                    <label for="editKodeAlat"
                                        class="flex items-center justify-between text-xs font-semibold text-gray-700 mb-1.5">
                                        <span>Kode Alat / Aset</span>
                                        <span class="text-[10px] font-medium text-gray-400 flex items-center gap-1">
                                        </span>
                                    </label>
                                    <input id="editKodeAlat" type="text" name="kode_alat"
                                        value="{{ old('form_mode') === 'edit' ? old('kode_alat') : '' }}" readonly
                                        class="w-full px-3.5 py-2 text-xs font-semibold bg-gray-100 border border-gray-200 rounded-xl text-gray-500 cursor-not-allowed focus:outline-none uppercase">
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 mb-1.5">
                                        Stok Tersedia <span class="text-rose-500">*</span>
                                    </label>
                                    <input id="editStokAlat" type="number" name="stok"
                                        value="{{ old('form_mode') === 'edit' ? old('stok') : 0 }}" min="0" required
                                        class="w-full px-3.5 py-2 text-xs bg-[#F8FAFC] border border-gray-200 rounded-xl focus:outline-none focus:border-[#006A4E] focus:bg-white transition">
                                </div>

                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 mb-1.5">
                                        Jumlah Unit <span class="text-rose-500">*</span>
                                    </label>
                                    <input id="editJumlahUnitAlat" type="number" name="jumlah_unit"
                                        value="{{ old('form_mode') === 'edit' ? old('jumlah_unit') : 1 }}" min="1"
                                        required
                                        class="w-full px-3.5 py-2 text-xs bg-[#F8FAFC] border border-gray-200 rounded-xl focus:outline-none focus:border-[#006A4E] focus:bg-white transition">
                                </div>

                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 mb-1.5">
                                        Status Peralatan <span class="text-rose-500">*</span>
                                    </label>
                                    <select id="editStatusAlat" name="status_alat" required
                                        class="w-full px-3 py-2 text-xs bg-[#F8FAFC] border border-gray-200 rounded-xl focus:outline-none focus:border-[#006A4E] focus:bg-white transition">
                                        <option value="tersedia" {{ (old('form_mode') === 'edit' ? old('status_alat') : '') == 'tersedia' ? 'selected' : '' }}>
                                            Tersedia (Siap Pakai)
                                        </option>
                                        <option value="tidak_tersedia" {{ (old('form_mode') === 'edit' ? old('status_alat') : '') == 'tidak_tersedia' ? 'selected' : '' }}>
                                            Tidak Tersedia
                                        </option>
                                    </select>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 mb-1.5">
                                        Lokasi Penyimpanan <span class="text-rose-500">*</span>
                                    </label>
                                    <input id="editLokasiAlat" type="text" name="lokasi_penyimpanan"
                                        value="{{ old('form_mode') === 'edit' ? old('lokasi_penyimpanan') : '' }}"
                                        required
                                        class="w-full px-3.5 py-2 text-xs bg-[#F8FAFC] border border-gray-200 rounded-xl focus:outline-none focus:border-[#006A4E] focus:bg-white transition">
                                </div>

                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 mb-1.5">
                                        Nama PIC
                                    </label>
                                    <select id="editPicAlat" name="id_number_pic"
                                        class="w-full px-3 py-2 text-xs bg-[#F8FAFC] border border-gray-200 rounded-xl focus:outline-none focus:border-[#006A4E] focus:bg-white transition">
                                        <option value="">-- Pilih Nama PIC --</option>
                                        @foreach ($pics as $pic)
                                            <option value="{{ $pic->id_number }}" {{ (old('form_mode') === 'edit' ? old('id_number_pic') : '') == $pic->id_number ? 'selected' : '' }}>
                                                {{ $pic->name ?? $pic->nama_pic }} ({{ $pic->id_number }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div
                                class="p-3 rounded-xl bg-amber-50/70 border border-amber-100 flex items-start gap-2.5 mt-auto">
                                <i class="fa-solid fa-circle-info text-amber-600 text-xs mt-0.5"></i>
                                <p class="text-[11px] text-amber-900 leading-relaxed">
                                    Perubahan pada stok, status ketersediaan, maupun PIC akan langsung diperbarui pada
                                    katalog peminjaman mobile dan web.
                                </p>
                            </div>
                        </div>

                    </div>
                </div>

                <!-- Modal Footer -->
                <div
                    class="px-6 py-3.5 border-t border-gray-100 bg-[#F8FAFC] flex items-center justify-end gap-2.5 shrink-0">
                    <button type="button" onclick="closeEditModal()"
                        class="px-4 py-2 rounded-xl border border-gray-200 bg-white text-xs font-semibold text-gray-600 hover:bg-gray-50 transition cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                        class="px-5 py-2 rounded-xl bg-[#006A4E] hover:bg-[#004D39] text-white text-xs font-bold shadow-sm transition flex items-center gap-1.5 cursor-pointer">
                        <i class="fa-solid fa-floppy-disk"></i>
                        <span>Simpan Perubahan</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ===================================================================== -->
    <!-- MODAL KONFIRMASI HAPUS PERALATAN                                      -->
    <!-- ===================================================================== -->
    <div id="modalHapusPeralatan"
        class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4">
        <div class="bg-white w-full max-w-md rounded-2xl shadow-2xl border border-gray-100 overflow-hidden">

            <!-- Header -->
            <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between bg-[#F8FAFC]">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl bg-rose-100 text-rose-600 flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-triangle-exclamation text-sm"></i>
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-gray-800 leading-tight">Konfirmasi Hapus</h3>
                        <p class="text-[11px] text-gray-400">Tindakan ini tidak dapat dibatalkan</p>
                    </div>
                </div>
                <button type="button" onclick="closeHapusModal()"
                    class="w-8 h-8 rounded-lg text-gray-400 hover:text-gray-600 hover:bg-gray-100 flex items-center justify-center transition cursor-pointer">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <!-- Body -->
            <div class="p-6 space-y-3">
                <p class="text-xs text-gray-600 leading-relaxed">
                    Apakah Anda yakin ingin menghapus data peralatan berikut secara permanen?
                </p>
                <div class="p-3.5 rounded-xl bg-rose-50/70 border border-rose-100 text-xs space-y-1">
                    <p class="font-bold text-gray-800" id="hapusNamaPeralatan">-</p>
                    <p class="text-[11px] text-gray-500">
                        Kode Alat: <span id="hapusKodePeralatan" class="font-semibold text-rose-600">-</span>
                    </p>
                </div>
            </div>

            <!-- Footer -->
            <form id="formHapusPeralatan" method="POST" action=""
                class="px-6 py-3.5 border-t border-gray-100 bg-[#F8FAFC] flex items-center justify-end gap-2.5">
                @csrf
                @method('DELETE')
                <button type="button" onclick="closeHapusModal()"
                    class="px-4 py-2 rounded-xl border border-gray-200 bg-white hover:bg-gray-50 text-gray-700 text-xs font-semibold transition cursor-pointer">
                    Batal
                </button>
                <button type="submit"
                    class="px-5 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold shadow-sm transition flex items-center gap-1.5 cursor-pointer">
                    <i class="fa-regular fa-trash-can"></i>
                    <span>Ya, Hapus</span>
                </button>
            </form>
        </div>
    </div>

    <script>
        const modalTambah = document.getElementById('modalTambahPeralatan');
        const modalEdit = document.getElementById('modalEditPeralatan');
        const modalHapus = document.getElementById('modalHapusPeralatan');

        function openTambahModal() {
            modalTambah.classList.remove('hidden');
            modalTambah.classList.add('flex');
        }

        function closeTambahModal() {
            modalTambah.classList.add('hidden');
            modalTambah.classList.remove('flex');
        }

        function openEditModal(data) {
            const form = document.getElementById('formEditPeralatan');
            form.action = data.action;
            document.getElementById('editActionUrlInput').value = data.action;
            document.getElementById('editSubtitleKode').textContent = `${data.kode_alat} - ${data.name_alat}`;

            // Isi otomatis seluruh field dengan data sebelumnya
            document.getElementById('editNameAlat').value = data.name_alat ?? '';
            document.getElementById('editKodeAlat').value = data.kode_alat ?? '';
            document.getElementById('editDeskripsiAlat').value = data.deskripsi_alat ?? '';
            document.getElementById('editStokAlat').value = data.stok ?? 0;
            document.getElementById('editJumlahUnitAlat').value = data.jumlah_unit ?? 1;
            document.getElementById('editStatusAlat').value = data.status_alat ?? 'tersedia';
            document.getElementById('editLokasiAlat').value = data.lokasi_penyimpanan ?? '';
            document.getElementById('editPicAlat').value = data.id_number_pic ?? '';

            // Reset input file & tampilkan foto lama jika ada
            document.getElementById('editInputFotoAlat').value = '';
            const previewImg = document.getElementById('editPreviewImage');
            const placeholder = document.getElementById('editPreviewPlaceholder');

            if (data.foto_url) {
                previewImg.src = data.foto_url;
                previewImg.classList.remove('hidden');
                placeholder.classList.add('hidden');
            } else {
                previewImg.src = '';
                previewImg.classList.add('hidden');
                placeholder.classList.remove('hidden');
            }

            modalEdit.classList.remove('hidden');
            modalEdit.classList.add('flex');
        }

        function closeEditModal() {
            modalEdit.classList.add('hidden');
            modalEdit.classList.remove('flex');
        }

        function openHapusModal(actionUrl, namaAlat, kodeAlat) {
            const form = document.getElementById('formHapusPeralatan');
            const namaEl = document.getElementById('hapusNamaPeralatan');
            const kodeEl = document.getElementById('hapusKodePeralatan');

            form.action = actionUrl;
            namaEl.textContent = namaAlat;
            kodeEl.textContent = kodeAlat;

            modalHapus.classList.remove('hidden');
            modalHapus.classList.add('flex');
        }

        function closeHapusModal() {
            modalHapus.classList.add('hidden');
            modalHapus.classList.remove('flex');
        }

        modalTambah.addEventListener('click', function (e) {
            if (e.target === modalTambah) closeTambahModal();
        });

        modalEdit.addEventListener('click', function (e) {
            if (e.target === modalEdit) closeEditModal();
        });

        modalHapus.addEventListener('click', function (e) {
            if (e.target === modalHapus) closeHapusModal();
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                closeHapusModal();
                closeEditModal();
                closeTambahModal();
            }
        });

        function previewFotoPeralatan(event, imgId, placeholderId) {
            const file = event.target.files[0];
            const previewImg = document.getElementById(imgId);
            const placeholder = document.getElementById(placeholderId);

            if (file) {
                const reader = new FileReader();
                reader.onload = function (e) {
                    previewImg.src = e.target.result;
                    previewImg.classList.remove('hidden');
                    placeholder.classList.add('hidden');
                };
                reader.readAsDataURL(file);
            } else {
                previewImg.src = '';
                previewImg.classList.add('hidden');
                placeholder.classList.remove('hidden');
            }
        }

        @if ($errors->any())
            @if (old('form_mode') === 'edit')
                modalEdit.classList.remove('hidden');
                modalEdit.classList.add('flex');
            @else
                openTambahModal();
            @endif
        @endif
    </script>

</body>

</html>