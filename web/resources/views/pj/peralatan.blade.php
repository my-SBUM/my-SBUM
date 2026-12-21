<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Peminjaman Peralatan - mySBUM</title>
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
                    class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl text-xs font-semibold flex items-center gap-2">
                    <i class="fa-solid fa-circle-check"></i>
                    <span>{{ session('success') }}</span>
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
                    <span class="text-[#006A4E] font-semibold">Peminjaman Peralatan</span>
                </nav>
                <h1 class="text-2xl md:text-3xl font-bold text-gray-800">Peminjaman Peralatan</h1>
                <p class="text-xs text-gray-500 mt-1">
                    Katalog peminjaman perlengkapan multimedia, audio-visual, perangkat IoT, dan inventaris pendukung
                    kegiatan akademik serta kemahasiswaan.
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
                    <input type="text" id="searchAlat" placeholder="Cari peralatan, kode, atau lokasi penyimpanan..."
                        class="w-full pl-9 pr-4 py-2.5 bg-[#F0F3FC] border-0 rounded-xl text-xs text-gray-700 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-[#006A4E] transition-all">
                </div>

                <!-- Filter Dropdowns -->
                <div class="flex items-center gap-2.5 w-full md:w-auto shrink-0">
                    <!-- Status -->
                    <div class="relative">
                        <select id="statusFilter"
                            class="appearance-none bg-[#F0F3FC] text-[#1E293B] font-medium text-xs py-2.5 pl-4 pr-8 rounded-xl focus:outline-none focus:ring-2 focus:ring-[#006A4E] cursor-pointer">
                            <option value="">Semua Status</option>
                            <option value="tersedia">Tersedia</option>
                            <option value="dipinjam">Tidak Tersedia</option>
                            <option value="maintenance">Maintenance</option>
                        </select>
                        <div
                            class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3 text-gray-600">
                            <i class="fa-solid fa-chevron-down text-[10px]"></i>
                        </div>
                    </div>

                    <!-- Jenis Alat -->
                    <div class="relative">
                        <select id="jenisFilter"
                            class="appearance-none bg-[#F0F3FC] text-[#1E293B] font-medium text-xs py-2.5 pl-4 pr-8 rounded-xl focus:outline-none focus:ring-2 focus:ring-[#006A4E] cursor-pointer">
                            <option value="">Semua Jenis</option>
                            <option value="audio">Audio Visual</option>
                            <option value="multimedia">Multimedia</option>
                            <option value="iot">Perangkat IoT</option>
                            <option value="komputer">Komputer / Laptop</option>
                        </select>
                        <div
                            class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3 text-gray-600">
                            <i class="fa-solid fa-chevron-down text-[10px]"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Section Title -->
            <h2 class="text-base font-bold text-gray-800 pt-2">Daftar Peralatan</h2>

            <!-- Cards Grid (Dinamis dari Database) -->
            <div id="alatContainer" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @forelse ($alats as $alat)
                    @php
                        $namaAlat = $alat->name_alat ?? 'Peralatan';
                        $kodeAlat = $alat->kode_alat ?? ('ALT-' . str_pad((string) $alat->id_alat, 3, '0', STR_PAD_LEFT));
                        $deskripsi = $alat->deskripsi_alat ?? $alat->deskripsi ?? $alat->keterangan ?? 'Tidak ada deskripsi tambahan.';
                        $lokasi = $alat->lokasi_penyimpanan ?? $alat->lokasi ?? 'Gudang SBUM';
                        $jenisRaw = strtolower($alat->jenis_alat ?? $alat->kategori ?? '');
                        $statusRaw = strtolower($alat->status_alat ?? $alat->status ?? 'tersedia');
                        $stok = $alat->stok ?? $alat->jumlah_unit ?? 0;
                        $picNama = $alat->pic_nama ?? '-';

                        $isTersedia = $statusRaw === 'tersedia' || $statusRaw === 'baik' || $statusRaw === '';
                        $bisaDipinjam = $isTersedia && (int) $stok > 0;

                        $badgeBg = $bisaDipinjam
                            ? 'bg-[#DCFCE7] text-[#15803D]'
                            : (str_contains($statusRaw, 'maintenance') || str_contains($statusRaw, 'rusak')
                                ? 'bg-red-100 text-red-700'
                                : 'bg-amber-100 text-amber-700');
                        $dotBg = $bisaDipinjam
                            ? 'bg-[#15803D]'
                            : (str_contains($statusRaw, 'maintenance') || str_contains($statusRaw, 'rusak')
                                ? 'bg-red-600'
                                : 'bg-amber-600');
                        $statusLabel = ucwords(str_replace('_', ' ', $alat->status_alat ?? $alat->status ?? ($stok > 0 ? 'Tersedia' : 'Tidak Tersedia')));

                        // Penanganan kolom path_foto (longblob) - mendukung path file maupun BLOB/Base64 gambar
                        $rawFoto = $alat->path_foto ?? $alat->gambar ?? $alat->foto ?? null;
                        $foto = null;

                        if (!empty($rawFoto)) {
                            $rawFotoTrim = trim((string) $rawFoto);
                            if (str_starts_with($rawFotoTrim, 'data:image') || str_starts_with($rawFotoTrim, 'http')) {
                                $foto = $rawFotoTrim;
                            } elseif (preg_match('/\.(jpe?g|png|gif|webp|bmp)$/i', $rawFotoTrim) && strlen($rawFotoTrim) < 255) {
                                // Jika isinya berupa string path file (misal: alats/mouse.jpg)
                                $foto = asset('storage/' . ltrim($rawFotoTrim, '/'));
                            } else {
                                // Jika isinya berupa biner gambar (longblob) atau base64
                                $isBase64 = base64_decode($rawFotoTrim, true) !== false && preg_match('/^[a-zA-Z0-9\/\r\n+]*={0,2}$/', $rawFotoTrim);
                                $foto = 'data:image/jpeg;base64,' . ($isBase64 ? $rawFotoTrim : base64_encode($rawFoto));
                            }
                        }
                    @endphp

                    <div class="alat-card bg-white rounded-2xl border border-gray-100 p-4 shadow-[0_4px_20px_rgb(0,0,0,0.02)] flex flex-col justify-between"
                        data-status="{{ $bisaDipinjam ? 'tersedia' : (str_contains($statusRaw, 'maintenance') ? 'maintenance' : 'dipinjam') }}"
                        data-jenis="{{ $jenisRaw }}"
                        data-search="{{ strtolower($namaAlat . ' ' . $kodeAlat . ' ' . $lokasi . ' ' . $jenisRaw) }}">
                        <div>
                            <div
                                class="relative rounded-xl overflow-hidden h-44 mb-3 bg-[#F3F4F6] flex items-center justify-center">
                                @if ($foto)
                                    <img src="{{ $foto }}" alt="{{ $namaAlat }}" class="w-full h-full object-cover">
                                @else
                                    <div class="flex flex-col items-center justify-center text-gray-400 select-none">
                                        <i class="fa-solid fa-toolbox text-4xl mb-2 text-slate-400"></i>
                                        <span class="text-xs font-medium text-slate-400">Tidak ada foto</span>
                                    </div>
                                @endif

                                <span
                                    class="absolute top-3 right-3 px-2.5 py-1 rounded-full text-[10px] font-bold {{ $badgeBg }} flex items-center gap-1">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $dotBg }}"></span> {{ $statusLabel }}
                                </span>
                                <span
                                    class="absolute bottom-3 left-3 bg-slate-900/70 text-white text-[10px] font-medium px-2.5 py-1 rounded-lg flex items-center gap-1.5 backdrop-blur-sm">
                                    <i class="fa-solid fa-box text-[10px]"></i> {{ $lokasi }}
                                </span>
                            </div>
                            <h3 class="font-bold text-gray-800 text-sm">{{ $namaAlat }}</h3>
                            <p class="text-[11px] text-[#006A4E] font-semibold mt-0.5">{{ $kodeAlat }} &bull; Stok:
                                {{ $stok }}
                            </p>
                            <p class="text-xs text-gray-400 mt-1 line-clamp-2">{{ $deskripsi }}</p>
                        </div>
                        <div class="grid grid-cols-2 gap-2 mt-4 pt-2">
                            <button type="button"
                                onclick="openDetailModal('{{ addslashes($namaAlat) }}', '{{ addslashes($kodeAlat) }}', '{{ addslashes($lokasi) }}', '{{ addslashes($picNama) }}', '{{ $stok }}', '{{ addslashes($statusLabel) }}', '{{ addslashes($deskripsi) }}')"
                                class="bg-[#5B636A] hover:bg-[#4A5056] text-white text-xs font-semibold py-2 rounded-lg transition-all">
                                Detail
                            </button>

                            @if ($bisaDipinjam)
                                <button type="button"
                                    onclick="openPinjamModal('{{ $alat->id_alat }}', '{{ addslashes($namaAlat) }}', '{{ addslashes($kodeAlat) }}', '{{ $stok }}')"
                                    class="bg-[#006A4E] hover:bg-[#004D39] text-white text-xs font-semibold py-2 rounded-lg transition-all">
                                    Pinjam Alat
                                </button>
                            @else
                                <button type="button" disabled
                                    class="bg-gray-200 text-gray-400 text-xs font-semibold py-2 rounded-lg cursor-not-allowed">
                                    Stok Habis
                                </button>
                            @endif
                        </div>
                    </div>
                @empty
                    <div
                        class="col-span-full bg-white rounded-2xl border border-gray-100 p-10 text-center text-xs text-gray-400">
                        Belum ada data peralatan di database.
                    </div>
                @endforelse
            </div>

            <!-- Pesan kosong saat filter tidak ditemukan -->
            <div id="emptyAlatState"
                class="hidden bg-white rounded-2xl border border-gray-100 p-10 text-center text-xs text-gray-400">
                Tidak ada peralatan yang sesuai dengan pencarian atau filter.
            </div>

            <!-- Footer -->
            <div
                class="bg-white rounded-2xl border border-gray-100 p-4 shadow-[0_4px_20px_rgb(0,0,0,0.02)] flex items-center justify-between">
                <p id="alatCountText" class="text-xs text-gray-400">
                    Menampilkan {{ $alats->count() }} dari {{ $alats->count() }} peralatan
                </p>
            </div>

        </main>
    </div>

    <!-- MODAL DETAIL ALAT -->
    <div id="detailModal"
        class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 backdrop-blur-[1px] p-4">
        <div class="bg-white w-full max-w-md rounded-2xl shadow-xl border border-gray-100 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                <h3 id="detailNama" class="font-bold text-gray-800 text-sm">Detail Peralatan</h3>
                <button type="button" onclick="closeDetailModal()" class="text-gray-400 hover:text-gray-600">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
            <div class="p-6 space-y-2.5 text-xs text-gray-600">
                <div class="grid grid-cols-3 gap-2">
                    <span class="text-gray-400">Kode Alat</span>
                    <span id="detailKode" class="col-span-2 font-semibold text-gray-800"></span>
                </div>
                <div class="grid grid-cols-3 gap-2">
                    <span class="text-gray-400">Lokasi</span>
                    <span id="detailLokasi" class="col-span-2 font-semibold text-gray-800"></span>
                </div>
                <div class="grid grid-cols-3 gap-2">
                    <span class="text-gray-400">PIC Alat</span>
                    <span id="detailPic" class="col-span-2 font-semibold text-gray-800"></span>
                </div>
                <div class="grid grid-cols-3 gap-2">
                    <span class="text-gray-400">Stok</span>
                    <span id="detailStok" class="col-span-2 font-semibold text-gray-800"></span>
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

    <!-- MODAL FORM PINJAM ALAT -->
    <div id="pinjamModal"
        class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-[2px] p-4">
        <div class="bg-white w-full max-w-lg rounded-2xl shadow-2xl border border-gray-100 overflow-hidden">
            <!-- Header Modal -->
            <div class="px-6 py-4 bg-emerald-50/60 border-b border-emerald-100 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-[#006A4E] text-white flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-box-open text-sm"></i>
                    </div>
                    <div>
                        <h3 class="font-bold text-gray-800 text-sm">Form Peminjaman Alat</h3>
                        <p id="pinjamSubtitle" class="text-[11px] font-medium text-[#006A4E]"></p>
                    </div>
                </div>
                <button type="button" onclick="closePinjamModal()"
                    class="w-8 h-8 rounded-lg flex items-center justify-center text-gray-400 hover:text-gray-600 hover:bg-white/80 transition">
                    <i class="fa-solid fa-xmark text-sm"></i>
                </button>
            </div>

            <!-- Form Body -->
            <form action="{{ route('peralatan.pj.pinjam') }}" method="POST" class="p-6 space-y-4 text-xs">
                @csrf
                <input type="hidden" name="id_alat" id="pinjamIdAlat">

                <!-- Nama Kegiatan -->
                <div>
                    <label class="block font-semibold text-gray-700 mb-1.5">
                        Nama Kegiatan <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="name_kegiatan" required
                        placeholder="Contoh: Rapat / Praktikum / Kegiatan Ormawa"
                        class="w-full rounded-xl bg-gray-50 border border-gray-200 px-3.5 py-2.5 text-gray-800 placeholder-gray-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#006A4E]/30 focus:border-[#006A4E] transition">
                </div>

                <!-- Tanggal & Jumlah -->
                <div class="grid grid-cols-2 gap-3.5">
                    <div>
                        <label class="block font-semibold text-gray-700 mb-1.5">
                            Tanggal <span class="text-red-500">*</span>
                        </label>
                        <input type="date" name="hari_tanggal" required
                            class="w-full rounded-xl bg-gray-50 border border-gray-200 px-3.5 py-2.5 text-gray-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#006A4E]/30 focus:border-[#006A4E] transition">
                    </div>
                    <div>
                        <label class="block font-semibold text-gray-700 mb-1.5">Jumlah Unit</label>
                        <input type="number" name="jumlah" id="pinjamJumlah" value="1" min="1"
                            class="w-full rounded-xl bg-gray-50 border border-gray-200 px-3.5 py-2.5 text-gray-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#006A4E]/30 focus:border-[#006A4E] transition">
                    </div>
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
                        placeholder="Tambahkan catatan kebutuhan alat atau lokasi pemakaian (opsional)..."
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
        function openDetailModal(nama, kode, lokasi, pic, stok, status, deskripsi) {
            document.getElementById('detailNama').textContent = nama;
            document.getElementById('detailKode').textContent = ': ' + kode;
            document.getElementById('detailLokasi').textContent = ': ' + lokasi;
            document.getElementById('detailPic').textContent = ': ' + pic;
            document.getElementById('detailStok').textContent = ': ' + stok + ' unit';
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

        function openPinjamModal(idAlat, nama, kode, stok) {
            if (parseInt(stok) <= 0) return;

            document.getElementById('pinjamIdAlat').value = idAlat;
            document.getElementById('pinjamSubtitle').textContent = `${nama} (${kode})`;
            const inputJumlah = document.getElementById('pinjamJumlah');
            inputJumlah.value = 1;
            inputJumlah.max = stok;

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
            const searchInput = document.getElementById('searchAlat');
            const statusFilter = document.getElementById('statusFilter');
            const jenisFilter = document.getElementById('jenisFilter');
            const cards = document.querySelectorAll('.alat-card');
            const emptyState = document.getElementById('emptyAlatState');
            const countText = document.getElementById('alatCountText');

            document.getElementById('detailModal')?.addEventListener('click', (e) => {
                if (e.target.id === 'detailModal') closeDetailModal();
            });
            document.getElementById('pinjamModal')?.addEventListener('click', (e) => {
                if (e.target.id === 'pinjamModal') closePinjamModal();
            });

            function filterAlat() {
                const keyword = searchInput.value.toLowerCase().trim();
                const status = statusFilter.value.toLowerCase();
                const jenis = jenisFilter.value.toLowerCase();
                let visibleCount = 0;

                cards.forEach(card => {
                    const matchSearch = keyword === '' || (card.dataset.search || '').includes(keyword);
                    const matchStatus = status === '' || card.dataset.status === status;
                    const matchJenis = jenis === '' || (card.dataset.jenis || '').includes(jenis);
                    const isVisible = matchSearch && matchStatus && matchJenis;

                    card.classList.toggle('hidden', !isVisible);
                    if (isVisible) visibleCount++;
                });

                emptyState?.classList.toggle('hidden', cards.length === 0 || visibleCount > 0);
                if (countText) {
                    countText.textContent = `Menampilkan ${visibleCount} dari ${cards.length} peralatan`;
                }
            }

            searchInput?.addEventListener('input', filterAlat);
            statusFilter?.addEventListener('change', filterAlat);
            jenisFilter?.addEventListener('change', filterAlat);
        });
    </script>

</body>

</html>