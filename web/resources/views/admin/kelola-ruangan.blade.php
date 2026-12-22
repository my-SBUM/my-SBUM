<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Ruangan - Admin SBUM</title>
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

    @include('layouts.sidebar')

    <div class="flex-grow flex flex-col min-w-0 h-full overflow-hidden">

        <header class="h-20 bg-white border-b border-gray-100 flex items-center justify-between px-6 md:px-10 shrink-0">
            <div class="flex items-center gap-4">
                <button class="md:hidden text-gray-500 hover:text-gray-700">
                    <i class="fa-solid fa-bars text-xl"></i>
                </button>
            </div>
            @include('components.profile-dropdown')
        </header>

        <main class="p-6 md:p-10 space-y-6 flex-grow overflow-y-auto">

            <!-- Header Title & Tombol Tambah -->
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
                <div>
                    <nav class="flex text-xs text-gray-400 gap-1.5 mb-2">
                        <a href="{{ route('admin.dashboard') }}" class="hover:text-gray-600">Dashboard</a>
                        <span>&gt;</span>
                        <span class="text-[#006A4E] font-semibold">Ruangan</span>
                    </nav>
                    <h1 class="text-2xl md:text-3xl font-bold text-gray-800">Kelola Ruangan</h1>
                    <p class="text-xs text-gray-500 mt-1">
                        Daftar, atur ketersediaan, kapasitas, dan status operasional seluruh ruangan kampus.
                    </p>
                </div>

                <button type="button" onclick="openModalTambah()"
                    class="inline-flex items-center justify-center gap-2 bg-[#006A4E] hover:bg-[#004D39] active:scale-[0.99] text-white text-xs font-bold px-5 py-3 rounded-xl shadow-sm transition-all cursor-pointer shrink-0">
                    <i class="fa-solid fa-plus"></i>
                    <span>Tambah Ruangan</span>
                </button>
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

            <!-- Overview Status Cards -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div
                    class="bg-white p-5 rounded-2xl border border-gray-100 shadow-[0_2px_10px_rgba(0,0,0,0.02)] flex items-center justify-between">
                    <div>
                        <span class="text-[10px] font-bold text-gray-400 tracking-wider uppercase">SIAP DIGUNAKAN</span>
                        <div class="flex items-baseline gap-2 mt-2">
                            <span class="text-3xl font-bold text-gray-800">
                                {{ isset($ruangans) ? $ruangans->where('status_ruangan', 'tersedia')->count() : 0 }}
                            </span>
                            <span class="text-xs text-gray-400 font-medium">Unit</span>
                            <span
                                class="px-2.5 py-0.5 bg-emerald-100 text-emerald-700 text-[10px] font-bold rounded-full">Siap
                                Pakai</span>
                        </div>
                    </div>
                    <div
                        class="w-10 h-10 rounded-xl bg-emerald-100 text-emerald-600 flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-check text-sm"></i>
                    </div>
                </div>

                <div
                    class="bg-white p-5 rounded-2xl border border-gray-100 shadow-[0_2px_10px_rgba(0,0,0,0.02)] flex items-center justify-between">
                    <div>
                        <span class="text-[10px] font-bold text-gray-400 tracking-wider uppercase">TOTAL RUANGAN</span>
                        <div class="flex items-baseline gap-2 mt-2">
                            <span class="text-3xl font-bold text-gray-800">
                                {{ isset($ruangans) ? $ruangans->count() : 0 }}
                            </span>
                            <span class="text-xs text-gray-400 font-medium">Unit</span>
                            <span
                                class="px-2.5 py-0.5 bg-indigo-100 text-indigo-700 text-[10px] font-bold rounded-full">Terdaftar</span>
                        </div>
                    </div>
                    <div
                        class="w-10 h-10 rounded-xl bg-indigo-100 text-indigo-600 flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-building text-sm"></i>
                    </div>
                </div>

                <div
                    class="bg-white p-5 rounded-2xl border border-gray-100 shadow-[0_2px_10px_rgba(0,0,0,0.02)] flex items-center justify-between">
                    <div>
                        <span class="text-[10px] font-bold text-gray-400 tracking-wider uppercase">TIDAK TERSEDIA</span>
                        <div class="flex items-baseline gap-2 mt-2">
                            <span class="text-3xl font-bold text-gray-800">
                                {{ isset($ruangans) ? $ruangans->where('status_ruangan', '!=', 'tersedia')->count() : 0 }}
                            </span>
                            <span class="text-xs text-gray-400 font-medium">Unit</span>
                            <span
                                class="px-2.5 py-0.5 bg-rose-100 text-rose-700 text-[10px] font-bold rounded-full">Maintenance</span>
                        </div>
                    </div>
                    <div
                        class="w-10 h-10 rounded-xl bg-rose-100 text-rose-600 flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-wrench text-sm"></i>
                    </div>
                </div>
            </div>

            <!-- Search Bar & Filter -->
            <div
                class="flex flex-col sm:flex-row items-center justify-between gap-3 bg-white p-2 rounded-2xl border border-gray-100 shadow-[0_2px_10px_rgba(0,0,0,0.02)]">
                <div class="relative w-full sm:flex-grow">
                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-gray-400">
                        <i class="fa-solid fa-magnifying-glass text-xs"></i>
                    </span>
                    <input type="text" id="searchRuangan" onkeyup="filterCards()"
                        placeholder="Cari nama ruangan, gedung, kode, PIC, atau fasilitas..."
                        class="w-full pl-9 pr-4 py-2 bg-transparent text-xs text-gray-700 placeholder-gray-400 focus:outline-none">
                </div>

                <div class="relative w-full sm:w-48 shrink-0">
                    <select id="filterStatus" onchange="filterCards()"
                        class="w-full appearance-none bg-[#F8FAFC] border border-gray-100 text-gray-600 text-xs font-semibold py-2 pl-3 pr-8 rounded-xl focus:outline-none cursor-pointer">
                        <option value="all">Semua Status</option>
                        <option value="tersedia">Tersedia</option>
                        <option value="tidak_tersedia">Tidak Tersedia</option>
                    </select>
                    <i class="fa-solid fa-chevron-down absolute right-3 top-2.5 text-gray-400 text-[10px]"></i>
                </div>
            </div>

            <!-- KATALOG CARD RUANGAN OTOMATIS -->
            <div id="ruanganGrid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @forelse($ruangans ?? [] as $ruangan)
                    @php
                        $daftarFasilitas = is_array($ruangan->fasilitas) ? $ruangan->fasilitas : [];
                        $fotoDataUri = !empty($ruangan->path_foto)
                            ? 'data:image/jpeg;base64,' . base64_encode($ruangan->path_foto)
                            : '';

                        // Ambil nama gedung murni dari lokasi_teks sebagai fallback terakhir
                        $gedungDariLokasi = !empty($ruangan->lokasi_teks)
                            ? trim(preg_replace('/\s*Lt\.?\s*\d+.*$/i', '', $ruangan->lokasi_teks))
                            : '';

                        $namaGedungMurni = $ruangan->nama_gedung_asli
                            ?? $ruangan->name_gedung
                            ?? $ruangan->gedung?->name_gedung
                            ?? $gedungDariLokasi;

                        $editPayload = [
                            'action' => route('kelola.ruangan.update', $ruangan->id_ruangan),
                            'kode_ruangan' => $ruangan->kode_ruangan,
                            'name_ruangan' => $ruangan->name_ruangan,
                            'nama_gedung' => $namaGedungMurni,
                            'nomor_lantai' => $ruangan->nomor_lantai
                                ?? $ruangan->lantai?->nomor_lantai
                                ?? $ruangan->lantai
                                ?? '',
                            'kapasitas' => $ruangan->kapasitas,
                            'id_number' => (string) ($ruangan->id_number ?? ($ruangan->id_number_pic ?? '')),
                            'status_ruangan' => $ruangan->status_ruangan,
                            'fasilitas' => $daftarFasilitas,
                            'deskripsi_ruangan' => $ruangan->deskripsi_teks ?? ($ruangan->deskripsi_ruangan ?? ''),
                            'foto_url' => $fotoDataUri,
                        ];
                    @endphp

                    <div data-status="{{ $ruangan->status_ruangan }}" onclick="openModalEdit(@js($editPayload))"
                        class="ruangan-card bg-white rounded-2xl border border-gray-100 hover:border-[#006A4E]/40 overflow-hidden shadow-[0_2px_12px_rgba(0,0,0,0.02)] hover:shadow-md transition-all flex flex-col justify-between cursor-pointer group">
                        <div>
                            <div class="relative h-44 w-full bg-gray-100">
                                @if(!empty($ruangan->path_foto))
                                    <img src="{{ $fotoDataUri }}" alt="{{ $ruangan->name_ruangan }}"
                                        class="w-full h-full object-cover group-hover:scale-[1.02] transition-transform duration-300">
                                @else
                                    <div
                                        class="w-full h-full flex flex-col items-center justify-center bg-emerald-50/60 text-[#006A4E]/40">
                                        <i class="fa-regular fa-building text-4xl mb-1"></i>
                                        <span class="text-[10px] font-medium">Tidak ada foto</span>
                                    </div>
                                @endif

                                @if($ruangan->status_ruangan === 'tersedia')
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

                                <span
                                    class="absolute bottom-3 left-3 bg-black/60 backdrop-blur-sm text-white text-[10px] font-medium px-2.5 py-1 rounded-lg flex items-center gap-1.5">
                                    <i class="fa-solid fa-building text-[9px]"></i>
                                    {{ $namaGedungMurni }}{{ !empty($ruangan->nomor_lantai) ? ' Lt. ' . $ruangan->nomor_lantai : '' }}
                                </span>

                                <span
                                    class="absolute bottom-3 right-3 bg-white/90 text-gray-800 text-[10px] font-bold px-2 py-0.5 rounded shadow-sm">
                                    {{ $ruangan->kode_ruangan }}
                                </span>
                            </div>

                            <div class="p-5 space-y-3">
                                <div>
                                    <h3
                                        class="font-bold text-gray-800 text-sm group-hover:text-[#006A4E] transition-colors">
                                        {{ $ruangan->name_ruangan }}
                                    </h3>
                                    <p class="text-[11px] text-gray-400 mt-0.5 line-clamp-2">
                                        {{ !empty($ruangan->deskripsi_teks) ? $ruangan->deskripsi_teks : 'Tidak ada deskripsi ruangan.' }}
                                    </p>
                                </div>

                                <div class="space-y-1 text-[11px] text-gray-500">
                                    <p class="flex items-center gap-2">
                                        <i class="fa-regular fa-user text-gray-400 w-3.5"></i>
                                        PIC: <strong class="text-gray-700">{{ $ruangan->id_number_pic ?? $ruangan->id_number ?? '-' }}</strong>
                                    </p>
                                    <p class="flex items-center gap-2">
                                        <i class="fa-solid fa-users text-gray-400 w-3.5"></i>
                                        Kapasitas: <strong class="text-gray-700">{{ $ruangan->kapasitas }} orang</strong>
                                    </p>
                                </div>

                                @if(count($daftarFasilitas) > 0)
                                    <div class="flex flex-wrap gap-1.5 pt-1">
                                        @foreach($daftarFasilitas as $item)
                                            <span
                                                class="px-2 py-0.5 bg-emerald-50 text-emerald-700 text-[10px] font-semibold rounded">
                                                {{ $item }}
                                            </span>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        </div>

                        <!-- Tombol Aksi Edit & Hapus -->
                        <div class="p-5 pt-0 flex items-center gap-2">
                            <button type="button" onclick="event.stopPropagation(); openModalEdit(@js($editPayload))"
                                class="flex-grow bg-[#006A4E] hover:bg-[#004D39] text-white text-xs font-bold py-2.5 rounded-xl transition-all shadow-sm cursor-pointer flex items-center justify-center gap-1.5">
                                <i class="fa-regular fa-pen-to-square"></i>
                                <span>Edit Ruangan</span>
                            </button>

                            <button type="button" title="Hapus Ruangan"
                                onclick="event.stopPropagation(); openModalHapus(@js(route('kelola.ruangan.destroy', $ruangan->id_ruangan)), @js($ruangan->name_ruangan), @js($ruangan->kode_ruangan))"
                                class="px-3.5 py-2.5 bg-rose-50 hover:bg-rose-600 text-rose-600 hover:text-white border border-rose-200 hover:border-rose-600 text-xs font-bold rounded-xl transition-all cursor-pointer flex items-center justify-center gap-1.5 shrink-0">
                                <i class="fa-regular fa-trash-can"></i>
                                <span>Hapus</span>
                            </button>
                        </div>
                    </div>
                @empty
                    <div class="col-span-full bg-white rounded-2xl border border-dashed border-gray-200 p-12 text-center">
                        <div
                            class="w-14 h-14 rounded-2xl bg-[#006A4E]/10 text-[#006A4E] flex items-center justify-center mx-auto mb-3">
                            <i class="fa-regular fa-building text-2xl"></i>
                        </div>
                        <h3 class="text-sm font-bold text-gray-800">Belum Ada Data Ruangan</h3>
                        <p class="text-xs text-gray-400 max-w-sm mx-auto mt-1 mb-5">
                            Data ruangan masih kosong. Klik tombol "Tambah Ruangan" untuk menambahkan ruangan pertama ke
                            dalam sistem.
                        </p>
                    </div>
                @endforelse
            </div>

        </main>
    </div>

    <!-- ===================================================================== -->
    <!-- MODAL FORM TAMBAH RUANGAN                                             -->
    <!-- ===================================================================== -->
    <div id="modalTambahRuangan"
        class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4"
        onclick="if (event.target === this) closeModalTambah()">
        <div
            class="bg-white w-full max-w-4xl max-h-[92vh] flex flex-col rounded-2xl shadow-2xl border border-gray-100 overflow-hidden">

            <!-- Modal Header -->
            <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between bg-[#F8FAFC] shrink-0">
                <div class="flex items-center gap-3">
                    <div
                        class="w-9 h-9 rounded-xl bg-emerald-100 text-[#006A4E] flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-building text-sm"></i>
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-gray-800 leading-tight">Tambah Data Ruangan</h3>
                        <p class="text-[11px] text-gray-400">Lengkapi detail dan fasilitas ruangan kampus</p>
                    </div>
                </div>
                <button type="button" onclick="closeModalTambah()"
                    class="w-8 h-8 rounded-lg text-gray-400 hover:text-gray-600 hover:bg-gray-100 flex items-center justify-center transition cursor-pointer">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <!-- Modal Form Body -->
            <form action="{{ route('kelola.ruangan.store') }}" method="POST" enctype="multipart/form-data"
                class="flex flex-col flex-grow overflow-hidden">
                @csrf
                <input type="hidden" name="form_mode" value="create">

                <div class="p-6 overflow-y-auto space-y-4">
                    <div class="grid grid-cols-1 md:grid-cols-12 gap-5 items-stretch">

                        <!-- Kolom Kiri (4 Kolom): Upload & Preview Foto Ruangan -->
                        <div class="md:col-span-4 flex flex-col">
                            <label for="foto_ruangan" class="block text-xs font-semibold text-gray-700 mb-1.5">
                                Foto Ruangan
                            </label>
                            <label for="foto_ruangan"
                                class="flex-grow flex flex-col items-center justify-center p-4 border-2 border-dashed border-gray-200 hover:border-[#006A4E] rounded-xl bg-[#F8FAFC] hover:bg-emerald-50/30 transition cursor-pointer text-center min-h-[210px] relative overflow-hidden group">

                                <div id="previewRuanganPlaceholder"
                                    class="flex flex-col items-center justify-center space-y-2">
                                    <div
                                        class="w-11 h-11 rounded-xl bg-white border border-gray-200 flex items-center justify-center text-gray-400 group-hover:text-[#006A4E] transition">
                                        <i class="fa-regular fa-image text-xl"></i>
                                    </div>
                                    <span class="text-xs font-semibold text-[#006A4E]">Pilih Foto Ruangan</span>
                                    <span class="text-[10px] text-gray-400 leading-tight">
                                        Format JPG, PNG<br>(Maks. 5 MB)
                                    </span>
                                </div>

                                <img id="preview-foto" src="" alt="Preview"
                                    class="hidden absolute inset-0 w-full h-full object-cover">

                                <div id="previewRuanganOverlay"
                                    class="hidden absolute inset-0 bg-black/50 text-white text-xs font-semibold items-center justify-center opacity-0 group-hover:opacity-100 transition">
                                    <i class="fa-solid fa-camera mr-1.5"></i> Ganti Foto
                                </div>
                            </label>
                            <input type="file" name="foto_ruangan" id="foto_ruangan"
                                accept="image/png, image/jpeg, image/jpg" onchange="previewRuangan(event)"
                                class="hidden">
                        </div>

                        <!-- Kolom Kanan (8 Kolom): Input Detail Ruangan -->
                        <div class="md:col-span-8 space-y-3.5">

                            <!-- Baris 1: Kode + Nama Ruangan -->
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
                                <div>
                                    <label for="kode_ruangan"
                                        class="flex items-center justify-between text-xs font-semibold text-gray-700 mb-1">
                                        <span>Kode Ruangan</span>
                                        <span class="text-[10px] font-medium text-gray-400 flex items-center gap-1">
                                        </span>
                                    </label>
                                    <input type="text" name="kode_ruangan" id="kode_ruangan"
                                        value="{{ $autoKodeRuangan ?? 'RNG-001' }}" readonly
                                        class="w-full px-3.5 py-2 text-xs font-semibold bg-gray-100 border border-gray-200 rounded-xl text-gray-500 cursor-not-allowed focus:outline-none uppercase">
                                </div>

                                <div class="sm:col-span-2">
                                    <label for="name_ruangan" class="block text-xs font-semibold text-gray-700 mb-1">
                                        Nama Ruangan <span class="text-rose-500">*</span>
                                    </label>
                                    <input type="text" name="name_ruangan" id="name_ruangan"
                                        value="{{ old('form_mode') === 'create' ? old('name_ruangan') : '' }}" required
                                        placeholder="Cth: Auditorium Graha Widya"
                                        class="w-full px-3.5 py-2 text-xs bg-[#F8FAFC] border border-gray-200 rounded-xl text-gray-800 focus:outline-none focus:border-[#006A4E] focus:bg-white transition">
                                </div>
                            </div>

                            <!-- Baris 2: Gedung + Lantai + Kapasitas -->
                            <div class="grid grid-cols-1 sm:grid-cols-4 gap-3.5">
                                <div class="sm:col-span-2">
                                    <label for="nama_gedung" class="block text-xs font-semibold text-gray-700 mb-1">
                                        Gedung <span class="text-rose-500">*</span>
                                    </label>
                                    <input type="text" name="nama_gedung" id="nama_gedung"
                                        value="{{ old('form_mode') === 'create' ? old('nama_gedung') : '' }}" required
                                        placeholder="Cth: Gedung Utama"
                                        class="w-full px-3.5 py-2 text-xs bg-[#F8FAFC] border border-gray-200 rounded-xl text-gray-800 focus:outline-none focus:border-[#006A4E] focus:bg-white transition">
                                </div>

                                <div>
                                    <label for="nomor_lantai" class="block text-xs font-semibold text-gray-700 mb-1">
                                        Lantai <span class="text-rose-500">*</span>
                                    </label>
                                    <input type="number" name="nomor_lantai" id="nomor_lantai" min="1"
                                        value="{{ old('form_mode') === 'create' ? old('nomor_lantai') : '' }}" required
                                        placeholder="2"
                                        class="w-full px-3.5 py-2 text-xs bg-[#F8FAFC] border border-gray-200 rounded-xl text-gray-800 focus:outline-none focus:border-[#006A4E] focus:bg-white transition">
                                </div>

                                <div>
                                    <label for="kapasitas" class="block text-xs font-semibold text-gray-700 mb-1">
                                        Kapasitas <span class="text-rose-500">*</span>
                                    </label>
                                    <input type="number" name="kapasitas" id="kapasitas" min="1"
                                        value="{{ old('form_mode') === 'create' ? old('kapasitas') : '' }}" required
                                        placeholder="40"
                                        class="w-full px-3.5 py-2 text-xs bg-[#F8FAFC] border border-gray-200 rounded-xl text-gray-800 focus:outline-none focus:border-[#006A4E] focus:bg-white transition">
                                </div>
                            </div>

                            <!-- Baris 3: Nama PIC + Status -->
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                <div>
                                    <label for="id_number" class="block text-xs font-semibold text-gray-700 mb-1">
                                        Nama PIC <span class="text-rose-500">*</span>
                                    </label>
                                    <select name="id_number" id="id_number" required
                                        class="w-full px-3.5 py-2 text-xs bg-[#F8FAFC] border border-gray-200 rounded-xl text-gray-800 focus:outline-none focus:border-[#006A4E] focus:bg-white transition">
                                        <option value="" disabled {{ (old('form_mode') === 'create' && old('id_number')) ? '' : 'selected' }}>
                                            -- Pilih Nama PIC --
                                        </option>
                                        @forelse($pics ?? [] as $pic)
                                            <option value="{{ $pic->id_number }}" {{ (old('form_mode') === 'create' ? old('id_number') : '') == $pic->id_number ? 'selected' : '' }}>
                                                {{ $pic->nama_pic ?? $pic->nama ?? $pic->name ?? '-' }}
                                                ({{ $pic->id_number }})
                                            </option>
                                        @empty
                                            <option value="" disabled>Belum ada user dengan posisi PIC</option>
                                        @endforelse
                                    </select>
                                </div>

                                <div>
                                    <label for="status_ruangan" class="block text-xs font-semibold text-gray-700 mb-1">
                                        Status <span class="text-rose-500">*</span>
                                    </label>
                                    <select name="status_ruangan" id="status_ruangan" required
                                        class="w-full px-3.5 py-2 text-xs bg-[#F8FAFC] border border-gray-200 rounded-xl text-gray-800 focus:outline-none focus:border-[#006A4E] focus:bg-white transition">
                                        <option value="" disabled {{ (old('form_mode') === 'create' && old('status_ruangan')) ? '' : 'selected' }}>
                                            -- Pilih Status --
                                        </option>
                                        <option value="tersedia" {{ (old('form_mode') === 'create' ? old('status_ruangan') : '') == 'tersedia' ? 'selected' : '' }}>
                                            Tersedia (Siap Pakai)
                                        </option>
                                        <option value="tidak_tersedia" {{ (old('form_mode') === 'create' ? old('status_ruangan') : '') == 'tidak_tersedia' ? 'selected' : '' }}>
                                            Tidak Tersedia
                                        </option>
                                    </select>
                                </div>
                            </div>

                            <!-- Baris 4: Fasilitas Tersedia -->
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1.5">Fasilitas
                                    Tersedia</label>
                                <div class="flex flex-wrap items-center gap-1.5">
                                    @foreach (['AC', 'Proyektor', 'Papan Tulis', 'Meja Kursi', 'Sound System', 'Wi-Fi'] as $fasilitas)
                                        <label
                                            class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-[#F8FAFC] border border-gray-200 rounded-lg text-[11px] text-gray-700 cursor-pointer hover:bg-emerald-50 hover:border-emerald-200 transition">
                                            <input type="checkbox" name="fasilitas[]" value="{{ $fasilitas }}"
                                                class="rounded text-[#006A4E] focus:ring-0">
                                            <span>{{ $fasilitas }}</span>
                                        </label>
                                    @endforeach

                                    <label
                                        class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-emerald-50/70 border border-emerald-200 rounded-lg text-[11px] font-semibold text-[#006A4E] cursor-pointer hover:bg-emerald-100/70 transition">
                                        <input type="checkbox" id="checkFasilitasLainnya"
                                            onchange="toggleFasilitasLainnya()"
                                            class="rounded text-[#006A4E] focus:ring-0">
                                        <span>+ Lainnya</span>
                                    </label>
                                </div>

                                <div id="boxFasilitasLainnya" class="hidden mt-2">
                                    <input type="text" name="fasilitas_lainnya" id="inputFasilitasLainnya"
                                        class="w-full px-3.5 py-2 bg-emerald-50/30 border border-[#006A4E]/40 rounded-xl text-xs text-gray-800 focus:outline-none focus:border-[#006A4E]"
                                        placeholder="Ketik fasilitas tambahan (pisahkan dengan koma, cth: Smart TV, Mic Wireless)">
                                </div>
                            </div>

                            <!-- Baris 5: Deskripsi Ruangan -->
                            <div>
                                <label for="deskripsi_ruangan"
                                    class="block text-xs font-semibold text-gray-700 mb-1">Deskripsi Ruangan</label>
                                <textarea name="deskripsi_ruangan" id="deskripsi_ruangan" rows="2"
                                    class="w-full px-3.5 py-2 text-xs bg-[#F8FAFC] border border-gray-200 rounded-xl text-gray-800 focus:outline-none focus:border-[#006A4E] focus:bg-white transition resize-none"
                                    placeholder="Deskripsi singkat fungsi atau spesifikasi ruangan...">{{ old('form_mode') === 'create' ? old('deskripsi_ruangan') : '' }}</textarea>
                            </div>

                        </div>
                    </div>
                </div>

                <!-- Modal Footer -->
                <div
                    class="px-6 py-3.5 border-t border-gray-100 bg-[#F8FAFC] flex items-center justify-end gap-2.5 shrink-0">
                    <button type="button" onclick="closeModalTambah()"
                        class="px-4 py-2 rounded-xl border border-gray-200 bg-white hover:bg-gray-50 text-gray-700 text-xs font-semibold transition cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                        class="px-5 py-2 rounded-xl bg-[#006A4E] hover:bg-[#004D39] text-white text-xs font-bold shadow-sm transition flex items-center gap-1.5 cursor-pointer">
                        <i class="fa-solid fa-floppy-disk"></i>
                        <span>Simpan Ruangan</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ===================================================================== -->
    <!-- MODAL FORM EDIT / UPDATE RUANGAN (POP-UP PRE-FILLED)                  -->
    <!-- ===================================================================== -->
    <div id="modalEditRuangan"
        class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4"
        onclick="if (event.target === this) closeModalEdit()">
        <div
            class="bg-white w-full max-w-4xl max-h-[92vh] flex flex-col rounded-2xl shadow-2xl border border-gray-100 overflow-hidden">

            <!-- Modal Header -->
            <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between bg-[#F8FAFC] shrink-0">
                <div class="flex items-center gap-3">
                    <div
                        class="w-9 h-9 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-pen-to-square text-sm"></i>
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-gray-800 leading-tight">Edit Data Ruangan</h3>
                        <p class="text-[11px] text-gray-400">
                            Perbarui informasi ruangan: <span id="editSubtitleRuangan"
                                class="font-semibold text-[#006A4E]">-</span>
                        </p>
                    </div>
                </div>
                <button type="button" onclick="closeModalEdit()"
                    class="w-8 h-8 rounded-lg text-gray-400 hover:text-gray-600 hover:bg-gray-100 flex items-center justify-center transition cursor-pointer">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <!-- Modal Form Body -->
            <form id="formEditRuangan" action="{{ old('form_mode') === 'edit' ? old('edit_action_url') : '' }}"
                method="POST" enctype="multipart/form-data" class="flex flex-col flex-grow overflow-hidden">
                @csrf
                @method('PUT')
                <input type="hidden" name="form_mode" value="edit">
                <input type="hidden" id="editActionUrlInput" name="edit_action_url"
                    value="{{ old('form_mode') === 'edit' ? old('edit_action_url') : '' }}">

                <div class="p-6 overflow-y-auto space-y-4">
                    <div class="grid grid-cols-1 md:grid-cols-12 gap-5 items-stretch">

                        <!-- Kolom Kiri (4 Kolom): Upload & Preview Foto Ruangan -->
                        <div class="md:col-span-4 flex flex-col">
                            <label for="edit_foto_ruangan" class="block text-xs font-semibold text-gray-700 mb-1.5">
                                Foto Ruangan
                            </label>
                            <label for="edit_foto_ruangan"
                                class="flex-grow flex flex-col items-center justify-center p-4 border-2 border-dashed border-gray-200 hover:border-[#006A4E] rounded-xl bg-[#F8FAFC] hover:bg-emerald-50/30 transition cursor-pointer text-center min-h-[210px] relative overflow-hidden group">

                                <div id="editPreviewRuanganPlaceholder"
                                    class="flex flex-col items-center justify-center space-y-2">
                                    <div
                                        class="w-11 h-11 rounded-xl bg-white border border-gray-200 flex items-center justify-center text-gray-400 group-hover:text-[#006A4E] transition">
                                        <i class="fa-regular fa-image text-xl"></i>
                                    </div>
                                    <span class="text-xs font-semibold text-[#006A4E]">Ganti Foto Ruangan</span>
                                    <span class="text-[10px] text-gray-400 leading-tight">
                                        Format JPG, PNG (Maks. 5 MB)<br>Kosongkan jika tetap pakai foto lama
                                    </span>
                                </div>

                                <img id="edit-preview-foto" src="" alt="Preview Foto Ruangan"
                                    class="hidden absolute inset-0 w-full h-full object-cover">

                                <div id="editPreviewRuanganOverlay"
                                    class="hidden absolute inset-0 bg-black/50 text-white text-xs font-semibold items-center justify-center opacity-0 group-hover:opacity-100 transition">
                                    <i class="fa-solid fa-camera mr-1.5"></i> Ganti Foto
                                </div>
                            </label>
                            <input type="file" name="foto_ruangan" id="edit_foto_ruangan"
                                accept="image/png, image/jpeg, image/jpg" onchange="previewEditRuangan(event)"
                                class="hidden">
                        </div>

                        <!-- Kolom Kanan (8 Kolom): Input Detail Ruangan -->
                        <div class="md:col-span-8 space-y-3.5">

                            <!-- Baris 1: Kode + Nama Ruangan -->
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
                                <div>
                                    <label for="edit_kode_ruangan"
                                        class="flex items-center justify-between text-xs font-semibold text-gray-700 mb-1">
                                        <span>Kode Ruangan</span>
                                        <span class="text-[10px] font-medium text-gray-400 flex items-center gap-1">
                                        </span>
                                    </label>
                                    <input type="text" name="kode_ruangan" id="edit_kode_ruangan"
                                        value="{{ old('form_mode') === 'edit' ? old('kode_ruangan') : '' }}" readonly
                                        class="w-full px-3.5 py-2 text-xs font-semibold bg-gray-100 border border-gray-200 rounded-xl text-gray-500 cursor-not-allowed focus:outline-none uppercase">
                                </div>

                                <div class="sm:col-span-2">
                                    <label for="edit_name_ruangan"
                                        class="block text-xs font-semibold text-gray-700 mb-1">
                                        Nama Ruangan <span class="text-rose-500">*</span>
                                    </label>
                                    <input type="text" name="name_ruangan" id="edit_name_ruangan"
                                        value="{{ old('form_mode') === 'edit' ? old('name_ruangan') : '' }}" required
                                        class="w-full px-3.5 py-2 text-xs bg-[#F8FAFC] border border-gray-200 rounded-xl text-gray-800 focus:outline-none focus:border-[#006A4E] focus:bg-white transition">
                                </div>
                            </div>

                            <!-- Baris 2: Gedung + Lantai + Kapasitas -->
                            <div class="grid grid-cols-1 sm:grid-cols-4 gap-3.5">
                                <div class="sm:col-span-2">
                                    <label for="edit_nama_gedung"
                                        class="block text-xs font-semibold text-gray-700 mb-1">
                                        Gedung <span class="text-rose-500">*</span>
                                    </label>
                                    <input type="text" name="nama_gedung" id="edit_nama_gedung"
                                        value="{{ old('form_mode') === 'edit' ? old('nama_gedung') : '' }}" required
                                        class="w-full px-3.5 py-2 text-xs bg-[#F8FAFC] border border-gray-200 rounded-xl text-gray-800 focus:outline-none focus:border-[#006A4E] focus:bg-white transition">
                                </div>

                                <div>
                                    <label for="edit_nomor_lantai"
                                        class="block text-xs font-semibold text-gray-700 mb-1">
                                        Lantai <span class="text-rose-500">*</span>
                                    </label>
                                    <input type="number" name="nomor_lantai" id="edit_nomor_lantai" min="1"
                                        value="{{ old('form_mode') === 'edit' ? old('nomor_lantai') : '' }}" required
                                        class="w-full px-3.5 py-2 text-xs bg-[#F8FAFC] border border-gray-200 rounded-xl text-gray-800 focus:outline-none focus:border-[#006A4E] focus:bg-white transition">
                                </div>

                                <div>
                                    <label for="edit_kapasitas" class="block text-xs font-semibold text-gray-700 mb-1">
                                        Kapasitas <span class="text-rose-500">*</span>
                                    </label>
                                    <input type="number" name="kapasitas" id="edit_kapasitas" min="1"
                                        value="{{ old('form_mode') === 'edit' ? old('kapasitas') : '' }}" required
                                        class="w-full px-3.5 py-2 text-xs bg-[#F8FAFC] border border-gray-200 rounded-xl text-gray-800 focus:outline-none focus:border-[#006A4E] focus:bg-white transition">
                                </div>
                            </div>

                            <!-- Baris 3: Nama PIC + Status -->
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                <div>
                                    <label for="edit_id_number" class="block text-xs font-semibold text-gray-700 mb-1">
                                        Nama PIC <span class="text-rose-500">*</span>
                                    </label>
                                    <select name="id_number" id="edit_id_number" required
                                        class="w-full px-3.5 py-2 text-xs bg-[#F8FAFC] border border-gray-200 rounded-xl text-gray-800 focus:outline-none focus:border-[#006A4E] focus:bg-white transition">
                                        <option value="" disabled>-- Pilih Nama PIC --</option>
                                        @forelse($pics ?? [] as $pic)
                                            <option value="{{ $pic->id_number }}" {{ (old('form_mode') === 'edit' ? old('id_number') : '') == $pic->id_number ? 'selected' : '' }}>
                                                {{ $pic->nama_pic ?? $pic->nama ?? $pic->name ?? '-' }}
                                                ({{ $pic->id_number }})
                                            </option>
                                        @empty
                                            <option value="" disabled>Belum ada user dengan posisi PIC</option>
                                        @endforelse
                                    </select>
                                </div>

                                <div>
                                    <label for="edit_status_ruangan"
                                        class="block text-xs font-semibold text-gray-700 mb-1">
                                        Status <span class="text-rose-500">*</span>
                                    </label>
                                    <select name="status_ruangan" id="edit_status_ruangan" required
                                        class="w-full px-3.5 py-2 text-xs bg-[#F8FAFC] border border-gray-200 rounded-xl text-gray-800 focus:outline-none focus:border-[#006A4E] focus:bg-white transition">
                                        <option value="tersedia" {{ (old('form_mode') === 'edit' ? old('status_ruangan') : '') == 'tersedia' ? 'selected' : '' }}>
                                            Tersedia (Siap Pakai)
                                        </option>
                                        <option value="tidak_tersedia" {{ (old('form_mode') === 'edit' ? old('status_ruangan') : '') == 'tidak_tersedia' ? 'selected' : '' }}>
                                            Tidak Tersedia
                                        </option>
                                    </select>
                                </div>
                            </div>

                            <!-- Baris 4: Fasilitas Tersedia -->
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1.5">Fasilitas
                                    Tersedia</label>
                                <div class="flex flex-wrap items-center gap-1.5">
                                    @foreach (['AC', 'Proyektor', 'Papan Tulis', 'Meja Kursi', 'Sound System', 'Wi-Fi'] as $fasilitas)
                                        <label
                                            class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-[#F8FAFC] border border-gray-200 rounded-lg text-[11px] text-gray-700 cursor-pointer hover:bg-emerald-50 hover:border-emerald-200 transition">
                                            <input type="checkbox" name="fasilitas[]" value="{{ $fasilitas }}"
                                                class="edit-fasilitas-checkbox rounded text-[#006A4E] focus:ring-0">
                                            <span>{{ $fasilitas }}</span>
                                        </label>
                                    @endforeach

                                    <label
                                        class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-emerald-50/70 border border-emerald-200 rounded-lg text-[11px] font-semibold text-[#006A4E] cursor-pointer hover:bg-emerald-100/70 transition">
                                        <input type="checkbox" id="editCheckFasilitasLainnya"
                                            onchange="toggleEditFasilitasLainnya()"
                                            class="rounded text-[#006A4E] focus:ring-0">
                                        <span>+ Lainnya</span>
                                    </label>
                                </div>

                                <div id="editBoxFasilitasLainnya" class="hidden mt-2">
                                    <input type="text" name="fasilitas_lainnya" id="editInputFasilitasLainnya"
                                        class="w-full px-3.5 py-2 bg-emerald-50/30 border border-[#006A4E]/40 rounded-xl text-xs text-gray-800 focus:outline-none focus:border-[#006A4E]"
                                        placeholder="Ketik fasilitas tambahan (pisahkan dengan koma, cth: Smart TV, Mic Wireless)">
                                </div>
                            </div>

                            <!-- Baris 5: Deskripsi Ruangan -->
                            <div>
                                <label for="edit_deskripsi_ruangan"
                                    class="block text-xs font-semibold text-gray-700 mb-1">Deskripsi Ruangan</label>
                                <textarea name="deskripsi_ruangan" id="edit_deskripsi_ruangan" rows="2"
                                    class="w-full px-3.5 py-2 text-xs bg-[#F8FAFC] border border-gray-200 rounded-xl text-gray-800 focus:outline-none focus:border-[#006A4E] focus:bg-white transition resize-none"
                                    placeholder="Deskripsi singkat fungsi atau spesifikasi ruangan...">{{ old('form_mode') === 'edit' ? old('deskripsi_ruangan') : '' }}</textarea>
                            </div>

                        </div>
                    </div>

                    <!-- Kotak Informasi Edit -->
                    <div
                        class="flex items-start sm:items-center gap-3 px-4 py-3 rounded-xl bg-amber-50/80 border border-amber-200/80 text-amber-900">
                        <i class="fa-solid fa-circle-info text-amber-600 text-sm mt-0.5 sm:mt-0 shrink-0"></i>
                        <p class="text-xs leading-relaxed">
                            Perubahan kapasitas, fasilitas, status ketersediaan, maupun PIC akan langsung diperbarui
                            pada
                            katalog peminjaman mobile dan web.
                        </p>
                    </div>
                </div>

                <!-- Modal Footer -->
                <div
                    class="px-6 py-3.5 border-t border-gray-100 bg-[#F8FAFC] flex items-center justify-end gap-2.5 shrink-0">
                    <button type="button" onclick="closeModalEdit()"
                        class="px-4 py-2 rounded-xl border border-gray-200 bg-white hover:bg-gray-50 text-gray-700 text-xs font-semibold transition cursor-pointer">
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

    <!-- MODAL KONFIRMASI HAPUS RUANGAN -->
    <div id="modalHapusRuangan"
        class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4"
        onclick="if (event.target === this) closeModalHapus()">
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
                <button type="button" onclick="closeModalHapus()"
                    class="w-8 h-8 rounded-lg text-gray-400 hover:text-gray-600 hover:bg-gray-100 flex items-center justify-center transition cursor-pointer">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <!-- Body -->
            <div class="p-6 space-y-3">
                <p class="text-xs text-gray-600 leading-relaxed">
                    Apakah Anda yakin ingin menghapus data ruangan berikut secara permanen?
                </p>
                <div class="p-3.5 rounded-xl bg-rose-50/70 border border-rose-100 text-xs space-y-1">
                    <p class="font-bold text-gray-800" id="hapusNamaRuangan">-</p>
                    <p class="text-[11px] text-gray-500">
                        Kode Ruangan: <span id="hapusKodeRuangan" class="font-semibold text-rose-600">-</span>
                    </p>
                </div>
            </div>

            <!-- Footer -->
            <form id="formHapusRuangan" method="POST" action=""
                class="px-6 py-3.5 border-t border-gray-100 bg-[#F8FAFC] flex items-center justify-end gap-2.5">
                @csrf
                @method('DELETE')
                <button type="button" onclick="closeModalHapus()"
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
        function openModalTambah() {
            const modal = document.getElementById('modalTambahRuangan');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeModalTambah() {
            const modal = document.getElementById('modalTambahRuangan');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        function openModalEdit(data) {
            const modal = document.getElementById('modalEditRuangan');
            const form = document.getElementById('formEditRuangan');

            form.action = data.action;
            document.getElementById('editActionUrlInput').value = data.action;
            document.getElementById('editSubtitleRuangan').textContent = `${data.kode_ruangan} - ${data.name_ruangan}`;

            // Isi otomatis seluruh field dengan data sebelumnya
            document.getElementById('edit_kode_ruangan').value = data.kode_ruangan ?? '';
            document.getElementById('edit_name_ruangan').value = data.name_ruangan ?? '';
            document.getElementById('edit_nama_gedung').value = data.nama_gedung ?? '';
            document.getElementById('edit_nomor_lantai').value = data.nomor_lantai ?? '';
            document.getElementById('edit_kapasitas').value = data.kapasitas ?? '';
            document.getElementById('edit_id_number').value = data.id_number ?? '';
            document.getElementById('edit_status_ruangan').value = data.status_ruangan ?? 'tersedia';
            document.getElementById('edit_deskripsi_ruangan').value = data.deskripsi_ruangan ?? '';

            // Isi otomatis checkbox fasilitas & fasilitas tambahan lainnya
            const fasilitasList = Array.isArray(data.fasilitas) ? data.fasilitas : [];
            const standarFasilitas = ['AC', 'Proyektor', 'Papan Tulis', 'Meja Kursi', 'Sound System', 'Wi-Fi'];
            const checkboxes = document.querySelectorAll('.edit-fasilitas-checkbox');

            checkboxes.forEach(cb => {
                cb.checked = fasilitasList.includes(cb.value);
            });

            const fasilitasTambahan = fasilitasList.filter(item => !standarFasilitas.includes(item));
            const checkLainnya = document.getElementById('editCheckFasilitasLainnya');
            const boxLainnya = document.getElementById('editBoxFasilitasLainnya');
            const inputLainnya = document.getElementById('editInputFasilitasLainnya');

            if (fasilitasTambahan.length > 0) {
                checkLainnya.checked = true;
                boxLainnya.classList.remove('hidden');
                inputLainnya.value = fasilitasTambahan.join(', ');
            } else {
                checkLainnya.checked = false;
                boxLainnya.classList.add('hidden');
                inputLainnya.value = '';
            }

            // Reset input file & tampilkan foto lama jika ada
            document.getElementById('edit_foto_ruangan').value = '';
            const previewImg = document.getElementById('edit-preview-foto');
            const placeholder = document.getElementById('editPreviewRuanganPlaceholder');
            const overlay = document.getElementById('editPreviewRuanganOverlay');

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
            const modal = document.getElementById('modalEditRuangan');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        function openModalHapus(actionUrl, namaRuangan, kodeRuangan) {
            const modal = document.getElementById('modalHapusRuangan');
            const form = document.getElementById('formHapusRuangan');
            const namaEl = document.getElementById('hapusNamaRuangan');
            const kodeEl = document.getElementById('hapusKodeRuangan');

            form.action = actionUrl;
            namaEl.textContent = namaRuangan;
            kodeEl.textContent = kodeRuangan;

            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeModalHapus() {
            const modal = document.getElementById('modalHapusRuangan');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        function toggleFasilitasLainnya() {
            const checkbox = document.getElementById('checkFasilitasLainnya');
            const box = document.getElementById('boxFasilitasLainnya');
            const input = document.getElementById('inputFasilitasLainnya');
            if (checkbox.checked) {
                box.classList.remove('hidden');
                input.focus();
            } else {
                box.classList.add('hidden');
                input.value = '';
            }
        }

        function toggleEditFasilitasLainnya() {
            const checkbox = document.getElementById('editCheckFasilitasLainnya');
            const box = document.getElementById('editBoxFasilitasLainnya');
            const input = document.getElementById('editInputFasilitasLainnya');
            if (checkbox.checked) {
                box.classList.remove('hidden');
                input.focus();
            } else {
                box.classList.add('hidden');
                input.value = '';
            }
        }

        function previewRuangan(event) {
            const img = document.getElementById('preview-foto');
            const placeholder = document.getElementById('previewRuanganPlaceholder');
            if (event.target.files && event.target.files[0]) {
                const reader = new FileReader();
                reader.onload = function (e) {
                    img.src = e.target.result;
                    img.classList.remove('hidden');
                    placeholder.classList.add('hidden');
                };
                reader.readAsDataURL(event.target.files[0]);
            }
        }

        function previewEditRuangan(event) {
            const img = document.getElementById('edit-preview-foto');
            const placeholder = document.getElementById('editPreviewRuanganPlaceholder');
            if (event.target.files && event.target.files[0]) {
                const reader = new FileReader();
                reader.onload = function (e) {
                    img.src = e.target.result;
                    img.classList.remove('hidden');
                    placeholder.classList.add('hidden');
                };
                reader.readAsDataURL(event.target.files[0]);
            }
        }

        function filterCards() {
            const search = document.getElementById('searchRuangan').value.toLowerCase();
            const status = document.getElementById('filterStatus').value;
            const cards = document.querySelectorAll('.ruangan-card');
            cards.forEach(card => {
                const text = card.textContent.toLowerCase();
                const cardStatus = card.getAttribute('data-status');
                card.style.display = (text.includes(search) && (status === 'all' || cardStatus === status)) ? '' : 'none';
            });
        }

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                closeModalHapus();
                closeModalEdit();
                closeModalTambah();
            }
        });

        @if($errors->any())
            @if(old('form_mode') === 'edit')
                openModalEdit({
                    action: @js(old('edit_action_url')),
                    kode_ruangan: @js(old('kode_ruangan')),
                    name_ruangan: @js(old('name_ruangan')),
                    nama_gedung: @js(old('nama_gedung')),
                    nomor_lantai: @js(old('nomor_lantai')),
                    kapasitas: @js(old('kapasitas')),
                    id_number: @js(old('id_number')),
                    status_ruangan: @js(old('status_ruangan')),
                    fasilitas: @js(old('fasilitas', [])),
                    deskripsi_ruangan: @js(old('deskripsi_ruangan')),
                    foto_url: ''
                });
            @else
                openModalTambah();
            @endif
        @endif
    </script>

</body>

</html>