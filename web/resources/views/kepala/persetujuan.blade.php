<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Persetujuan Peminjaman - Kepala SBUM</title>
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

    <!-- SIDEBAR FIXED (ROLE KEPALA SBUM) -->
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

            <!-- Filter Khusus Role Kepala SBUM: hanya data yang sudah Disetujui Admin (atau Dibatalkan Kepala) -->
            @php
                $kepalaItems = collect($items ?? [])->filter(function ($item) {
                    $status = strtolower($item['status'] ?? '');
                    $tahap = strtolower($item['status_tahap'] ?? '');

                    // Jangan tampilkan yang masih di tahap PJ, PIC, atau masih menunggu Admin
                    if (
                        str_contains($tahap, 'menunggu pj') ||
                        str_contains($tahap, 'menunggu pic') ||
                        str_contains($tahap, 'menunggu admin')
                    ) {
                        return false;
                    }

                    // Hanya tampilkan yang sudah Disetujui (tahap Admin selesai) atau Dibatalkan
                    return $status === 'disetujui' || $status === 'dibatalkan';
                })->values();

                $countDisetujui = $kepalaItems->where('status', 'Disetujui')->count();
                $countDibatalkan = $kepalaItems->where('status', 'Dibatalkan')->count();
                $countTotal = $kepalaItems->count();
            @endphp

            <!-- Notifikasi Sukses / Error -->
            @if (session('success'))
                <div
                    class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl text-xs font-semibold flex items-center justify-between">
                    <span><i class="fa-solid fa-circle-check mr-2"></i>{{ session('success') }}</span>
                </div>
            @endif
            @if (session('error'))
                <div class="bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded-xl text-xs font-semibold">
                    <i class="fa-solid fa-circle-exclamation mr-2"></i>{{ session('error') }}
                </div>
            @endif

            <!-- Breadcrumb & Header Title -->
            <div>
                <nav class="flex text-xs text-gray-400 gap-1.5 mb-2">
                    <a href="{{ route('kepala.dashboard') }}" class="hover:text-gray-600">Dashboard</a>
                    <span>&gt;</span>
                    <span class="text-[#006A4E] font-semibold">Persetujuan</span>
                </nav>
                <h1 class="text-2xl md:text-3xl font-bold text-gray-800">Halaman Persetujuan</h1>
                <p class="text-xs text-gray-500 mt-1">
                    Daftar peminjaman yang telah disetujui Admin SBUM &mdash; Kepala SBUM dapat membatalkan jika ada
                    keperluan mendesak
                </p>
            </div>

            <!-- Overview Status Cards (3 Columns - Dinamis sesuai data tahap Admin selesai) -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">

                <!-- Card 1: Disetujui Admin (Aktif) -->
                <div
                    class="bg-white p-5 rounded-2xl border border-gray-100 shadow-[0_2px_10px_rgba(0,0,0,0.02)] flex items-center gap-4">
                    <div
                        class="w-12 h-12 rounded-2xl bg-emerald-100/70 text-emerald-600 flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-check text-lg"></i>
                    </div>
                    <div>
                        <span class="text-3xl font-bold text-gray-800">{{ $countDisetujui }}</span>
                        <p class="text-xs font-semibold text-gray-400 mt-0.5">Telah disetujui Admin</p>
                    </div>
                </div>

                <!-- Card 2: Total Data -->
                <div
                    class="bg-white p-5 rounded-2xl border border-gray-100 shadow-[0_2px_10px_rgba(0,0,0,0.02)] flex items-center gap-4">
                    <div
                        class="w-12 h-12 rounded-2xl bg-blue-100/70 text-blue-600 flex items-center justify-center shrink-0">
                        <i class="fa-regular fa-rectangle-list text-lg"></i>
                    </div>
                    <div>
                        <span class="text-3xl font-bold text-gray-800">{{ $countTotal }}</span>
                        <p class="text-xs font-semibold text-gray-400 mt-0.5">Total peminjaman final</p>
                    </div>
                </div>

                <!-- Card 3: Dibatalkan Kepala SBUM -->
                <div
                    class="bg-white p-5 rounded-2xl border border-gray-100 shadow-[0_2px_10px_rgba(0,0,0,0.02)] flex items-center gap-4">
                    <div
                        class="w-12 h-12 rounded-2xl bg-red-100/70 text-red-500 flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-ban text-lg"></i>
                    </div>
                    <div>
                        <span class="text-3xl font-bold text-gray-800">{{ $countDibatalkan }}</span>
                        <p class="text-xs font-semibold text-gray-400 mt-0.5">Dibatalkan Kepala</p>
                    </div>
                </div>

            </div>

            <!-- Controls: Filter Tabs, Status Dropdown, and Search Input -->
            <div class="flex flex-col md:flex-row items-center justify-between gap-3">

                <!-- Left: Tabs & Status Filter -->
                <div class="flex items-center gap-2.5 w-full md:w-auto">
                    <!-- Tabs Alat / Ruangan -->
                    <div class="bg-[#EEF2F6] p-1 rounded-xl flex items-center gap-1">
                        <button type="button" data-tab="ALAT"
                            class="tab-btn px-5 py-2 rounded-lg bg-[#006A4E] text-white text-xs font-bold transition-all">
                            ALAT
                        </button>
                        <button type="button" data-tab="RUANGAN"
                            class="tab-btn px-5 py-2 rounded-lg text-gray-500 hover:text-gray-700 text-xs font-bold transition-all">
                            RUANGAN
                        </button>
                    </div>

                    <!-- Status Dropdown -->
                    <div class="relative">
                        <select id="statusFilter"
                            class="appearance-none bg-white border border-gray-200 text-gray-700 text-xs font-semibold pl-3.5 pr-8 py-2.5 rounded-xl hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-[#006A4E] cursor-pointer">
                            <option value="SEMUA">Semua Status</option>
                            <option value="Disetujui">Disetujui</option>
                            <option value="Dibatalkan">Dibatalkan</option>
                        </select>
                        <i
                            class="fa-solid fa-chevron-down absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 text-[10px] pointer-events-none"></i>
                    </div>
                </div>

                <!-- Right: Search Input -->
                <div class="relative w-full md:w-96">
                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-gray-400">
                        <i class="fa-solid fa-magnifying-glass text-xs"></i>
                    </span>
                    <input type="text" id="searchInput" placeholder="Cari peralatan, ruangan, kode, atau peminjam..."
                        class="w-full pl-9 pr-4 py-2.5 bg-white border border-gray-100 rounded-xl text-xs text-gray-700 placeholder-gray-400 shadow-[0_2px_10px_rgba(0,0,0,0.02)] focus:outline-none focus:ring-2 focus:ring-[#006A4E] transition-all">
                </div>

            </div>

            <!-- Cards Grid: List Peminjaman (3 Columns) -->
            <div id="cardsContainer" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @forelse ($kepalaItems as $item)
                    @php
                        $status = $item['status'];
                        $statusTahap = $item['status_tahap'] ?? $status;
                        $isApproved = $status === 'Disetujui';
                        $isCancelled = $status === 'Dibatalkan';

                        $badgeClass = $isApproved
                            ? 'bg-emerald-100 text-emerald-700'
                            : 'bg-red-100 text-red-700';

                        $roleBadgeClass = strtolower($item['role']) === 'mahasiswa'
                            ? 'bg-emerald-100 text-emerald-700'
                            : 'bg-gray-100 text-gray-500';

                        $iconClass = $item['kategori'] === 'RUANGAN'
                            ? 'fa-regular fa-building'
                            : 'fa-solid fa-wrench';
                    @endphp

                    <div class="peminjaman-card bg-white rounded-2xl border border-gray-100 p-6 shadow-[0_2px_12px_rgba(0,0,0,0.02)] flex flex-col justify-between"
                        data-kategori="{{ $item['kategori'] }}" data-status="{{ $status }}"
                        data-search="{{ strtolower($item['kode'] . ' ' . $item['nama_aset'] . ' ' . $item['peminjam'] . ' ' . $item['kegiatan'] . ' ' . $statusTahap) }}">
                        <div>
                            <!-- Header Card -->
                            <div class="flex items-center justify-between gap-2 pb-4 border-b border-gray-100">
                                <div class="flex items-center gap-3 min-w-0">
                                    <div
                                        class="w-10 h-10 rounded-xl bg-[#006A4E] text-white flex items-center justify-center shrink-0">
                                        <i class="{{ $iconClass }} text-sm"></i>
                                    </div>
                                    <div class="min-w-0">
                                        <h3 class="font-bold text-gray-800 text-sm truncate">{{ $item['nama_aset'] }}</h3>
                                        <p class="text-[11px] text-gray-400 font-medium truncate">
                                            {{ $item['kode'] }} &bull;
                                            {{ $item['kategori'] === 'RUANGAN' ? 'Ruangan' : 'Peralatan' }}
                                        </p>
                                    </div>
                                </div>
                                <span class="px-3 py-1 {{ $badgeClass }} text-[10px] font-bold rounded-full shrink-0">
                                    {{ $statusTahap }}
                                </span>
                            </div>

                            <!-- User Info -->
                            <div class="flex items-center gap-2 mt-4 mb-3">
                                <h4 class="font-bold text-gray-800 text-sm">{{ $item['peminjam'] }}</h4>
                                <span class="px-2 py-0.5 {{ $roleBadgeClass }} text-[10px] font-semibold rounded">
                                    {{ $item['role'] }}
                                </span>
                            </div>

                            <!-- Details Grid -->
                            <div class="bg-[#F8FAFC] rounded-xl p-4 text-xs space-y-2 text-gray-600">
                                <div class="grid grid-cols-3 gap-2">
                                    <span class="text-gray-400 font-medium flex items-center gap-2">
                                        <i class="fa-regular fa-envelope w-3.5 text-center"></i> Email
                                    </span>
                                    <span class="col-span-2 font-medium text-gray-800 break-all">:
                                        {{ $item['email'] }}</span>
                                </div>
                                <div class="grid grid-cols-3 gap-2">
                                    <span class="text-gray-400 font-medium flex items-center gap-2">
                                        <i class="fa-regular fa-user w-3.5 text-center"></i> PIC
                                    </span>
                                    <span class="col-span-2 font-medium text-gray-800">: {{ $item['pic'] }}</span>
                                </div>
                                <div class="grid grid-cols-3 gap-2">
                                    <span class="text-gray-400 font-medium flex items-center gap-2">
                                        <i class="fa-solid fa-phone w-3.5 text-center"></i> Nomor Telp
                                    </span>
                                    <span class="col-span-2 font-medium text-gray-800">: {{ $item['telp'] }}</span>
                                </div>
                                <div class="grid grid-cols-3 gap-2">
                                    <span class="text-gray-400 font-medium flex items-center gap-2">
                                        <i class="fa-regular fa-calendar w-3.5 text-center"></i> Hari/Tanggal
                                    </span>
                                    <span class="col-span-2 font-medium text-gray-800">: {{ $item['tanggal'] }}</span>
                                </div>
                                <div class="grid grid-cols-3 gap-2">
                                    <span class="text-gray-400 font-medium flex items-center gap-2">
                                        <i class="fa-regular fa-clock w-3.5 text-center"></i> Waktu
                                    </span>
                                    <span class="col-span-2 font-medium text-gray-800">: {{ $item['waktu'] }}</span>
                                </div>
                                <div class="grid grid-cols-3 gap-2">
                                    <span class="text-gray-400 font-medium flex items-center gap-2">
                                        <i class="fa-solid fa-tag w-3.5 text-center"></i> Jenis
                                    </span>
                                    <span class="col-span-2 font-medium text-gray-800">: {{ $item['jenis'] }}</span>
                                </div>
                                <div class="grid grid-cols-3 gap-2">
                                    <span class="text-gray-400 font-medium flex items-center gap-2">
                                        <i class="fa-regular fa-file-lines w-3.5 text-center"></i> Kegiatan
                                    </span>
                                    <span class="col-span-2 font-medium text-gray-800">: {{ $item['kegiatan'] }}</span>
                                </div>
                                @if ($isCancelled && !empty($item['alasan_penolakan']))
                                    <div class="grid grid-cols-3 gap-2 pt-1.5 border-t border-gray-200/70">
                                        <span class="text-red-500 font-semibold flex items-center gap-2">
                                            <i class="fa-solid fa-circle-info w-3.5 text-center"></i> Alasan Batal
                                        </span>
                                        <span class="col-span-2 font-medium text-red-600">:
                                            {{ $item['alasan_penolakan'] }}</span>
                                    </div>
                                @endif
                            </div>
                        </div>

                        <!-- Action Button (Hak Veto Pembatalan Kepala SBUM) -->
                        @if ($isApproved)
                            <div class="mt-5">
                                <button type="button"
                                    onclick="openCancelModal('{{ $item['source'] }}', '{{ $item['row_id'] }}', '{{ addslashes($item['nama_aset']) }}', '{{ addslashes($item['peminjam']) }}')"
                                    class="w-full bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold py-2.5 rounded-xl transition-all flex items-center justify-center gap-1.5 shadow-sm">
                                    <i class="fa-solid fa-ban text-xs"></i> Batalkan Peminjaman
                                </button>
                            </div>
                        @else
                            <div class="mt-5 pt-3 border-t border-gray-100 text-center text-[11px] font-semibold text-gray-400">
                                Peminjaman telah dibatalkan ({{ $statusTahap }})
                            </div>
                        @endif
                    </div>
                @empty
                    <div
                        class="col-span-full bg-white rounded-2xl border border-gray-100 p-10 text-center text-xs text-gray-400">
                        Belum ada peminjaman yang sudah disetujui oleh Admin SBUM.
                    </div>
                @endforelse
            </div>

            <!-- Pesan kosong saat hasil filter tidak ditemukan -->
            <div id="emptyFilterState"
                class="hidden bg-white rounded-2xl border border-gray-100 p-10 text-center text-xs text-gray-400">
                Tidak ada data peminjaman yang sesuai dengan filter atau pencarian.
            </div>

        </main>
    </div>

    <!-- MODAL POP-UP PEMBATALAN (HAK VETO KEPALA SBUM) -->
    <div id="cancelModal"
        class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 backdrop-blur-[1px] p-4">
        <div class="bg-white w-full max-w-md rounded-2xl shadow-xl border border-gray-100 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div
                        class="w-9 h-9 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-ban text-sm"></i>
                    </div>
                    <div>
                        <h3 class="font-bold text-gray-800 text-sm">Batalkan Peminjaman</h3>
                        <p id="cancelModalSubtitle" class="text-[11px] text-gray-400">Pembatalan oleh Kepala SBUM</p>
                    </div>
                </div>
                <button type="button" onclick="closeCancelModal()" class="text-gray-400 hover:text-gray-600">
                    <i class="fa-solid fa-xmark text-base"></i>
                </button>
            </div>

            <form action="{{ route('persetujuan.update') }}" method="POST" class="p-6 space-y-4">
                @csrf
                <input type="hidden" name="source" id="cancelSource">
                <input type="hidden" name="row_id" id="cancelRowId">
                <input type="hidden" name="aksi" value="batalkan">

                <div
                    class="bg-amber-50 border border-amber-200/80 rounded-xl p-3.5 text-xs text-amber-900 leading-relaxed">
                    Peminjaman <span id="cancelAsetName" class="font-bold"></span> oleh
                    <span id="cancelPeminjamName" class="font-bold"></span> yang sebelumnya telah disetujui akan
                    <strong>dibatalkan</strong>.
                </div>

                <div>
                    <label for="alasanPembatalan" class="block text-xs font-bold text-gray-700 mb-1.5">
                        Alasan Pembatalan / Agenda Mendesak <span class="text-red-500">*</span>
                    </label>
                    <textarea id="alasanPembatalan" name="alasan_penolakan" rows="3" required
                        placeholder="Contoh: Ada rapat pimpinan mendadak / Kunjungan industri / Keperluan darurat kampus..."
                        class="w-full rounded-xl border border-gray-200 p-3 text-xs text-gray-700 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-amber-500"></textarea>
                    <p class="text-[11px] text-gray-400 mt-1">
                        Peminjam akan menerima notifikasi pembatalan beserta alasan yang Anda tulis.
                    </p>
                </div>

                <div class="grid grid-cols-2 gap-3 pt-2">
                    <button type="button" onclick="closeCancelModal()"
                        class="w-full py-2.5 rounded-xl border border-gray-200 text-gray-600 hover:bg-gray-50 text-xs font-bold transition-all">
                        Kembali
                    </button>
                    <button type="submit"
                        class="w-full py-2.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold transition-all shadow-sm">
                        Ya, Batalkan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openCancelModal(source, rowId, namaAset, peminjam) {
            document.getElementById('cancelSource').value = source;
            document.getElementById('cancelRowId').value = rowId;
            document.getElementById('cancelModalSubtitle').textContent = `${namaAset} • ${peminjam}`;
            document.getElementById('cancelAsetName').textContent = namaAset;
            document.getElementById('cancelPeminjamName').textContent = peminjam;
            document.getElementById('alasanPembatalan').value = '';

            const modal = document.getElementById('cancelModal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            setTimeout(() => document.getElementById('alasanPembatalan').focus(), 100);
        }

        function closeCancelModal() {
            const modal = document.getElementById('cancelModal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        document.addEventListener('DOMContentLoaded', () => {
            let activeTab = 'ALAT';
            const tabButtons = document.querySelectorAll('.tab-btn');
            const statusFilter = document.getElementById('statusFilter');
            const searchInput = document.getElementById('searchInput');
            const cards = document.querySelectorAll('.peminjaman-card');
            const emptyState = document.getElementById('emptyFilterState');

            document.getElementById('cancelModal')?.addEventListener('click', (e) => {
                if (e.target.id === 'cancelModal') {
                    closeCancelModal();
                }
            });

            function filterCards() {
                const selectedStatus = statusFilter.value;
                const keyword = searchInput.value.toLowerCase().trim();
                let visibleCount = 0;

                cards.forEach(card => {
                    const matchTab = card.dataset.kategori === activeTab;
                    const matchStatus = selectedStatus === 'SEMUA' || card.dataset.status === selectedStatus;
                    const matchSearch = keyword === '' || card.dataset.search.includes(keyword);

                    if (matchTab && matchStatus && matchSearch) {
                        card.classList.remove('hidden');
                        visibleCount++;
                    } else {
                        card.classList.add('hidden');
                    }
                });

                if (cards.length > 0 && visibleCount === 0) {
                    emptyState.classList.remove('hidden');
                } else {
                    emptyState.classList.add('hidden');
                }
            }

            tabButtons.forEach(btn => {
                btn.addEventListener('click', () => {
                    activeTab = btn.dataset.tab;
                    tabButtons.forEach(b => {
                        b.classList.remove('bg-[#006A4E]', 'text-white');
                        b.classList.add('text-gray-500', 'hover:text-gray-700');
                    });
                    btn.classList.add('bg-[#006A4E]', 'text-white');
                    btn.classList.remove('text-gray-500', 'hover:text-gray-700');
                    filterCards();
                });
            });

            statusFilter.addEventListener('change', filterCards);
            searchInput.addEventListener('input', filterCards);

            filterCards();
        });
    </script>

</body>

</html>