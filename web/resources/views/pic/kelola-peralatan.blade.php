<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Peralatan - mySBUM</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Font Inter -->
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

    <!-- SIDEBAR FIXED (ROLE PIC) -->
    @include('layouts.sidebar')

    <!-- MAIN WRAPPER AREA -->
    <div class="flex-grow flex flex-col min-w-0 h-full overflow-hidden">

        <!-- TOP NAVBAR / HEADER -->
        <header class="h-20 bg-white border-b border-gray-100 flex items-center justify-between px-6 md:px-10 shrink-0">
            <div class="flex items-center gap-4">
                <button class="md:hidden text-gray-500 hover:text-gray-700">
                    <i class="fa-solid fa-bars text-xl"></i>
                </button>
            </div>

            <!-- Profile User dengan Dropdown Hover -->
            @include('components.profile-dropdown')
        </header>

        <!-- MAIN CONTENT AREA -->
        <main class="p-6 md:p-10 space-y-6 flex-grow overflow-y-auto">

            <!-- Breadcrumb & Header Title (Tanpa Tombol Tambah Peralatan) -->
            <div>
                <nav class="flex text-xs text-gray-400 gap-1.5 mb-2">
                    <a href="{{ route('pic.dashboard') }}" class="hover:text-gray-600">Dashboard</a>
                    <span>&gt;</span>
                    <span class="text-[#006A4E] font-semibold">Kelola Peralatan</span>
                </nav>
                <h1 class="text-2xl md:text-3xl font-bold text-gray-800">Kelola Peralatan</h1>
                <p class="text-xs text-gray-500 mt-1">
                    Perbarui ketersediaan stok, kondisi fisik, lokasi penyimpanan, dan status unit sarana kampus.
                </p>
            </div>

            <!-- Alert Sukses / Error -->
            @if(session('success'))
                <div
                    class="bg-emerald-50 border border-emerald-200 text-emerald-700 px-4 py-3 rounded-xl text-xs font-medium flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <i class="fa-solid fa-circle-check text-emerald-600"></i>
                        <span>{{ session('success') }}</span>
                    </div>
                    <button type="button" onclick="this.parentElement.remove()"
                        class="text-emerald-500 hover:text-emerald-700">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>
            @endif

            @if($errors->any())
                <div class="bg-red-50 border border-red-200 text-red-600 px-4 py-3 rounded-xl text-xs">
                    <ul class="list-disc pl-4 space-y-1">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- Summary Status Cards (Dinamis dari Database) -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">

                <!-- Card 1: Siap Digunakan -->
                <div
                    class="bg-white p-5 rounded-2xl border border-gray-100 shadow-[0_2px_10px_rgba(0,0,0,0.02)] flex items-center justify-between">
                    <div>
                        <span class="text-[10px] font-bold text-gray-400 tracking-wider uppercase">SIAP DIGUNAKAN</span>
                        <div class="flex items-baseline gap-2 mt-2">
                            <span class="text-3xl font-bold text-gray-800">
                                {{ isset($alats) ? $alats->where('status_alat', 'tersedia')->count() : 0 }}
                            </span>
                            <span class="text-xs text-gray-400 font-medium">Unit</span>
                            <span
                                class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-[#DCFCE7] text-[#15803D] ml-1">
                                Siap Pakai
                            </span>
                        </div>
                    </div>
                    <div
                        class="w-10 h-10 rounded-2xl bg-emerald-100 text-emerald-600 flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-circle-check text-base"></i>
                    </div>
                </div>

                <!-- Card 2: Sedang Dipinjam -->
                <div
                    class="bg-white p-5 rounded-2xl border border-gray-100 shadow-[0_2px_10px_rgba(0,0,0,0.02)] flex items-center justify-between">
                    <div>
                        <span class="text-[10px] font-bold text-gray-400 tracking-wider uppercase">SEDANG
                            DIPINJAM</span>
                        <div class="flex items-baseline gap-2 mt-2">
                            <span class="text-3xl font-bold text-gray-800">
                                {{ isset($alats) ? $alats->where('status_alat', 'dipinjam')->count() : 0 }}
                            </span>
                            <span class="text-xs text-gray-400 font-medium">Unit</span>
                            <span
                                class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-indigo-50 text-indigo-600 ml-1">
                                Terjadwal
                            </span>
                        </div>
                    </div>
                    <div
                        class="w-10 h-10 rounded-2xl bg-indigo-50 text-indigo-500 flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-box text-base"></i>
                    </div>
                </div>

                <!-- Card 3: Rusak / Servis -->
                <div
                    class="bg-white p-5 rounded-2xl border border-gray-100 shadow-[0_2px_10px_rgba(0,0,0,0.02)] flex items-center justify-between">
                    <div>
                        <span class="text-[10px] font-bold text-gray-400 tracking-wider uppercase">RUSAK / SERVIS</span>
                        <div class="flex items-baseline gap-2 mt-2">
                            <span class="text-3xl font-bold text-gray-800">
                                {{ isset($alats) ? $alats->whereIn('status_alat', ['rusak', 'maintenance'])->count() : 0 }}
                            </span>
                            <span class="text-xs text-gray-400 font-medium">Unit</span>
                            <span
                                class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-600 ml-1">
                                Maintenance
                            </span>
                        </div>
                    </div>
                    <div
                        class="w-10 h-10 rounded-2xl bg-rose-100 text-rose-500 flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-wrench text-base"></i>
                    </div>
                </div>

            </div>

            <!-- Search & Filter Bar -->
            <div
                class="bg-white p-3.5 rounded-2xl border border-gray-100 shadow-[0_2px_12px_rgba(0,0,0,0.03)] flex flex-col md:flex-row items-center gap-2.5">

                <!-- Search Input -->
                <div class="relative w-full md:flex-1">
                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-gray-400">
                        <i class="fa-solid fa-magnifying-glass text-xs"></i>
                    </span>
                    <input type="text" id="searchAlat" onkeyup="filterCards()"
                        placeholder="Cari nama alat, lokasi, kategori, atau kode aset (misal: ALT-001)..."
                        class="w-full pl-9 pr-4 py-2.5 bg-[#F0F3FC] border-0 rounded-xl text-xs text-gray-700 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-[#006A4E] transition-all">
                </div>

                <!-- Dropdowns and Reset -->
                <div class="flex flex-wrap md:flex-nowrap items-center gap-2.5 w-full md:w-auto shrink-0">

                    <!-- Semua Kategori -->
                    <div class="relative w-full sm:w-auto">
                        <select id="filterKategori" onchange="filterCards()"
                            class="w-full appearance-none bg-[#F0F3FC] text-[#1E293B] font-medium text-xs py-2.5 pl-4 pr-8 rounded-xl focus:outline-none focus:ring-2 focus:ring-[#006A4E] cursor-pointer">
                            <option value="all">Semua Kategori</option>
                            <option value="audio visual">Audio Visual</option>
                            <option value="multimedia">Multimedia</option>
                            <option value="perangkat iot">Perangkat IoT</option>
                            <option value="lainnya">Lainnya</option>
                        </select>
                        <div
                            class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3 text-gray-600">
                            <i class="fa-solid fa-chevron-down text-[10px]"></i>
                        </div>
                    </div>

                    <!-- Semua Kondisi -->
                    <div class="relative w-full sm:w-auto">
                        <select id="filterStatus" onchange="filterCards()"
                            class="w-full appearance-none bg-[#F0F3FC] text-[#1E293B] font-medium text-xs py-2.5 pl-4 pr-8 rounded-xl focus:outline-none focus:ring-2 focus:ring-[#006A4E] cursor-pointer">
                            <option value="all">Semua Kondisi</option>
                            <option value="tersedia">Tersedia / Siap Pakai</option>
                            <option value="dipinjam">Sedang Dipinjam</option>
                            <option value="rusak">Rusak</option>
                            <option value="maintenance">Maintenance</option>
                        </select>
                        <div
                            class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3 text-gray-600">
                            <i class="fa-solid fa-chevron-down text-[10px]"></i>
                        </div>
                    </div>

                    <!-- Reset Button -->
                    <button type="button" onclick="resetFilters()"
                        class="bg-[#F0F3FC] hover:bg-gray-200 text-gray-700 text-xs font-semibold px-4 py-2.5 rounded-xl transition-all flex items-center justify-center gap-1.5 shrink-0 cursor-pointer">
                        <i class="fa-solid fa-rotate text-xs text-gray-500"></i>
                        Reset
                    </button>

                </div>

            </div>

            <!-- Cards Grid (Dinamis dari Database) -->
            <div id="alatGrid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @forelse($alats ?? [] as $alat)
                    @php
                        $fotoDataUri = '';
                        if (!empty($alat->path_foto)) {
                            $rawFoto = $alat->path_foto;

                            if (is_string($rawFoto) && str_starts_with($rawFoto, 'data:image')) {
                                // 1. Sudah berupa data URI base64 lengkap
                                $fotoDataUri = $rawFoto;
                            } elseif (is_string($rawFoto) && (str_starts_with($rawFoto, 'http://') || str_starts_with($rawFoto, 'https://'))) {
                                // 2. Berupa URL langsung
                                $fotoDataUri = $rawFoto;
                            } elseif (is_string($rawFoto) && strlen($rawFoto) < 500 && preg_match('/\.(jpg|jpeg|png|gif|webp)$/i', trim($rawFoto))) {
                                // 3. Berupa path/nama file (cek di storage atau public)
                                $cleanPath = ltrim(trim($rawFoto), '/');
                                if (str_starts_with($cleanPath, 'storage/') || str_starts_with($cleanPath, 'uploads/') || str_starts_with($cleanPath, 'images/')) {
                                    $fotoDataUri = asset($cleanPath);
                                } else {
                                    $fotoDataUri = asset('storage/' . $cleanPath);
                                }
                            } elseif (is_string($rawFoto) && base64_decode($rawFoto, true) !== false && preg_match('/^[A-Za-z0-9+\/=\r\n]+$/', $rawFoto)) {
                                // 4. Berupa string base64 mentah (tanpa prefix data:image)
                                $decoded = base64_decode($rawFoto, true);
                                $finfo = new \finfo(FILEINFO_MIME_TYPE);
                                $detectedMime = $finfo->buffer($decoded);
                                $mime = (is_string($detectedMime) && str_starts_with($detectedMime, 'image/'))
                                    ? $detectedMime
                                    : 'image/jpeg';
                                $fotoDataUri = 'data:' . $mime . ';base64,' . preg_replace('/\s+/', '', $rawFoto);
                            } else {
                                // 5. Binary image (BLOB) langsung dari database
                                $finfo = new \finfo(FILEINFO_MIME_TYPE);
                                $detectedMime = $finfo->buffer($rawFoto);
                                $mime = (is_string($detectedMime) && str_starts_with($detectedMime, 'image/'))
                                    ? $detectedMime
                                    : 'image/jpeg';
                                $fotoDataUri = 'data:' . $mime . ';base64,' . base64_encode($rawFoto);
                            }
                        }

                        $statusAlat = strtolower($alat->status_alat ?? 'tersedia');
                        $kategoriAlat = strtolower($alat->kategori ?? 'lainnya');
                        $kodeAlat = $alat->kode_alat ?? ('ALT-' . str_pad((string) $alat->id_alat, 3, '0', STR_PAD_LEFT));
                        $stokAlat = $alat->stok ?? $alat->jumlah ?? 0;
                        $jumlahAlat = $alat->jumlah ?? $stokAlat;

                        $picObj = isset($pics) ? $pics->firstWhere('id_number', $alat->id_number_pic) : null;
                        $namaPic = $picObj
                            ? ($picObj->nama_pic ?? $picObj->nama ?? $picObj->name ?? '-')
                            : ($alat->pic->nama_pic ?? $alat->pic->nama ?? $alat->pic->name ?? '-');

                        $editPayload = [
                            'action' => route('kelola.peralatan.pic.update', $alat->id_alat),
                            'kode_alat' => $kodeAlat,
                            'name_alat' => $alat->name_alat,
                            'kategori' => $alat->kategori ?? '',
                            'lokasi_penyimpanan' => $alat->lokasi_penyimpanan ?? '',
                            'stok' => $stokAlat,
                            'jumlah' => $jumlahAlat,
                            'id_number_pic' => (string) ($alat->id_number_pic ?? ''),
                            'status_alat' => $statusAlat,
                            'deskripsi_alat' => $alat->deskripsi_alat ?? ($alat->deskripsi ?? ''),
                            'foto_url' => $fotoDataUri,
                        ];
                    @endphp

                    <div data-status="{{ $statusAlat }}" data-kategori="{{ $kategoriAlat }}"
                        onclick="openModalEdit(@js($editPayload))"
                        class="alat-card bg-white rounded-2xl border border-gray-100 hover:border-[#006A4E]/40 p-4 shadow-[0_4px_20px_rgb(0,0,0,0.02)] hover:shadow-md transition-all flex flex-col justify-between cursor-pointer group">
                        <div>
                            <div class="relative rounded-xl overflow-hidden h-44 mb-3 bg-gray-100">
                                @if(!empty($fotoDataUri))
                                    <img src="{{ $fotoDataUri }}" alt="{{ $alat->name_alat }}"
                                        class="w-full h-full object-cover group-hover:scale-[1.02] transition-transform duration-300">
                                @else
                                    <div
                                        class="w-full h-full flex flex-col items-center justify-center bg-emerald-50/60 text-[#006A4E]/40">
                                        <i class="fa-solid fa-box text-4xl mb-1"></i>
                                        <span class="text-[10px] font-medium">Tidak ada foto</span>
                                    </div>
                                @endif

                                @if($statusAlat === 'tersedia')
                                    <span
                                        class="absolute top-3 right-3 px-2.5 py-1 rounded-full text-[10px] font-bold bg-[#DCFCE7] text-[#15803D] flex items-center gap-1">
                                        <span class="w-1.5 h-1.5 rounded-full bg-[#15803D]"></span> Tersedia
                                    </span>
                                @elseif($statusAlat === 'dipinjam')
                                    <span
                                        class="absolute top-3 right-3 px-2.5 py-1 rounded-full text-[10px] font-bold bg-indigo-100 text-indigo-700 flex items-center gap-1">
                                        <span class="w-1.5 h-1.5 rounded-full bg-indigo-600"></span> Dipinjam
                                    </span>
                                @else
                                    <span
                                        class="absolute top-3 right-3 px-2.5 py-1 rounded-full text-[10px] font-bold bg-rose-100 text-rose-700 flex items-center gap-1">
                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-600"></span> {{ ucfirst($statusAlat) }}
                                    </span>
                                @endif

                                <span
                                    class="absolute bottom-3 left-3 bg-slate-900/70 text-white text-[10px] font-medium px-2.5 py-1 rounded-lg flex items-center gap-1.5 backdrop-blur-sm">
                                    <i class="fa-solid fa-box text-[10px]"></i>
                                    {{ $alat->lokasi_penyimpanan ?? 'Gudang SBUM' }}
                                </span>
                                <span
                                    class="absolute bottom-3 right-3 bg-white/90 text-gray-700 text-[10px] font-bold px-2 py-0.5 rounded backdrop-blur-sm">
                                    {{ $kodeAlat }}
                                </span>
                            </div>

                            <div class="pt-1">
                                <h3
                                    class="font-bold text-gray-800 text-base uppercase tracking-tight group-hover:text-[#006A4E] transition-colors">
                                    {{ $alat->name_alat }}
                                </h3>
                                <p class="text-xs text-gray-400 mt-1 line-clamp-2 uppercase">
                                    {{ !empty($alat->deskripsi_alat) ? $alat->deskripsi_alat : 'Tidak ada deskripsi peralatan.' }}
                                </p>

                                <!-- Baris Info: Stok/Jumlah (Kiri) & Nama PIC (Kanan) -->
                                <div
                                    class="mt-4 pt-3 border-t border-gray-100 flex items-center justify-between gap-2 text-xs text-gray-500">
                                    <div class="flex items-center gap-1.5">
                                        <i class="fa-solid fa-cubes text-gray-400"></i>
                                        <span>Stok: <strong class="text-gray-800 font-bold">{{ $stokAlat }}</strong> /
                                            {{ $jumlahAlat }} Unit</span>
                                    </div>
                                    <div class="flex items-center gap-1.5 truncate">
                                        <i class="fa-solid fa-user-shield text-gray-400 shrink-0"></i>
                                        <span class="truncate">{{ $namaPic }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Tombol Aksi Khusus PIC: Hanya Edit Peralatan (Tanpa Tambah & Hapus) -->
                        <button type="button" onclick="event.stopPropagation(); openModalEdit(@js($editPayload))"
                            class="w-full mt-4 bg-[#006A4E] hover:bg-[#004D39] text-white text-xs font-bold py-2.5 px-4 rounded-xl transition-all flex items-center justify-center gap-1.5 cursor-pointer">
                            <i class="fa-regular fa-pen-to-square"></i>
                            <span>Edit Peralatan</span>
                        </button>
                    </div>
                @empty
                    <div class="col-span-full bg-white rounded-2xl border border-dashed border-gray-200 p-12 text-center">
                        <div
                            class="w-14 h-14 rounded-2xl bg-[#006A4E]/10 text-[#006A4E] flex items-center justify-center mx-auto mb-3">
                            <i class="fa-solid fa-box text-2xl"></i>
                        </div>
                        <h3 class="text-sm font-bold text-gray-800">Belum Ada Data Peralatan</h3>
                        <p class="text-xs text-gray-400 max-w-sm mx-auto mt-1">
                            Data peralatan belum ditambahkan oleh Admin SBUM. Silakan hubungi Admin untuk menambahkan unit
                            peralatan baru.
                        </p>
                    </div>
                @endforelse
            </div>

        </main>
    </div>

    <!-- ===================================================================== -->
    <!-- MODAL FORM EDIT / UPDATE PERALATAN (ROLE PIC)                         -->
    <!-- ===================================================================== -->
    <div id="modalEditAlat"
        class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4"
        onclick="if (event.target === this) closeModalEdit()">
        <div
            class="bg-white w-full max-w-4xl max-h-[92vh] flex flex-col rounded-2xl shadow-2xl border border-gray-100 overflow-hidden">

            <!-- Modal Header -->
            <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between bg-white shrink-0">
                <div class="flex items-center gap-3">
                    <div
                        class="w-10 h-10 rounded-xl bg-amber-100 text-amber-600 flex items-center justify-center shrink-0">
                        <i class="fa-regular fa-pen-to-square text-base"></i>
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-gray-800 leading-tight">Edit Data Peralatan</h3>
                        <p class="text-xs text-gray-400">
                            Perbarui informasi peralatan: <span id="editSubtitleAlat"
                                class="font-bold text-[#006A4E]">-</span>
                        </p>
                    </div>
                </div>
                <button type="button" onclick="closeModalEdit()"
                    class="w-8 h-8 rounded-lg text-gray-400 hover:text-gray-600 hover:bg-gray-100 flex items-center justify-center transition cursor-pointer">
                    <i class="fa-solid fa-xmark text-base"></i>
                </button>
            </div>

            <!-- Modal Form Body -->
            <form id="formEditAlat" action="{{ old('form_mode') === 'edit' ? old('edit_action_url') : '' }}"
                method="POST" enctype="multipart/form-data" class="flex flex-col flex-grow overflow-hidden">
                @csrf
                @method('PUT')
                <input type="hidden" name="form_mode" value="edit">
                <input type="hidden" id="editActionUrlInput" name="edit_action_url"
                    value="{{ old('form_mode') === 'edit' ? old('edit_action_url') : '' }}">

                <div class="p-6 overflow-y-auto">
                    <div class="grid grid-cols-1 md:grid-cols-12 gap-6 items-start">

                        <!-- KOLOM KIRI: Foto Peralatan + Deskripsi / Spesifikasi -->
                        <div class="md:col-span-4 space-y-4">
                            <div>
                                <label for="edit_foto_alat" class="block text-xs font-bold text-gray-700 mb-1.5">
                                    Foto Peralatan
                                </label>
                                <label for="edit_foto_alat"
                                    class="flex flex-col items-center justify-center p-3 border-2 border-dashed border-gray-200 hover:border-[#006A4E] rounded-xl bg-[#F8FAFC] hover:bg-emerald-50/30 transition cursor-pointer text-center h-44 relative overflow-hidden group">

                                    <div id="editPreviewAlatPlaceholder"
                                        class="flex flex-col items-center justify-center space-y-1.5">
                                        <div
                                            class="w-10 h-10 rounded-xl bg-white border border-gray-200 flex items-center justify-center text-gray-400 group-hover:text-[#006A4E] transition">
                                            <i class="fa-regular fa-image text-lg"></i>
                                        </div>
                                        <span class="text-xs font-semibold text-[#006A4E]">Pilih / Ganti Foto</span>
                                        <span class="text-[10px] text-gray-400 leading-tight">
                                            JPG, PNG (Maks. 5 MB)
                                        </span>
                                    </div>

                                    <img id="edit-preview-foto-alat" src="" alt="Preview Foto Peralatan"
                                        class="hidden absolute inset-0 w-full h-full object-cover">

                                    <div id="editPreviewAlatOverlay"
                                        class="hidden absolute inset-0 bg-black/50 text-white text-xs font-semibold items-center justify-center opacity-0 group-hover:opacity-100 transition">
                                        <i class="fa-solid fa-camera mr-1.5"></i> Ganti Foto
                                    </div>
                                </label>
                                <input type="file" name="foto_alat" id="edit_foto_alat"
                                    accept="image/png, image/jpeg, image/jpg" onchange="previewEditAlat(event)"
                                    class="hidden">
                            </div>

                            <div>
                                <label for="edit_deskripsi_alat" class="block text-xs font-bold text-gray-700 mb-1.5">
                                    Deskripsi / Spesifikasi
                                </label>
                                <textarea name="deskripsi_alat" id="edit_deskripsi_alat" rows="4"
                                    class="w-full px-3.5 py-2.5 text-xs bg-[#F8FAFC] border border-gray-200 rounded-xl text-gray-800 focus:outline-none focus:border-[#006A4E] focus:bg-white transition resize-none"
                                    placeholder="Deskripsi singkat spesifikasi atau kelengkapan alat...">{{ old('form_mode') === 'edit' ? old('deskripsi_alat') : '' }}</textarea>
                            </div>
                        </div>

                        <!-- KOLOM KANAN: Detail Form + Info Box -->
                        <div class="md:col-span-8 flex flex-col justify-between space-y-4">

                            <!-- Baris 1: Nama Peralatan + Kode Alat / Aset -->
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                <div class="sm:col-span-2">
                                    <label for="edit_name_alat" class="block text-xs font-bold text-gray-700 mb-1.5">
                                        Nama Peralatan <span class="text-rose-500">*</span>
                                    </label>
                                    <input type="text" name="name_alat" id="edit_name_alat"
                                        value="{{ old('form_mode') === 'edit' ? old('name_alat') : '' }}" required
                                        class="w-full px-3.5 py-2.5 text-xs bg-[#F8FAFC] border border-gray-200 rounded-xl text-gray-800 focus:outline-none focus:border-[#006A4E] focus:bg-white transition">
                                </div>

                                <div>
                                    <label for="edit_kode_alat" class="block text-xs font-bold text-gray-700 mb-1.5">
                                        Kode Alat / Aset
                                    </label>
                                    <input type="text" name="kode_alat" id="edit_kode_alat"
                                        value="{{ old('form_mode') === 'edit' ? old('kode_alat') : '' }}" readonly
                                        class="w-full px-3.5 py-2.5 text-xs font-semibold bg-gray-100 border border-gray-200 rounded-xl text-gray-500 cursor-not-allowed focus:outline-none uppercase">
                                </div>
                            </div>

                            <!-- Baris 2: Stok Tersedia + Jumlah Unit + Status Peralatan -->
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                <div>
                                    <label for="edit_stok" class="block text-xs font-bold text-gray-700 mb-1.5">
                                        Stok Tersedia <span class="text-rose-500">*</span>
                                    </label>
                                    <input type="number" name="stok" id="edit_stok" min="0"
                                        value="{{ old('form_mode') === 'edit' ? old('stok') : '' }}" required
                                        class="w-full px-3.5 py-2.5 text-xs bg-[#F8FAFC] border border-gray-200 rounded-xl text-gray-800 focus:outline-none focus:border-[#006A4E] focus:bg-white transition">
                                </div>

                                <div>
                                    <label for="edit_jumlah" class="block text-xs font-bold text-gray-700 mb-1.5">
                                        Jumlah Unit <span class="text-rose-500">*</span>
                                    </label>
                                    <input type="number" name="jumlah" id="edit_jumlah" min="0"
                                        value="{{ old('form_mode') === 'edit' ? old('jumlah') : '' }}" required
                                        class="w-full px-3.5 py-2.5 text-xs bg-[#F8FAFC] border border-gray-200 rounded-xl text-gray-800 focus:outline-none focus:border-[#006A4E] focus:bg-white transition">
                                </div>

                                <div>
                                    <label for="edit_status_alat" class="block text-xs font-bold text-gray-700 mb-1.5">
                                        Status Peralatan <span class="text-rose-500">*</span>
                                    </label>
                                    <select name="status_alat" id="edit_status_alat" required
                                        class="w-full px-3.5 py-2.5 text-xs bg-[#F8FAFC] border border-gray-200 rounded-xl text-gray-800 focus:outline-none focus:border-[#006A4E] focus:bg-white transition">
                                        <option value="tersedia">Tersedia (Siap Pakai)</option>
                                        <option value="dipinjam">Sedang Dipinjam</option>
                                        <option value="rusak">Rusak</option>
                                        <option value="maintenance">Maintenance / Servis</option>
                                    </select>
                                </div>
                            </div>

                            <!-- Baris 3: Lokasi Penyimpanan + Nama PIC -->
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label for="edit_lokasi_penyimpanan"
                                        class="block text-xs font-bold text-gray-700 mb-1.5">
                                        Lokasi Penyimpanan <span class="text-rose-500">*</span>
                                    </label>
                                    <input type="text" name="lokasi_penyimpanan" id="edit_lokasi_penyimpanan"
                                        value="{{ old('form_mode') === 'edit' ? old('lokasi_penyimpanan') : '' }}"
                                        required placeholder="Cth: PoliBatam / Gudang SBUM"
                                        class="w-full px-3.5 py-2.5 text-xs bg-[#F8FAFC] border border-gray-200 rounded-xl text-gray-800 focus:outline-none focus:border-[#006A4E] focus:bg-white transition">
                                </div>

                                <div>
                                    <label for="edit_id_number_pic"
                                        class="block text-xs font-bold text-gray-700 mb-1.5">
                                        Nama PIC
                                    </label>
                                    <select name="id_number_pic" id="edit_id_number_pic"
                                        class="w-full px-3.5 py-2.5 text-xs bg-[#F8FAFC] border border-gray-200 rounded-xl text-gray-800 focus:outline-none focus:border-[#006A4E] focus:bg-white transition">
                                        <option value="">-- Pilih Nama PIC --</option>
                                        @forelse($pics ?? [] as $pic)
                                            <option value="{{ $pic->id_number }}" {{ (old('form_mode') === 'edit' ? old('id_number_pic') : '') == $pic->id_number ? 'selected' : '' }}>
                                                {{ $pic->nama_pic ?? $pic->nama ?? $pic->name ?? '-' }}
                                                ({{ $pic->id_number }})
                                            </option>
                                        @empty
                                            <option value="" disabled>Belum ada user dengan posisi PIC</option>
                                        @endforelse
                                    </select>
                                </div>
                            </div>

                            <!-- Baris 4: Kotak Informasi Edit -->
                            <div
                                class="flex items-start gap-3 px-4 py-3.5 rounded-xl bg-amber-50/70 border border-amber-200/80 text-amber-900 mt-2">
                                <i class="fa-solid fa-circle-info text-amber-600 text-sm mt-0.5 shrink-0"></i>
                                <p class="text-xs leading-relaxed">
                                    Perubahan pada stok, status ketersediaan, maupun PIC akan langsung diperbarui pada
                                    katalog peminjaman mobile dan web.
                                </p>
                            </div>

                        </div>
                    </div>
                </div>

                <!-- Modal Footer -->
                <div class="px-6 py-4 border-t border-gray-100 bg-white flex items-center justify-end gap-3 shrink-0">
                    <button type="button" onclick="closeModalEdit()"
                        class="px-5 py-2.5 rounded-xl border border-gray-200 bg-white hover:bg-gray-50 text-gray-700 text-xs font-semibold transition cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                        class="px-6 py-2.5 rounded-xl bg-[#006A4E] hover:bg-[#004D39] text-white text-xs font-bold shadow-sm transition flex items-center gap-2 cursor-pointer">
                        <i class="fa-solid fa-floppy-disk"></i>
                        <span>Simpan Perubahan</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openModalEdit(data) {
            const modal = document.getElementById('modalEditAlat');
            const form = document.getElementById('formEditAlat');

            form.action = data.action;
            document.getElementById('editActionUrlInput').value = data.action;
            document.getElementById('editSubtitleAlat').textContent = `${data.kode_alat} - ${data.name_alat}`;

            document.getElementById('edit_kode_alat').value = data.kode_alat ?? '';
            document.getElementById('edit_name_alat').value = data.name_alat ?? '';
            document.getElementById('edit_lokasi_penyimpanan').value = data.lokasi_penyimpanan ?? '';
            document.getElementById('edit_stok').value = data.stok ?? 0;
            document.getElementById('edit_jumlah').value = data.jumlah ?? data.stok ?? 0;
            document.getElementById('edit_id_number_pic').value = data.id_number_pic ?? '';
            document.getElementById('edit_status_alat').value = data.status_alat ?? 'tersedia';
            document.getElementById('edit_deskripsi_alat').value = data.deskripsi_alat ?? '';

            document.getElementById('edit_foto_alat').value = '';
            const previewImg = document.getElementById('edit-preview-foto-alat');
            const placeholder = document.getElementById('editPreviewAlatPlaceholder');
            const overlay = document.getElementById('editPreviewAlatOverlay');

            if (data.foto_url) {
                previewImg.src = data.foto_url;
                previewImg.classList.remove('hidden');
                placeholder.classList.add('hidden');
                overlay.classList.remove('hidden');
                overlay.classList.add('flex');
            } else {
                previewImg.src = '';
                previewImg.classList.add('hidden');
                placeholder.classList.remove('hidden');
                overlay.classList.add('hidden');
                overlay.classList.remove('flex');
            }

            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeModalEdit() {
            const modal = document.getElementById('modalEditAlat');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        function previewEditAlat(event) {
            const img = document.getElementById('edit-preview-foto-alat');
            const placeholder = document.getElementById('editPreviewAlatPlaceholder');
            const overlay = document.getElementById('editPreviewAlatOverlay');
            if (event.target.files && event.target.files[0]) {
                const reader = new FileReader();
                reader.onload = function (e) {
                    img.src = e.target.result;
                    img.classList.remove('hidden');
                    placeholder.classList.add('hidden');
                    overlay.classList.remove('hidden');
                    overlay.classList.add('flex');
                };
                reader.readAsDataURL(event.target.files[0]);
            }
        }

        function filterCards() {
            const search = document.getElementById('searchAlat').value.toLowerCase();
            const kategori = document.getElementById('filterKategori').value.toLowerCase();
            const status = document.getElementById('filterStatus').value.toLowerCase();
            const cards = document.querySelectorAll('.alat-card');

            cards.forEach(card => {
                const text = card.textContent.toLowerCase();
                const cardKategori = (card.getAttribute('data-kategori') || '').toLowerCase();
                const cardStatus = (card.getAttribute('data-status') || '').toLowerCase();

                const matchSearch = text.includes(search);
                const matchKategori = kategori === 'all' || cardKategori === kategori;
                const matchStatus = status === 'all' || cardStatus === status;

                card.style.display = (matchSearch && matchKategori && matchStatus) ? '' : 'none';
            });
        }

        function resetFilters() {
            document.getElementById('searchAlat').value = '';
            document.getElementById('filterKategori').value = 'all';
            document.getElementById('filterStatus').value = 'all';
            filterCards();
        }

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                closeModalEdit();
            }
        });

        @if($errors->any() && old('form_mode') === 'edit')
            openModalEdit({
                action: @js(old('edit_action_url')),
                kode_alat: @js(old('kode_alat')),
                name_alat: @js(old('name_alat')),
                lokasi_penyimpanan: @js(old('lokasi_penyimpanan')),
                stok: @js(old('stok')),
                jumlah: @js(old('jumlah')),
                id_number_pic: @js(old('id_number_pic')),
                status_alat: @js(old('status_alat')),
                deskripsi_alat: @js(old('deskripsi_alat')),
                foto_url: ''
            });
        @endif
    </script>

</body>

</html>