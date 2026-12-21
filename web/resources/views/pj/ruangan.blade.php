<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Peminjaman Ruangan - mySBUM</title>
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

    <!-- SIDEBAR -->
    @include('layouts.sidebar')

    <!-- MAIN WRAPPER AREA -->
    <div class="flex-grow flex flex-col min-w-0 h-full overflow-hidden">

        <!-- TOP NAVBAR / HEADER -->
        <header class="h-20 bg-white border-b border-gray-100 flex items-center justify-between px-6 md:px-10 shrink-0">
            <div class="flex items-center gap-4">
                <button type="button" class="md:hidden text-gray-500 hover:text-gray-700">
                    <i class="fa-solid fa-bars text-xl"></i>
                </button>
            </div>

            <!-- Profile User dengan Dropdown Hover -->
            @include('components.profile-dropdown')
        </header>

        <!-- MAIN CONTENT AREA -->
        <main class="p-6 md:p-10 space-y-6 flex-grow overflow-y-auto">

            <!-- Notifikasi Sukses / Error -->
            @if (session('success'))
                <div
                    class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl text-xs font-semibold flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <i class="fa-solid fa-circle-check"></i>
                        <span>{{ session('success') }}</span>
                    </div>
                    <button type="button" onclick="this.parentElement.remove()"
                        class="text-emerald-600 hover:text-emerald-800">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>
            @endif
            @if ($errors->any())
                <div class="bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded-xl text-xs font-semibold">
                    <i class="fa-solid fa-circle-exclamation mr-2"></i>{{ $errors->first() }}
                </div>
            @endif

            <!-- Breadcrumb & Header Title -->
            <div>
                <nav class="flex text-xs text-gray-400 gap-1.5 mb-2">
                    <a href="{{ route('dashboard') }}" class="hover:text-gray-600">Dashboard</a>
                    <span>&gt;</span>
                    <span class="text-[#006A4E] font-semibold">Peminjaman Ruangan</span>
                </nav>
                <h1 class="text-2xl md:text-3xl font-bold text-gray-800">Peminjaman Ruangan</h1>
                <p class="text-xs text-gray-500 mt-1">
                    Cari ruangan kelas, auditorium, laboratorium, dan aula yang tersedia untuk kegiatan akademik maupun
                    ormawa.
                </p>
            </div>

            <!-- Search & Filter Bar -->
            <div
                class="bg-white p-3.5 rounded-2xl border border-gray-100 shadow-[0_2px_12px_rgba(0,0,0,0.03)] flex flex-col md:flex-row items-center gap-2.5">

                <!-- Search Input -->
                <div class="relative w-full md:flex-1">
                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-gray-400">
                        <i class="fa-solid fa-magnifying-glass text-xs"></i>
                    </span>
                    <input type="text" id="searchRuangan"
                        placeholder="Cari ruangan, kode, atau gedung (cth: Auditorium, Lab Komputer)..."
                        class="w-full pl-9 pr-4 py-2.5 bg-[#F0F3FC] border-0 rounded-xl text-xs text-gray-700 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-[#006A4E] transition-all">
                </div>

                <!-- Filter Dropdowns -->
                <div class="flex flex-wrap sm:flex-nowrap items-center gap-2.5 w-full md:w-auto shrink-0">

                    <!-- Status -->
                    <div class="relative">
                        <select id="statusFilter"
                            class="appearance-none bg-[#F0F3FC] text-[#1E293B] font-medium text-xs py-2.5 pl-4 pr-8 rounded-xl focus:outline-none focus:ring-2 focus:ring-[#006A4E] cursor-pointer">
                            <option value="">Semua Status</option>
                            <option value="tersedia">Tersedia</option>
                            <option value="tidak_tersedia">Tidak Tersedia</option>
                        </select>
                        <div
                            class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3 text-gray-600">
                            <i class="fa-solid fa-chevron-down text-[10px]"></i>
                        </div>
                    </div>

                    <!-- Kapasitas -->
                    <div class="relative">
                        <select id="kapasitasFilter"
                            class="appearance-none bg-[#F0F3FC] text-[#1E293B] font-medium text-xs py-2.5 pl-4 pr-8 rounded-xl focus:outline-none focus:ring-2 focus:ring-[#006A4E] cursor-pointer">
                            <option value="">Kapasitas</option>
                            <option value="small">1 - 30 Orang</option>
                            <option value="medium">31 - 50 Orang</option>
                            <option value="large">&gt; 50 Orang</option>
                        </select>
                        <div
                            class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3 text-gray-600">
                            <i class="fa-solid fa-chevron-down text-[10px]"></i>
                        </div>
                    </div>

                    <!-- Gedung -->
                    <div class="relative">
                        <select id="gedungFilter"
                            class="appearance-none bg-[#F0F3FC] text-[#1E293B] font-medium text-xs py-2.5 pl-4 pr-8 rounded-xl focus:outline-none focus:ring-2 focus:ring-[#006A4E] cursor-pointer">
                            <option value="">Gedung</option>
                            <option value="utama">Gedung Utama</option>
                            <option value="gkb">Gedung Kuliah Bersama</option>
                            <option value="tf">Gedung Teaching Factory</option>
                        </select>
                        <div
                            class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3 text-gray-600">
                            <i class="fa-solid fa-chevron-down text-[10px]"></i>
                        </div>
                    </div>

                    <!-- Lantai -->
                    <div class="relative">
                        <select id="lantaiFilter"
                            class="appearance-none bg-[#F0F3FC] text-[#1E293B] font-medium text-xs py-2.5 pl-4 pr-8 rounded-xl focus:outline-none focus:ring-2 focus:ring-[#006A4E] cursor-pointer">
                            <option value="">Lantai</option>
                            <option value="1">Lantai 1</option>
                            <option value="2">Lantai 2</option>
                            <option value="3">Lantai 3</option>
                        </select>
                        <div
                            class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3 text-gray-600">
                            <i class="fa-solid fa-chevron-down text-[10px]"></i>
                        </div>
                    </div>

                </div>

            </div>

            <!-- Section Title -->
            <h2 class="text-base font-bold text-gray-800 pt-2">Daftar Ruangan</h2>

            <!-- Cards Grid (Dinamis dari Database) -->
            <div id="ruanganContainer" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @forelse ($ruangans as $ruangan)
                    @php
                        $namaRuangan = $ruangan->name_ruangan ?? $ruangan->nama_ruangan ?? 'Ruangan';
                        $kodeRuangan = $ruangan->kode_ruangan ?? ('RNG-' . str_pad((string) $ruangan->id_ruangan, 3, '0', STR_PAD_LEFT));
                        $deskripsi = $ruangan->deskripsi_ruangan ?? $ruangan->deskripsi ?? $ruangan->keterangan ?? 'Tidak ada deskripsi tambahan.';
                        $gedung = $ruangan->gedung ?? $ruangan->lokasi ?? 'Gedung Utama';
                        $lantai = $ruangan->lantai ?? '-';
                        $kapasitas = (int) ($ruangan->kapasitas ?? 0);
                        $statusRaw = strtolower($ruangan->status_ruangan ?? $ruangan->status ?? 'tersedia');
                        $picNama = $ruangan->pic_nama ?? '-';

                        $isTersedia = $statusRaw === 'tersedia' || $statusRaw === 'baik' || $statusRaw === '';

                        $badgeBg = $isTersedia
                            ? 'bg-[#DCFCE7] text-[#15803D]'
                            : 'bg-[#FEE2E2] text-[#991B1B]';
                        $dotBg = $isTersedia
                            ? 'bg-[#15803D]'
                            : 'bg-[#991B1B]';
                        $statusLabel = ucwords(str_replace('_', ' ', $ruangan->status_ruangan ?? $ruangan->status ?? 'Tersedia'));

                        $lokasiLabel = $gedung . ($lantai !== '-' && $lantai !== '' ? ' Lt. ' . $lantai : '');

                        // Penanganan kolom path_foto (longblob) - mendukung path file maupun BLOB/Base64 gambar
                        $rawFoto = $ruangan->path_foto ?? $ruangan->gambar ?? $ruangan->foto ?? null;
                        $foto = null;

                        if (!empty($rawFoto)) {
                            $rawFotoTrim = trim((string) $rawFoto);
                            if (str_starts_with($rawFotoTrim, 'data:image') || str_starts_with($rawFotoTrim, 'http')) {
                                $foto = $rawFotoTrim;
                            } elseif (preg_match('/\.(jpe?g|png|gif|webp|bmp)$/i', $rawFotoTrim) && strlen($rawFotoTrim) < 255) {
                                $foto = asset('storage/' . ltrim($rawFotoTrim, '/'));
                            } else {
                                $isBase64 = base64_decode($rawFotoTrim, true) !== false && preg_match('/^[a-zA-Z0-9\/\r\n+]*={0,2}$/', $rawFotoTrim);
                                $binary = $isBase64 ? base64_decode($rawFotoTrim, true) : $rawFoto;
                                $finfo = new \finfo(FILEINFO_MIME_TYPE);
                                $detectedMime = $finfo->buffer($binary);
                                $mime = (is_string($detectedMime) && str_starts_with($detectedMime, 'image/')) ? $detectedMime : 'image/jpeg';
                                $foto = 'data:' . $mime . ';base64,' . ($isBase64 ? preg_replace('/\s+/', '', $rawFotoTrim) : base64_encode($rawFoto));
                            }
                        }
                    @endphp

                    <div class="ruangan-card bg-white rounded-2xl border border-gray-100 p-4 shadow-[0_4px_20px_rgb(0,0,0,0.02)] flex flex-col justify-between"
                        data-status="{{ $isTersedia ? 'tersedia' : 'tidak_tersedia' }}" data-kapasitas="{{ $kapasitas }}"
                        data-gedung="{{ strtolower($gedung) }}" data-lantai="{{ strtolower((string) $lantai) }}"
                        data-search="{{ strtolower($namaRuangan . ' ' . $kodeRuangan . ' ' . $gedung . ' ' . $lantai) }}">
                        <div>
                            <div
                                class="relative rounded-xl overflow-hidden h-44 mb-3 bg-[#F3F4F6] flex items-center justify-center">
                                @if ($foto)
                                    <img src="{{ $foto }}" alt="{{ $namaRuangan }}" class="w-full h-full object-cover">
                                @else
                                    <div class="flex flex-col items-center justify-center text-gray-400 select-none">
                                        <i class="fa-solid fa-building text-4xl mb-2 text-slate-400"></i>
                                        <span class="text-xs font-medium text-slate-400">Tidak ada foto</span>
                                    </div>
                                @endif

                                <span
                                    class="absolute top-3 right-3 px-2.5 py-1 rounded-full text-[10px] font-bold {{ $badgeBg }} flex items-center gap-1">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $dotBg }}"></span> {{ $statusLabel }}
                                </span>
                                <span
                                    class="absolute bottom-3 left-3 bg-slate-900/70 text-white text-[10px] font-medium px-2.5 py-1 rounded-lg flex items-center gap-1.5 backdrop-blur-sm">
                                    <i class="fa-solid fa-building text-[10px]"></i> {{ $lokasiLabel }}
                                </span>
                            </div>
                            <h3 class="font-bold text-gray-800 text-sm">{{ $namaRuangan }}</h3>
                            <p class="text-[11px] text-[#006A4E] font-semibold mt-0.5">
                                {{ $kodeRuangan }} &bull; Kapasitas: {{ $kapasitas > 0 ? $kapasitas . ' orang' : '-' }}
                            </p>
                            <p class="text-xs text-gray-400 mt-1 line-clamp-2">{{ $deskripsi }}</p>
                        </div>
                        <div class="grid grid-cols-2 gap-2 mt-4 pt-2">
                            <button type="button"
                                onclick="openDetailModal('{{ addslashes($namaRuangan) }}', '{{ addslashes($kodeRuangan) }}', '{{ addslashes($lokasiLabel) }}', '{{ addslashes($picNama) }}', '{{ $kapasitas > 0 ? $kapasitas . ' orang' : '-' }}', '{{ addslashes($statusLabel) }}', '{{ addslashes($deskripsi) }}')"
                                class="bg-[#5B636A] hover:bg-[#4A5056] text-white text-xs font-semibold py-2 rounded-lg transition-all">
                                Detail
                            </button>

                            @if ($isTersedia)
                                <button type="button"
                                    onclick="openPinjamModal('{{ $ruangan->id_ruangan }}', '{{ addslashes($namaRuangan) }}', '{{ addslashes($kodeRuangan) }}')"
                                    class="bg-[#006A4E] hover:bg-[#004D39] text-white text-xs font-semibold py-2 rounded-lg transition-all">
                                    Pinjam Ruangan
                                </button>
                            @else
                                <button type="button" disabled
                                    class="bg-gray-200 text-gray-400 text-xs font-semibold py-2 rounded-lg cursor-not-allowed">
                                    Tidak Tersedia
                                </button>
                            @endif
                        </div>
                    </div>
                @empty
                    <div
                        class="col-span-full bg-white rounded-2xl border border-gray-100 p-10 text-center text-xs text-gray-400">
                        Belum ada data ruangan di database.
                    </div>
                @endforelse
            </div>

            <!-- Pesan kosong saat filter tidak ditemukan -->
            <div id="emptyRuanganState"
                class="hidden bg-white rounded-2xl border border-gray-100 p-10 text-center text-xs text-gray-400">
                Tidak ada ruangan yang sesuai dengan pencarian atau filter.
            </div>

            <!-- Footer -->
            <div
                class="bg-white rounded-2xl border border-gray-100 p-4 shadow-[0_4px_20px_rgb(0,0,0,0.02)] flex items-center justify-between">
                <p id="ruanganCountText" class="text-xs text-gray-400">
                    Menampilkan {{ $ruangans->count() }} dari {{ $ruangans->count() }} ruangan
                </p>
            </div>

        </main>
    </div>

    <!-- MODAL DETAIL RUANGAN -->
    <div id="detailModal"
        class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 backdrop-blur-[1px] p-4">
        <div class="bg-white w-full max-w-md rounded-2xl shadow-xl border border-gray-100 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                <h3 id="detailNama" class="font-bold text-gray-800 text-sm">Detail Ruangan</h3>
                <button type="button" onclick="closeDetailModal()" class="text-gray-400 hover:text-gray-600">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
            <div class="p-6 space-y-2.5 text-xs text-gray-600">
                <div class="grid grid-cols-3 gap-2">
                    <span class="text-gray-400">Kode Ruangan</span>
                    <span id="detailKode" class="col-span-2 font-semibold text-gray-800"></span>
                </div>
                <div class="grid grid-cols-3 gap-2">
                    <span class="text-gray-400">Lokasi</span>
                    <span id="detailLokasi" class="col-span-2 font-semibold text-gray-800"></span>
                </div>
                <div class="grid grid-cols-3 gap-2">
                    <span class="text-gray-400">PIC Ruangan</span>
                    <span id="detailPic" class="col-span-2 font-semibold text-gray-800"></span>
                </div>
                <div class="grid grid-cols-3 gap-2">
                    <span class="text-gray-400">Kapasitas</span>
                    <span id="detailKapasitas" class="col-span-2 font-semibold text-gray-800"></span>
                </div>
                <div class="grid grid-cols-3 gap-2">
                    <span class="text-gray-400">Status</span>
                    <span id="detailStatus" class="col-span-2 font-semibold text-gray-800"></span>
                </div>
                <div class="pt-2 border-t border-gray-100">
                    <p class="text-gray-400 mb-1">Deskripsi</p>
                    <p id="detailDeskripsi" class="text-gray-700 leading-relaxed"></p>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL FORM PINJAM RUANGAN -->
    <div id="pinjamModal"
        class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-[2px] p-4">
        <div class="bg-white w-full max-w-lg rounded-2xl shadow-2xl border border-gray-100 overflow-hidden">
            <!-- Header Modal -->
            <div class="px-6 py-4 bg-emerald-50/60 border-b border-emerald-100 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-[#006A4E] text-white flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-door-open text-sm"></i>
                    </div>
                    <div>
                        <h3 class="font-bold text-gray-800 text-sm">Form Peminjaman Ruangan</h3>
                        <p id="pinjamSubtitle" class="text-[11px] font-medium text-[#006A4E]"></p>
                    </div>
                </div>
                <button type="button" onclick="closePinjamModal()"
                    class="w-8 h-8 rounded-lg flex items-center justify-center text-gray-400 hover:text-gray-600 hover:bg-white/80 transition">
                    <i class="fa-solid fa-xmark text-sm"></i>
                </button>
            </div>

            <!-- Form Body -->
            <form action="{{ route('ruangan.pj.pinjam') }}" method="POST" class="p-6 space-y-4 text-xs">
                @csrf
                <input type="hidden" name="id_ruangan" id="pinjamIdRuangan">

                <!-- Nama Kegiatan -->
                <div>
                    <label class="block font-semibold text-gray-700 mb-1.5">
                        Nama Kegiatan <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="name_kegiatan" required
                        placeholder="Contoh: Rapat / Seminar / Kegiatan Ormawa"
                        class="w-full rounded-xl bg-gray-50 border border-gray-200 px-3.5 py-2.5 text-gray-800 placeholder-gray-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#006A4E]/30 focus:border-[#006A4E] transition">
                </div>

                <!-- Tanggal -->
                <div>
                    <label class="block font-semibold text-gray-700 mb-1.5">
                        Tanggal <span class="text-red-500">*</span>
                    </label>
                    <input type="date" name="hari_tanggal" required
                        class="w-full rounded-xl bg-gray-50 border border-gray-200 px-3.5 py-2.5 text-gray-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#006A4E]/30 focus:border-[#006A4E] transition">
                </div>

                <!-- Jam Mulai & Jam Selesai -->
                <div class="grid grid-cols-2 gap-3.5">
                    <div>
                        <label class="block font-semibold text-gray-700 mb-1.5">
                            Jam Mulai <span class="text-red-500">*</span>
                        </label>
                        <input type="time" name="jam_mulai" required
                            class="w-full rounded-xl bg-gray-50 border border-gray-200 px-3.5 py-2.5 text-gray-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#006A4E]/30 focus:border-[#006A4E] transition">
                    </div>
                    <div>
                        <label class="block font-semibold text-gray-700 mb-1.5">
                            Jam Selesai <span class="text-red-500">*</span>
                        </label>
                        <input type="time" name="jam_selesai" required
                            class="w-full rounded-xl bg-gray-50 border border-gray-200 px-3.5 py-2.5 text-gray-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#006A4E]/30 focus:border-[#006A4E] transition">
                    </div>
                </div>

                <!-- Keterangan -->
                <div>
                    <label class="block font-semibold text-gray-700 mb-1.5">Keterangan</label>
                    <textarea name="keterangan" rows="2"
                        placeholder="Tambahkan catatan kebutuhan ruangan atau jumlah peserta (opsional)..."
                        class="w-full rounded-xl bg-gray-50 border border-gray-200 px-3.5 py-2 text-gray-800 placeholder-gray-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#006A4E]/30 focus:border-[#006A4E] transition resize-none"></textarea>
                </div>

                <!-- Tombol Aksi -->
                <div class="grid grid-cols-2 gap-3 pt-2 border-t border-gray-100">
                    <button type="button" onclick="closePinjamModal()"
                        class="w-full py-2.5 rounded-xl border border-gray-200 text-gray-600 hover:bg-gray-50 font-semibold transition">
                        Batal
                    </button>
                    <button type="submit"
                        class="w-full py-2.5 rounded-xl bg-[#006A4E] hover:bg-[#004D39] text-white font-semibold shadow-sm transition flex items-center justify-center gap-2">
                        <i class="fa-solid fa-paper-plane text-[11px]"></i>
                        <span>Ajukan Peminjaman</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openDetailModal(nama, kode, lokasi, pic, kapasitas, status, deskripsi) {
            document.getElementById('detailNama').textContent = nama;
            document.getElementById('detailKode').textContent = ': ' + kode;
            document.getElementById('detailLokasi').textContent = ': ' + lokasi;
            document.getElementById('detailPic').textContent = ': ' + pic;
            document.getElementById('detailKapasitas').textContent = ': ' + kapasitas;
            document.getElementById('detailStatus').textContent = ': ' + status;
            document.getElementById('detailDeskripsi').textContent = deskripsi;

            const modal = document.getElementById('detailModal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeDetailModal() {
            const modal = document.getElementById('detailModal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        function openPinjamModal(idRuangan, nama, kode) {
            document.getElementById('pinjamIdRuangan').value = idRuangan;
            document.getElementById('pinjamSubtitle').textContent = `${nama} (${kode})`;

            const modal = document.getElementById('pinjamModal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closePinjamModal() {
            const modal = document.getElementById('pinjamModal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        document.addEventListener('DOMContentLoaded', () => {
            const searchInput = document.getElementById('searchRuangan');
            const statusFilter = document.getElementById('statusFilter');
            const kapasitasFilter = document.getElementById('kapasitasFilter');
            const gedungFilter = document.getElementById('gedungFilter');
            const lantaiFilter = document.getElementById('lantaiFilter');
            const cards = document.querySelectorAll('.ruangan-card');
            const emptyState = document.getElementById('emptyRuanganState');
            const countText = document.getElementById('ruanganCountText');

            document.getElementById('detailModal')?.addEventListener('click', (e) => {
                if (e.target.id === 'detailModal') closeDetailModal();
            });
            document.getElementById('pinjamModal')?.addEventListener('click', (e) => {
                if (e.target.id === 'pinjamModal') closePinjamModal();
            });

            function filterRuangan() {
                const keyword = searchInput.value.toLowerCase().trim();
                const status = statusFilter.value.toLowerCase();
                const kapasitasVal = kapasitasFilter.value;
                const gedung = gedungFilter.value.toLowerCase();
                const lantai = lantaiFilter.value.toLowerCase();
                let visibleCount = 0;

                cards.forEach(card => {
                    const matchSearch = keyword === '' || (card.dataset.search || '').includes(keyword);
                    const matchStatus = status === '' || card.dataset.status === status;
                    const matchGedung = gedung === '' || (card.dataset.gedung || '').includes(gedung);
                    const matchLantai = lantai === '' || (card.dataset.lantai || '').includes(lantai);

                    const cap = parseInt(card.dataset.kapasitas || '0', 10);
                    let matchKapasitas = true;
                    if (kapasitasVal === 'small') matchKapasitas = cap >= 1 && cap <= 30;
                    else if (kapasitasVal === 'medium') matchKapasitas = cap >= 31 && cap <= 50;
                    else if (kapasitasVal === 'large') matchKapasitas = cap > 50;

                    const isVisible = matchSearch && matchStatus && matchKapasitas && matchGedung && matchLantai;
                    card.classList.toggle('hidden', !isVisible);
                    if (isVisible) visibleCount++;
                });

                emptyState?.classList.toggle('hidden', cards.length === 0 || visibleCount > 0);
                if (countText) {
                    countText.textContent = `Menampilkan ${visibleCount} dari ${cards.length} ruangan`;
                }
            }

            searchInput?.addEventListener('input', filterRuangan);
            statusFilter?.addEventListener('change', filterRuangan);
            kapasitasFilter?.addEventListener('change', filterRuangan);
            gedungFilter?.addEventListener('change', filterRuangan);
            lantaiFilter?.addEventListener('change', filterRuangan);
        });
    </script>

</body>

</html>