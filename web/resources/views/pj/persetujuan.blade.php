<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Persetujuan Peminjaman - mySBUM</title>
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
                    <a href="{{ route('dashboard') }}" class="hover:text-gray-600">Dashboard</a>
                    <span>&gt;</span>
                    <span class="text-[#006A4E] font-semibold">Persetujuan</span>
                </nav>
                <h1 class="text-2xl md:text-3xl font-bold text-gray-800">Halaman Persetujuan</h1>
                <p class="text-xs text-gray-500 mt-1">
                    Pantau dan setujui seluruh peminjaman alat atau ruangan
                </p>
            </div>

            @php
                // Filter data khusus role Penanggung Jawab (PJ):
                // - Menunggu murni di tahap PJ
                // - Sudah disetujui PJ (lanjut ke PIC/Admin/Final)
                // - Ditolak oleh PJ saja (tidak menampilkan penolakan PIC/Admin atau pembatalan Kepala SBUM)
                $pjItems = collect($items ?? [])->filter(function ($item) {
                    $status = strtolower($item['status'] ?? '');
                    $tahap = strtolower($item['status_tahap'] ?? '');

                    // Kecualikan yang ditolak/dibatalkan oleh role selain PJ
                    if (
                        str_contains($tahap, 'ditolak oleh pic') ||
                        str_contains($tahap, 'ditolak pic') ||
                        str_contains($tahap, 'ditolak oleh admin') ||
                        str_contains($tahap, 'ditolak admin') ||
                        str_contains($tahap, 'ditolak oleh kepala') ||
                        str_contains($tahap, 'dibatalkan')
                    ) {
                        return false;
                    }

                    // Tampilkan jika masih menunggu PJ
                    $isMenungguPj = $status === 'menunggu'
                        && !str_contains($tahap, 'menunggu pic')
                        && !str_contains($tahap, 'menunggu admin')
                        && !str_contains($tahap, 'disetujui')
                        && !str_contains($tahap, 'ditolak');

                    // Tampilkan jika sudah disetujui PJ (lanjut ke tahap berikutnya)
                    $isDisetujuiPj = str_contains($tahap, 'disetujui pj')
                        || str_contains($tahap, 'menunggu pic')
                        || str_contains($tahap, 'disetujui pic')
                        || str_contains($tahap, 'menunggu admin')
                        || str_contains($tahap, 'disetujui final');

                    // Tampilkan jika ditolak oleh Penanggung Jawab
                    $isDitolakPj = str_contains($tahap, 'ditolak oleh penanggung jawab')
                        || str_contains($tahap, 'ditolak pj');

                    return $isMenungguPj || $isDisetujuiPj || $isDitolakPj;
                })->values();

                // Hitung indikator langsung dari $pjItems yang sudah difilter
                $pjDisetujui = $pjItems->filter(function ($item) {
                    $tahap = strtolower($item['status_tahap'] ?? '');
                    return str_contains($tahap, 'disetujui pj')
                        || str_contains($tahap, 'menunggu pic')
                        || str_contains($tahap, 'disetujui pic')
                        || str_contains($tahap, 'menunggu admin')
                        || str_contains($tahap, 'disetujui final');
                })->count();

                $pjMenunggu = $pjItems->filter(function ($item) {
                    $status = strtolower($item['status'] ?? '');
                    $tahap = strtolower($item['status_tahap'] ?? '');
                    return $status === 'menunggu'
                        && !str_contains($tahap, 'menunggu pic')
                        && !str_contains($tahap, 'menunggu admin')
                        && !str_contains($tahap, 'disetujui')
                        && !str_contains($tahap, 'ditolak');
                })->count();

                $pjDitolak = $pjItems->filter(function ($item) {
                    $tahap = strtolower($item['status_tahap'] ?? '');
                    return str_contains($tahap, 'ditolak oleh penanggung jawab')
                        || str_contains($tahap, 'ditolak pj');
                })->count();
            @endphp

            <!-- Overview Status Cards (3 Columns - Khusus Role PJ) -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">

                <!-- Card 1: Disetujui -->
                <div
                    class="bg-emerald-50/40 p-5 rounded-2xl border border-emerald-200/80 shadow-[0_2px_10px_rgba(0,0,0,0.02)] flex items-center gap-4">
                    <div
                        class="w-12 h-12 rounded-2xl bg-emerald-100 text-emerald-600 flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-check text-lg"></i>
                    </div>
                    <div>
                        <span class="text-3xl font-bold text-gray-800">{{ $pjDisetujui }}</span>
                        <p class="text-xs font-semibold text-emerald-800 mt-0.5">Disetujui</p>
                    </div>
                </div>

                <!-- Card 2: Menunggu -->
                <div
                    class="bg-amber-50/40 p-5 rounded-2xl border border-amber-200/80 shadow-[0_2px_10px_rgba(0,0,0,0.02)] flex items-center justify-between">
                    <div class="flex items-center gap-4">
                        <div
                            class="w-12 h-12 rounded-2xl bg-amber-100 text-amber-600 flex items-center justify-center shrink-0">
                            <i class="fa-regular fa-clock text-lg"></i>
                        </div>
                        <div>
                            <span class="text-3xl font-bold text-gray-800">{{ $pjMenunggu }}</span>
                            <p class="text-xs font-semibold text-amber-800 mt-0.5">Menunggu</p>
                        </div>
                    </div>
                    @if ($pjMenunggu > 0)
                        <span class="px-3 py-1 bg-amber-500 text-white text-[10px] font-bold rounded-full shadow-sm">
                            Butuh aksi
                        </span>
                    @endif
                </div>

                <!-- Card 3: Ditolak -->
                <div
                    class="bg-red-50/40 p-5 rounded-2xl border border-red-200/80 shadow-[0_2px_10px_rgba(0,0,0,0.02)] flex items-center gap-4">
                    <div
                        class="w-12 h-12 rounded-2xl bg-red-100 text-red-600 flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-xmark text-lg"></i>
                    </div>
                    <div>
                        <span class="text-3xl font-bold text-gray-800">{{ $pjDitolak }}</span>
                        <p class="text-xs font-semibold text-red-800 mt-0.5">Ditolak</p>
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
                            <option value="Menunggu">Menunggu</option>
                            <option value="Disetujui">Disetujui</option>
                            <option value="Ditolak">Ditolak</option>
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

            <!-- Cards Grid: List Peminjaman (2 Columns - Khusus Role PJ) -->
            <div id="cardsContainer" class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                @forelse ($pjItems as $item)
                    @php
                        $isApproved = $item['status'] === 'Disetujui';
                        $isRejected = $item['status'] === 'Ditolak';
                        $statusTahap = $item['status_tahap'] ?? $item['status'];
                        $tahapLower = strtolower($statusTahap);

                        $sudahDiprosesPJ = str_contains($tahapLower, 'menunggu pic')
                            || str_contains($tahapLower, 'menunggu admin')
                            || str_contains($tahapLower, 'disetujui')
                            || str_contains($tahapLower, 'ditolak')
                            || str_contains($tahapLower, 'dibatalkan');

                        // Status khusus untuk filter dropdown di halaman PJ
                        $pjFilterStatus = match (true) {
                            str_contains($tahapLower, 'disetujui pj')
                            || str_contains($tahapLower, 'menunggu pic')
                            || str_contains($tahapLower, 'disetujui pic')
                            || str_contains($tahapLower, 'menunggu admin')
                            || str_contains($tahapLower, 'disetujui final') => 'Disetujui',
                            str_contains($tahapLower, 'ditolak oleh penanggung jawab')
                            || str_contains($tahapLower, 'ditolak pj') => 'Ditolak',
                            default => 'Menunggu',
                        };

                        $badgeClass = $pjFilterStatus === 'Disetujui'
                            ? 'bg-emerald-100 text-emerald-700'
                            : ($pjFilterStatus === 'Ditolak' ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-700');

                        $roleBadgeClass = strtolower($item['role']) === 'mahasiswa'
                            ? 'bg-emerald-100 text-emerald-700'
                            : 'bg-gray-100 text-gray-500';

                        $iconClass = $item['kategori'] === 'RUANGAN'
                            ? 'fa-regular fa-building'
                            : 'fa-solid fa-wrench';
                    @endphp

                    <div class="peminjaman-card bg-white rounded-2xl border border-gray-100 p-6 shadow-[0_2px_12px_rgba(0,0,0,0.02)] flex flex-col justify-between"
                        data-kategori="{{ $item['kategori'] }}" data-status="{{ $pjFilterStatus }}"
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
                            <div class="mt-4 mb-3">
                                <p class="text-[10px] font-medium text-gray-400 uppercase tracking-wider mb-1">Nama Peminjam
                                </p>
                                <div class="flex items-center gap-2">
                                    <h4 class="font-bold text-gray-800 text-sm">{{ $item['peminjam'] }}</h4>
                                    <span class="px-2 py-0.5 {{ $roleBadgeClass }} text-[10px] font-semibold rounded">
                                        {{ $item['role'] }}
                                    </span>
                                </div>
                            </div>

                            <!-- Details Grid / List -->
                            <div class="bg-[#F8FAFC] rounded-xl p-4 text-xs space-y-2 text-gray-600">
                                <div class="grid grid-cols-3 gap-2">
                                    <span class="text-gray-400 font-medium flex items-center gap-2">
                                        <i class="fa-regular fa-envelope w-3.5 text-center"></i> Email Peminjam
                                    </span>
                                    <span class="col-span-2 font-medium text-gray-800">: {{ $item['email'] }}</span>
                                </div>
                                <div class="grid grid-cols-3 gap-2">
                                    <span class="text-gray-400 font-medium flex items-center gap-2">
                                        <i class="fa-regular fa-user w-3.5 text-center"></i> Nama PIC
                                    </span>
                                    <span class="col-span-2 font-medium text-gray-800">: {{ $item['pic'] }}</span>
                                </div>
                                <div class="grid grid-cols-3 gap-2">
                                    <span class="text-gray-400 font-medium flex items-center gap-2">
                                        <i class="fa-solid fa-phone w-3.5 text-center"></i> No. Telp Peminjam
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
                                        <i class="fa-regular fa-file-lines w-3.5 text-center"></i> Kegiatan
                                    </span>
                                    <span class="col-span-2 font-medium text-gray-800">: {{ $item['kegiatan'] }}</span>
                                </div>
                                @if ($isRejected && !empty($item['alasan_penolakan']))
                                    <div class="grid grid-cols-3 gap-2 pt-1.5 border-t border-gray-200/70">
                                        <span class="text-red-500 font-semibold flex items-center gap-2">
                                            <i class="fa-solid fa-circle-info w-3.5 text-center"></i> Alasan Tolak
                                        </span>
                                        <span class="col-span-2 font-medium text-red-600">:
                                            {{ $item['alasan_penolakan'] }}</span>
                                    </div>
                                @endif
                            </div>
                        </div>

                        <!-- Action Buttons -->
                        @if ($item['status'] === 'Menunggu' && !$sudahDiprosesPJ)
                            <div class="grid grid-cols-2 gap-3 mt-5">
                                <button type="button"
                                    onclick="openApproveModal('{{ $item['source'] }}', '{{ $item['row_id'] }}', '{{ addslashes($item['nama_aset']) }}', '{{ addslashes($item['peminjam']) }}')"
                                    class="w-full bg-[#006A4E] hover:bg-[#004D39] text-white text-xs font-bold py-2.5 rounded-xl transition-all flex items-center justify-center gap-1.5 shadow-sm">
                                    <i class="fa-solid fa-check text-xs"></i> Setujui
                                </button>

                                <button type="button"
                                    onclick="openRejectModal('{{ $item['source'] }}', '{{ $item['row_id'] }}', '{{ addslashes($item['nama_aset']) }}', '{{ addslashes($item['peminjam']) }}')"
                                    class="w-full bg-[#D92D20] hover:bg-[#B42318] text-white text-xs font-bold py-2.5 rounded-xl transition-all flex items-center justify-center gap-1.5 shadow-sm">
                                    <i class="fa-solid fa-xmark text-xs"></i> Tolak
                                </button>
                            </div>
                        @else
                            <div class="mt-5 pt-3 border-t border-gray-100 text-center text-[11px] font-semibold text-gray-400">
                                Pengajuan telah diproses ({{ $statusTahap }})
                            </div>
                        @endif
                    </div>
                @empty
                    <div
                        class="col-span-full bg-white rounded-2xl border border-gray-100 p-10 text-center text-xs text-gray-400">
                        Belum ada data pengajuan peminjaman untuk role Penanggung Jawab (PJ).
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

    <!-- MODAL POP-UP KONFIRMASI PERSETUJUAN -->
    <div id="approveModal"
        class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 backdrop-blur-[1px] p-4">
        <div class="bg-white w-full max-w-md rounded-2xl shadow-xl border border-gray-100 overflow-hidden">
            <!-- Header Modal -->
            <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div
                        class="w-9 h-9 rounded-xl bg-emerald-100 text-[#006A4E] flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-circle-check text-sm"></i>
                    </div>
                    <div>
                        <h3 class="font-bold text-gray-800 text-sm">Konfirmasi Persetujuan</h3>
                        <p id="approveModalSubtitle" class="text-[11px] text-gray-400">Pengajuan peminjaman</p>
                    </div>
                </div>
                <button type="button" onclick="closeApproveModal()" class="text-gray-400 hover:text-gray-600">
                    <i class="fa-solid fa-xmark text-base"></i>
                </button>
            </div>

            <!-- Form Persetujuan -->
            <form action="{{ route('persetujuan.update') }}" method="POST" class="p-6 space-y-4">
                @csrf
                <input type="hidden" name="source" id="approveSource">
                <input type="hidden" name="row_id" id="approveRowId">
                <input type="hidden" name="aksi" value="setujui">

                <div
                    class="bg-emerald-50/70 border border-emerald-100 rounded-xl p-4 text-xs text-gray-700 leading-relaxed">
                    Apakah Anda yakin ingin <span class="font-bold text-[#006A4E]">menyetujui</span> pengajuan
                    peminjaman
                    <span id="approveAsetName" class="font-bold text-gray-900"></span> oleh
                    <span id="approvePeminjamName" class="font-bold text-gray-900"></span>?
                    <p class="text-[11px] text-gray-500 mt-1.5">
                        Status peminjaman akan diperbarui dan notifikasi akan dikirim ke peminjam.
                    </p>
                </div>

                <div class="grid grid-cols-2 gap-3 pt-2">
                    <button type="button" onclick="closeApproveModal()"
                        class="w-full py-2.5 rounded-xl border border-gray-200 text-gray-600 hover:bg-gray-50 text-xs font-bold transition-all">
                        Batal
                    </button>
                    <button type="submit"
                        class="w-full py-2.5 rounded-xl bg-[#006A4E] hover:bg-[#004D39] text-white text-xs font-bold transition-all shadow-sm">
                        Ya, Setujui Peminjaman
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL POP-UP KONFIRMASI PENOLAKAN & ALASAN -->
    <div id="rejectModal"
        class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 backdrop-blur-[1px] p-4">
        <div class="bg-white w-full max-w-md rounded-2xl shadow-xl border border-gray-100 overflow-hidden">
            <!-- Header Modal -->
            <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl bg-red-100 text-red-600 flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-triangle-exclamation text-sm"></i>
                    </div>
                    <div>
                        <h3 class="font-bold text-gray-800 text-sm">Konfirmasi Penolakan</h3>
                        <p id="rejectModalSubtitle" class="text-[11px] text-gray-400">Pengajuan peminjaman</p>
                    </div>
                </div>
                <button type="button" onclick="closeRejectModal()" class="text-gray-400 hover:text-gray-600">
                    <i class="fa-solid fa-xmark text-base"></i>
                </button>
            </div>

            <!-- Form Input Alasan Penolakan -->
            <form action="{{ route('persetujuan.update') }}" method="POST" class="p-6 space-y-4">
                @csrf
                <input type="hidden" name="source" id="rejectSource">
                <input type="hidden" name="row_id" id="rejectRowId">
                <input type="hidden" name="aksi" value="tolak">

                <div>
                    <label for="alasanPenolakan" class="block text-xs font-bold text-gray-700 mb-1.5">
                        Alasan Penolakan <span class="text-red-500">*</span>
                    </label>
                    <textarea id="alasanPenolakan" name="alasan_penolakan" rows="3" required
                        placeholder="Contoh: Ruangan sedang dalam perbaikan / Jadwal bentrok dengan kegiatan akademik..."
                        class="w-full rounded-xl border border-gray-200 p-3 text-xs text-gray-700 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-red-500 focus:border-red-500"></textarea>
                    <p class="text-[11px] text-gray-400 mt-1">
                        Alasan ini akan dikirim sebagai notifikasi ke aplikasi mobile peminjam.
                    </p>
                </div>

                <div class="grid grid-cols-2 gap-3 pt-2">
                    <button type="button" onclick="closeRejectModal()"
                        class="w-full py-2.5 rounded-xl border border-gray-200 text-gray-600 hover:bg-gray-50 text-xs font-bold transition-all">
                        Batal
                    </button>
                    <button type="submit"
                        class="w-full py-2.5 rounded-xl bg-[#D92D20] hover:bg-[#B42318] text-white text-xs font-bold transition-all shadow-sm">
                        Ya, Tolak Peminjaman
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openApproveModal(source, rowId, namaAset, peminjam) {
            document.getElementById('approveSource').value = source;
            document.getElementById('approveRowId').value = rowId;
            document.getElementById('approveModalSubtitle').textContent = `${namaAset} • ${peminjam}`;
            document.getElementById('approveAsetName').textContent = namaAset;
            document.getElementById('approvePeminjamName').textContent = peminjam;

            const modal = document.getElementById('approveModal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeApproveModal() {
            const modal = document.getElementById('approveModal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        function openRejectModal(source, rowId, namaAset, peminjam) {
            document.getElementById('rejectSource').value = source;
            document.getElementById('rejectRowId').value = rowId;
            document.getElementById('rejectModalSubtitle').textContent = `${namaAset} • ${peminjam}`;
            document.getElementById('alasanPenolakan').value = '';

            const modal = document.getElementById('rejectModal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            setTimeout(() => document.getElementById('alasanPenolakan').focus(), 100);
        }

        function closeRejectModal() {
            const modal = document.getElementById('rejectModal');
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

            document.getElementById('approveModal')?.addEventListener('click', (e) => {
                if (e.target.id === 'approveModal') {
                    closeApproveModal();
                }
            });

            document.getElementById('rejectModal')?.addEventListener('click', (e) => {
                if (e.target.id === 'rejectModal') {
                    closeRejectModal();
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