<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin Pengelola SBUM - mySBUM</title>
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

    <!-- SIDEBAR FIXED (ROLE ADMIN PENGELOLA SBUM) -->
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

        <!-- DASHBOARD CONTENT AREA -->
        <main class="p-6 md:p-10 space-y-6 flex-grow overflow-y-auto">

            <!-- Banner Welcome Section -->
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
                <div class="space-y-1">
                    <div class="flex items-center gap-2 text-[11px] font-bold text-[#006A4E] tracking-wider uppercase">
                        <span class="w-2 h-2 rounded-full bg-[#006A4E]"></span>
                        PORTAL KENDALI TERPADU SBUM
                    </div>
                    <h1 class="text-2xl md:text-3xl font-bold text-gray-800">
                        Selamat Datang, <span
                            class="text-[#006A4E]">{{ Auth::user()->name ?? 'Admin Pengelola SBUM' }}</span>
                    </h1>
                    <p class="text-xs text-gray-400">
                        Pusat Operasional Sarana Bersama &amp; Urusan Mandiri &bull; Kampus Utama Politeknik Negeri
                        Batam
                    </p>
                </div>
                <div
                    class="text-xs font-medium text-gray-400 bg-white px-4 py-2 rounded-xl border border-gray-100 shadow-sm shrink-0">
                    <i class="fa-regular fa-calendar mr-1.5 text-[#006A4E]"></i>
                    {{ \Carbon\Carbon::now()->locale('id')->translatedFormat('l, d F Y') }}
                </div>
            </div>

            <!-- Overview Cards (4 Grid - Data Real) -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">

                <!-- Card 1: Menunggu Verifikasi -->
                <div
                    class="bg-white p-5 rounded-2xl border border-gray-100 shadow-[0_2px_10px_rgba(0,0,0,0.02)] border-l-4 border-l-[#006A4E] flex flex-col justify-between">
                    <div>
                        <span class="text-[10px] font-bold text-gray-400 tracking-wider uppercase">MENUNGGU
                            VERIFIKASI</span>
                        <div class="text-3xl font-bold text-gray-800 mt-2">{{ $menungguVerifikasi ?? 0 }}</div>
                    </div>
                    <div class="mt-4">
                        @if (($menungguVerifikasi ?? 0) > 0)
                            <span
                                class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[10px] font-bold bg-[#56E39F] text-[#004D39]">
                                ! Butuh Tindakan Segera
                            </span>
                        @else
                            <span
                                class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700">
                                <i class="fa-solid fa-check text-[9px]"></i> Semua Terproses
                            </span>
                        @endif
                    </div>
                </div>

                <!-- Card 2: Disetujui -->
                <div
                    class="bg-white p-5 rounded-2xl border border-gray-100 shadow-[0_2px_10px_rgba(0,0,0,0.02)] flex flex-col justify-between">
                    <div>
                        <span class="text-[10px] font-bold text-gray-400 tracking-wider uppercase">DISETUJUI</span>
                        <div class="flex items-baseline gap-2 mt-2">
                            <span class="text-3xl font-bold text-gray-800">{{ $totalDisetujui ?? 0 }}</span>
                            <span class="text-xs text-gray-400 font-medium">Fasilitas</span>
                        </div>
                    </div>
                </div>

                <!-- Card 3: Dipinjam -->
                <div
                    class="bg-white p-5 rounded-2xl border border-gray-100 shadow-[0_2px_10px_rgba(0,0,0,0.02)] flex flex-col justify-between">
                    <div>
                        <span class="text-[10px] font-bold text-gray-400 tracking-wider uppercase">DIPINJAM</span>
                        <div class="flex items-baseline gap-2 mt-2">
                            <span class="text-3xl font-bold text-gray-800">{{ $totalDipinjam ?? 0 }}</span>
                            <span class="text-xs text-gray-400 font-medium">Fasilitas</span>
                        </div>
                    </div>
                </div>

                <!-- Card 4: Ditolak (Merah) -->
                <div
                    class="bg-white p-5 rounded-2xl border border-gray-100 shadow-[0_2px_10px_rgba(0,0,0,0.02)] border-l-4 border-l-red-500 flex flex-col justify-between">
                    <div>
                        <span class="text-[10px] font-bold text-gray-400 tracking-wider uppercase">DITOLAK</span>
                        <div class="flex items-baseline gap-2 mt-2">
                            <span class="text-3xl font-bold text-gray-800">{{ $totalDitolak ?? 0 }}</span>
                            <span class="text-xs text-gray-400 font-medium">Fasilitas</span>
                        </div>
                    </div>
                </div>

            </div>

            <!-- Middle Section: Chart & Recent Activity (2 Columns) -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

                <!-- Left: Monitoring Okupansi (Span 2) -->
                <div
                    class="lg:col-span-2 bg-white rounded-2xl border border-gray-100 p-6 shadow-[0_2px_12px_rgba(0,0,0,0.02)] flex flex-col justify-between">
                    <div>
                        <div class="flex items-center gap-3 mb-4">
                            <div
                                class="w-9 h-9 rounded-xl bg-emerald-50 text-[#006A4E] flex items-center justify-center shrink-0">
                                <i class="fa-solid fa-chart-simple text-sm"></i>
                            </div>
                            <div>
                                <h3 class="font-bold text-gray-800 text-sm">Monitoring Okupansi &amp; Tren Aktivitas
                                    Fasilitas</h3>
                                <p class="text-[11px] text-gray-400">Data pemanfaatan ruangan dan peminjaman
                                    sarana real-time minggu ini</p>
                            </div>
                        </div>

                        <!-- Inner Chart Card Container -->
                        <div class="bg-[#F8FAFC] rounded-2xl p-5 border border-gray-100">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-6">
                                <div>
                                    <h4 class="font-bold text-xs text-gray-800">Tren Peminjaman Mingguan</h4>
                                    <p class="text-[10px] text-gray-400">Komparasi Peminjaman Fasilitas (Senin - Minggu)
                                    </p>
                                </div>
                                <!-- Legend -->
                                <div class="flex items-center gap-3 text-[10px] font-semibold">
                                    <span class="flex items-center gap-1 text-gray-600">
                                        <span class="w-2.5 h-2.5 rounded bg-[#006A4E]"></span> Disetujui
                                    </span>
                                    <span class="flex items-center gap-1 text-gray-600">
                                        <span class="w-2.5 h-2.5 rounded bg-amber-500"></span> Menunggu
                                    </span>
                                    <span class="flex items-center gap-1 text-gray-600">
                                        <span class="w-2.5 h-2.5 rounded bg-red-500"></span> Ditolak
                                    </span>
                                </div>
                            </div>

                            <!-- Stacked Bar Chart Dinamis dari Database -->
                            <div class="h-44 flex items-end justify-between gap-3 px-4 pt-4 border-b border-gray-200">
                                @foreach ($weeklyTrend ?? [] as $day)
                                    <div class="flex-1 flex flex-col items-center gap-1 h-full justify-end"
                                        title="{{ $day['full'] }}: {{ $day['total'] }} pengajuan">
                                        @if ($day['pct_ditolak'] > 0)
                                            <div class="w-6 bg-red-500 rounded-t transition-all"
                                                style="height: {{ $day['pct_ditolak'] }}%;"></div>
                                        @endif
                                        @if ($day['pct_menunggu'] > 0)
                                            <div class="w-6 bg-amber-500 {{ $day['pct_ditolak'] === 0 ? 'rounded-t' : '' }} transition-all"
                                                style="height: {{ $day['pct_menunggu'] }}%;"></div>
                                        @endif
                                        @if ($day['pct_disetujui'] > 0)
                                            <div class="w-6 bg-[#006A4E] rounded-b {{ ($day['pct_ditolak'] === 0 && $day['pct_menunggu'] === 0) ? 'rounded-t' : '' }} transition-all"
                                                style="height: {{ $day['pct_disetujui'] }}%;"></div>
                                        @endif
                                        @if ($day['total'] === 0)
                                            <div class="w-6 bg-gray-200/70 rounded h-[4%]"></div>
                                        @endif
                                        <span
                                            class="text-[10px] font-semibold text-gray-400 mt-2">{{ $day['label'] }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <!-- Footer Note -->
                    <div
                        class="mt-4 pt-3 border-t border-gray-50 flex items-center justify-between text-[11px] text-gray-500">
                        <span>Puncak penggunaan mingguan:
                            <strong
                                class="text-gray-800">{{ ($peakDayCount ?? 0) > 0 ? "{$peakDayLabel} ({$peakDayCount} Sesi)" : 'Belum ada data minggu ini' }}</strong>
                        </span>
                        <a href="{{ route('kalender.admin') }}" class="text-[#006A4E] font-semibold hover:underline">
                            Lihat Kalender &rarr;
                        </a>
                    </div>
                </div>

                <!-- Right: Aktivitas Terkini (Span 1) -->
                <div
                    class="bg-white rounded-2xl border border-gray-100 p-6 shadow-[0_2px_12px_rgba(0,0,0,0.02)] flex flex-col justify-between">
                    <div>
                        <h3 class="font-bold text-gray-800 text-sm">Aktivitas Terkini</h3>
                        <p class="text-[11px] text-gray-400 mb-4">Log pembaruan sistem operasional</p>

                        <!-- Activity List -->
                        <div class="space-y-3">
                            @forelse ($aktivitasTerkini ?? [] as $act)
                                <div class="p-3 bg-[#F8FAFC] rounded-xl flex items-start gap-3">
                                    <span class="w-2.5 h-2.5 rounded-full {{ $act['dot'] }} shrink-0 mt-1.5"></span>
                                    <div class="text-[11px] min-w-0">
                                        <span class="text-gray-400 font-medium">{{ $act['waktu'] }}</span>
                                        <p class="font-bold text-gray-800 truncate">{{ $act['judul'] }}</p>
                                        <p class="text-gray-400 text-[10px] line-clamp-2">{{ $act['pesan'] }}</p>
                                    </div>
                                </div>
                            @empty
                                <p class="text-xs text-gray-400 text-center py-8">Belum ada aktivitas terkini.</p>
                            @endforelse
                        </div>
                    </div>

                    <a href="{{ route('persetujuan.admin') }}"
                        class="block text-center w-full mt-4 py-2.5 border border-gray-200 text-gray-600 rounded-xl text-xs font-bold hover:bg-gray-50 transition-all">
                        Lihat Semua Aktivitas &gt;
                    </a>
                </div>

            </div>

            <!-- Bottom Section: Antrean Permohonan Masuk -->
            <div class="bg-white rounded-2xl border border-gray-100 p-6 shadow-[0_2px_12px_rgba(0,0,0,0.02)] space-y-4">

                <div class="flex items-center justify-between">
                    <div class="border-l-4 border-l-[#006A4E] pl-3">
                        <h3 class="font-bold text-gray-800 text-sm">Antrean Permohonan Masuk</h3>
                        <p class="text-[11px] text-gray-400">Verifikasi Tahap 3 (Final Otorisasi Admin SBUM)</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-[#56E39F] text-[#004D39]">
                        {{ ($antreanMasuk ?? collect())->count() }} Terkini
                    </span>
                </div>

                <!-- List Items -->
                <div class="space-y-3">
                    @forelse ($antreanMasuk ?? [] as $item)
                        <div
                            class="bg-[#F8FAFC] rounded-2xl p-4 flex flex-col md:flex-row md:items-center justify-between gap-4">
                            <div class="flex items-center gap-3">
                                <div
                                    class="w-10 h-10 rounded-xl bg-emerald-100 text-[#006A4E] flex items-center justify-center shrink-0">
                                    <i class="fa-solid {{ $item['is_ruangan'] ? 'fa-building' : 'fa-wrench' }} text-sm"></i>
                                </div>
                                <div>
                                    <h4 class="font-bold text-gray-800 text-xs">{{ $item['kegiatan'] }}
                                        <span class="text-gray-400 font-medium">({{ $item['kode'] }})</span>
                                    </h4>
                                    <p class="text-[10px] text-gray-400">Pemohon: <span
                                            class="font-semibold text-gray-600">{{ $item['pemohon'] }}</span> &bull;
                                        {{ $item['tanggal'] }}
                                    </p>
                                    <p class="text-[11px] text-[#006A4E] font-medium mt-0.5"><i
                                            class="fa-solid {{ $item['is_ruangan'] ? 'fa-building' : 'fa-box-archive' }} text-[10px] mr-1"></i>{{ $item['nama_aset'] }}
                                    </p>
                                </div>
                            </div>

                            <a href="{{ route('persetujuan.admin') }}"
                                class="bg-[#006A4E] hover:bg-[#004D39] text-white text-xs font-semibold px-5 py-2.5 rounded-xl transition-all shrink-0 text-center">
                                Tinjau &amp; Setujui
                            </a>
                        </div>
                    @empty
                        <p class="text-xs text-gray-400 text-center py-8">Tidak ada permohonan yang menunggu verifikasi saat
                            ini.</p>
                    @endforelse
                </div>

                <div class="text-right pt-2">
                    <a href="{{ route('persetujuan.admin') }}" class="text-xs font-bold text-[#006A4E] hover:underline">
                        Lihat Semua Antrean Verifikasi ({{ $menungguVerifikasi ?? 0 }}) &rarr;
                    </a>
                </div>

            </div>

        </main>
    </div>

</body>

</html>