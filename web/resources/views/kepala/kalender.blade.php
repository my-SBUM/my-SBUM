<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kalender Peminjaman - Kepala SBUM</title>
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

        @media print {

            aside,
            header,
            button,
            select {
                display: none !important;
            }

            main {
                overflow: visible !important;
                padding: 0 !important;
            }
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

            <!-- Breadcrumb, Title & Export Buttons -->
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div>
                    <nav class="flex text-xs text-gray-400 gap-1.5 mb-2">
                        <a href="{{ route('kepala.dashboard') }}" class="hover:text-gray-600">Dashboard</a>
                        <span>&gt;</span>
                        <span class="text-[#006A4E] font-semibold">Kalender</span>
                    </nav>
                    <h1 class="text-2xl md:text-3xl font-bold text-gray-800">Kalender Peminjaman</h1>
                    <p class="text-xs text-gray-500 mt-1">
                        Lihat semua peminjaman ruangan dan alat dalam tampilan kalender.
                    </p>
                </div>

                <!-- Export Action Buttons -->
                <div class="flex items-center gap-3 shrink-0">
                    <button type="button" onclick="window.print()"
                        class="px-4 py-2.5 border border-red-500 text-red-600 hover:bg-red-50 font-bold text-xs rounded-xl transition-all flex items-center gap-2">
                        <i class="fa-regular fa-file-pdf text-sm"></i> Download PDF
                    </button>
                    <button type="button" id="exportExcelBtn"
                        class="px-4 py-2.5 bg-[#006A4E] hover:bg-[#004D39] text-white font-bold text-xs rounded-xl transition-all flex items-center gap-2 shadow-sm">
                        <i class="fa-regular fa-file-excel text-sm"></i> Download Excel
                    </button>
                </div>
            </div>

            <!-- Stats Grid & Filter Bar -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-center">

                <!-- Stat Cards (4 Grid - Dinamis) -->
                <div class="lg:col-span-2 grid grid-cols-2 sm:grid-cols-4 gap-4">
                    <!-- Total Aktif -->
                    <div
                        class="bg-white p-4 rounded-2xl border border-gray-100 shadow-[0_2px_10px_rgba(0,0,0,0.02)] flex items-center justify-between">
                        <div>
                            <span class="text-[10px] font-bold text-gray-400 uppercase">Total aktif</span>
                            <div id="statTotal" class="text-2xl font-bold text-gray-800 mt-1">0</div>
                        </div>
                        <i class="fa-regular fa-calendar text-gray-400 text-base"></i>
                    </div>

                    <!-- Menunggu -->
                    <div
                        class="bg-white p-4 rounded-2xl border border-gray-100 shadow-[0_2px_10px_rgba(0,0,0,0.02)] flex items-center justify-between">
                        <div>
                            <span class="text-[10px] font-bold text-amber-600 uppercase">Menunggu</span>
                            <div id="statMenunggu" class="text-2xl font-bold text-gray-800 mt-1">0</div>
                        </div>
                        <div class="w-7 h-7 rounded-full bg-amber-100 text-amber-600 flex items-center justify-center">
                            <i class="fa-regular fa-clock text-xs"></i>
                        </div>
                    </div>

                    <!-- Disetujui -->
                    <div
                        class="bg-white p-4 rounded-2xl border border-gray-100 shadow-[0_2px_10px_rgba(0,0,0,0.02)] flex items-center justify-between">
                        <div>
                            <span class="text-[10px] font-bold text-emerald-600 uppercase">Disetujui</span>
                            <div id="statDisetujui" class="text-2xl font-bold text-gray-800 mt-1">0</div>
                        </div>
                        <div
                            class="w-7 h-7 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center">
                            <i class="fa-regular fa-circle-check text-xs"></i>
                        </div>
                    </div>

                    <!-- Ditolak -->
                    <div
                        class="bg-white p-4 rounded-2xl border border-gray-100 shadow-[0_2px_10px_rgba(0,0,0,0.02)] flex items-center justify-between">
                        <div>
                            <span class="text-[10px] font-bold text-red-600 uppercase">Ditolak</span>
                            <div id="statDitolak" class="text-2xl font-bold text-gray-800 mt-1">0</div>
                        </div>
                        <div class="w-7 h-7 rounded-full bg-red-100 text-red-600 flex items-center justify-center">
                            <i class="fa-regular fa-circle-xmark text-xs"></i>
                        </div>
                    </div>
                </div>

                <!-- Filters Dropdown (Jenis & Status Peminjaman) -->
                <div class="grid grid-cols-2 gap-3">
                    <div class="relative">
                        <label for="filterJenis" class="text-[10px] font-semibold text-gray-400 block mb-1">Jenis
                            peminjaman</label>
                        <select id="filterJenis"
                            class="w-full appearance-none bg-white border border-gray-200 text-gray-700 text-xs font-semibold py-2.5 pl-3 pr-8 rounded-xl focus:outline-none focus:ring-1 focus:ring-[#006A4E] cursor-pointer">
                            <option value="Semua">Semua</option>
                            <option value="Ruangan">Ruangan</option>
                            <option value="Alat">Alat</option>
                        </select>
                        <i
                            class="fa-solid fa-chevron-down absolute right-3 bottom-3 text-gray-400 text-[10px] pointer-events-none"></i>
                    </div>

                    <div class="relative">
                        <label for="filterStatus" class="text-[10px] font-semibold text-gray-400 block mb-1">Status
                            peminjaman</label>
                        <select id="filterStatus"
                            class="w-full appearance-none bg-white border border-gray-200 text-gray-700 text-xs font-semibold py-2.5 pl-3 pr-8 rounded-xl focus:outline-none focus:ring-1 focus:ring-[#006A4E] cursor-pointer">
                            <option value="Semua">Semua</option>
                            <option value="Menunggu">Menunggu</option>
                            <option value="Disetujui">Disetujui</option>
                            <option value="Ditolak">Ditolak</option>
                        </select>
                        <i
                            class="fa-solid fa-chevron-down absolute right-3 bottom-3 text-gray-400 text-[10px] pointer-events-none"></i>
                    </div>
                </div>

            </div>

            <!-- Main Calendar Section (Calendar Grid + Selected Day Details) -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

                <!-- Left: Full Calendar View (Span 2) -->
                <div
                    class="lg:col-span-2 bg-white rounded-2xl border border-gray-100 p-6 shadow-[0_2px_12px_rgba(0,0,0,0.02)] space-y-6">

                    <!-- Calendar Header Controls -->
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div>
                            <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Bulan</span>
                            <h2 id="calendarTitle" class="text-xl font-bold text-gray-800">Memuat...</h2>
                        </div>

                        <div class="flex items-center gap-2">
                            <button type="button" id="prevMonth"
                                class="px-3.5 py-2 border border-gray-200 rounded-xl text-xs font-semibold text-gray-600 hover:bg-gray-50 transition-all">
                                &lt; Sebelumnya
                            </button>
                            <button type="button" id="todayBtn"
                                class="px-3.5 py-2 bg-emerald-50 border border-emerald-300 text-[#006A4E] rounded-xl text-xs font-bold hover:bg-emerald-100 transition-all">
                                Hari ini
                            </button>
                            <button type="button" id="nextMonth"
                                class="px-3.5 py-2 border border-gray-200 rounded-xl text-xs font-semibold text-gray-600 hover:bg-gray-50 transition-all">
                                Berikutnya &gt;
                            </button>
                        </div>
                    </div>

                    <!-- Calendar Grid Table -->
                    <div class="w-full border-t border-gray-100 pt-4">

                        <!-- Days of Week Header -->
                        <div class="grid grid-cols-7 text-center text-xs font-bold text-gray-400 mb-3">
                            <div>Min</div>
                            <div>Sen</div>
                            <div>Sel</div>
                            <div>Rab</div>
                            <div class="text-[#006A4E]">Kam</div>
                            <div>Jum</div>
                            <div>Sab</div>
                        </div>

                        <!-- Calendar Days Grid (Dirender otomatis via JavaScript) -->
                        <div id="calendarGrid"
                            class="grid grid-cols-7 gap-1 sm:gap-2 text-center text-xs font-semibold"></div>

                    </div>

                </div>

                <!-- Right: Selected Day Events Details Panel (Span 1) -->
                <div
                    class="bg-white rounded-2xl border border-gray-100 p-6 shadow-[0_2px_12px_rgba(0,0,0,0.02)] flex flex-col justify-between">
                    <div>
                        <!-- Header Panel -->
                        <div class="flex items-center justify-between pb-4 border-b border-gray-100 mb-4">
                            <div>
                                <span class="text-[10px] font-bold text-gray-400 uppercase">Detail tanggal</span>
                                <h3 id="selectedDateTitle" class="font-bold text-gray-800 text-sm mt-0.5">-</h3>
                            </div>
                            <span id="eventCountBadge"
                                class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-100 text-amber-700">
                                0 acara
                            </span>
                        </div>

                        <!-- Event List Cards (Dirender otomatis via JavaScript) -->
                        <div id="eventList" class="space-y-3.5 max-h-[520px] overflow-y-auto pr-1">
                            <p class="text-xs text-gray-400 text-center py-8">Memuat data peminjaman...</p>
                        </div>
                    </div>
                </div>

            </div>

        </main>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', async () => {
            const namaBulan = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
            const namaHari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

            let rawEventsData = {};
            let currentDate = new Date();
            let selectedDateStr = formatDate(currentDate);

            const filterJenisEl = document.getElementById('filterJenis');
            const filterStatusEl = document.getElementById('filterStatus');

            function formatDate(date) {
                const y = date.getFullYear();
                const m = String(date.getMonth() + 1).padStart(2, '0');
                const d = String(date.getDate()).padStart(2, '0');
                return `${y}-${m}-${d}`;
            }

            // 1. Ambil data peminjaman dari database via Laravel Controller
            try {
                const res = await fetch("{{ route('kalender.events') }}", {
                    headers: { 'Accept': 'application/json' }
                });
                const json = await res.json();

                if (!res.ok || json.error) {
                    throw new Error(json.message || 'Gagal memuat data kalender');
                }

                rawEventsData = json;

                // Jika hari ini tidak memiliki jadwal namun database memiliki jadwal, arahkan ke jadwal terbaru
                const dates = Object.keys(rawEventsData).sort();
                if (dates.length > 0 && !rawEventsData[selectedDateStr]) {
                    selectedDateStr = dates[dates.length - 1];
                    const [y, m, d] = selectedDateStr.split('-').map(Number);
                    currentDate = new Date(y, m - 1, d);
                }
            } catch (err) {
                console.error('Error mengambil data kalender:', err);
                document.getElementById('eventList').innerHTML =
                    `<p class="text-xs text-red-500 text-center py-8">Gagal memuat data: ${err.message}</p>`;
            }

            // 2. Terapkan filter dropdown & hitung ulang kartu metrik
            function getFilteredData() {
                const jenisVal = filterJenisEl.value;
                const statusVal = filterStatusEl.value;

                const filtered = {};
                let totalAktif = 0;
                let countMenunggu = 0;
                let countDisetujui = 0;
                let countDitolak = 0;

                for (const [tgl, items] of Object.entries(rawEventsData)) {
                    const matched = items.filter(ev => {
                        const matchJenis = jenisVal === 'Semua' || ev.jenis_aset === jenisVal;
                        const matchStatus = statusVal === 'Semua' || ev.status === statusVal;
                        return matchJenis && matchStatus;
                    });

                    if (matched.length > 0) {
                        filtered[tgl] = matched;
                        matched.forEach(ev => {
                            if (ev.status !== 'Ditolak') totalAktif++;
                            if (ev.status === 'Menunggu') countMenunggu++;
                            if (ev.status === 'Disetujui') countDisetujui++;
                            if (ev.status === 'Ditolak') countDitolak++;
                        });
                    }
                }

                document.getElementById('statTotal').textContent = totalAktif;
                document.getElementById('statMenunggu').textContent = countMenunggu;
                document.getElementById('statDisetujui').textContent = countDisetujui;
                document.getElementById('statDitolak').textContent = countDitolak;

                return filtered;
            }

            // 3. Render Grid Kalender
            function renderAll() {
                const filteredData = getFilteredData();
                const year = currentDate.getFullYear();
                const month = currentDate.getMonth();
                const todayStr = formatDate(new Date());

                document.getElementById('calendarTitle').textContent = `${namaBulan[month]} ${year}`;

                const firstDay = new Date(year, month, 1).getDay();
                const daysInMonth = new Date(year, month + 1, 0).getDate();
                const grid = document.getElementById('calendarGrid');
                grid.innerHTML = '';

                // Slot kosong sebelum tanggal 1
                for (let i = 0; i < firstDay; i++) {
                    grid.innerHTML += `<div class="p-2 min-h-[50px] sm:min-h-[64px]"></div>`;
                }

                // Tanggal 1 s/d akhir bulan
                for (let day = 1; day <= daysInMonth; day++) {
                    const dateStr = `${year}-${String(month + 1).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
                    const dayEvents = filteredData[dateStr] || [];
                    const isSelected = dateStr === selectedDateStr;
                    const isToday = dateStr === todayStr;

                    // Indikator titik status (maks 3 titik + "+N")
                    let indicatorHtml = '';
                    if (dayEvents.length > 0) {
                        const dots = dayEvents.slice(0, 3).map(ev => {
                            const dotColor = ev.status === 'Disetujui'
                                ? 'bg-emerald-500'
                                : (ev.status === 'Ditolak' ? 'bg-red-500' : 'bg-amber-500');
                            return `<span class="w-1.5 h-1.5 rounded-full ${dotColor}"></span>`;
                        }).join('');

                        const extra = dayEvents.length > 3
                            ? `<span class="text-[9px] ${isSelected ? 'text-[#006A4E]' : 'text-gray-400'} font-bold">+${dayEvents.length - 3}</span>`
                            : '';

                        indicatorHtml = `<div class="flex items-center justify-center gap-1 mt-1">${dots}${extra}</div>`;
                    }

                    const wrapperClass = isSelected
                        ? 'bg-emerald-50/80 border-2 border-[#006A4E] rounded-xl text-[#006A4E]'
                        : 'border border-transparent hover:bg-gray-50 rounded-xl text-gray-800';

                    const numberHtml = isToday
                        ? `<span class="w-6 h-6 mx-auto rounded-full bg-red-500 text-white flex items-center justify-center font-bold text-xs">${day}</span>`
                        : `<span class="${isSelected ? 'font-bold text-[#006A4E]' : ''}">${day}</span>`;

                    const cell = document.createElement('button');
                    cell.type = 'button';
                    cell.className = `p-2 min-h-[50px] sm:min-h-[64px] flex flex-col items-center justify-between transition-all ${wrapperClass}`;
                    cell.innerHTML = `${numberHtml}${indicatorHtml}`;

                    cell.addEventListener('click', () => {
                        selectedDateStr = dateStr;
                        renderAll();
                    });

                    grid.appendChild(cell);
                }

                renderDetail(selectedDateStr, filteredData);
            }

            // 4. Render Panel Detail Tanggal (Kanan)
            function renderDetail(dateStr, filteredData) {
                const [y, m, d] = dateStr.split('-').map(Number);
                const dateObj = new Date(y, m - 1, d);
                document.getElementById('selectedDateTitle').textContent = `${namaHari[dateObj.getDay()]}, ${d} ${namaBulan[m - 1]} ${y}`;

                const list = filteredData[dateStr] || [];
                document.getElementById('eventCountBadge').textContent = `${list.length} acara`;

                const container = document.getElementById('eventList');
                if (list.length === 0) {
                    container.innerHTML = `<p class="text-xs text-gray-400 text-center py-8">Tidak ada jadwal peminjaman pada tanggal ini.</p>`;
                    return;
                }

                container.innerHTML = list.map(ev => {
                    const isApproved = ev.status === 'Disetujui';
                    const isRejected = ev.status === 'Ditolak';

                    const borderColor = isApproved
                        ? 'border-l-emerald-500'
                        : (isRejected ? 'border-l-red-500' : 'border-l-amber-500');

                    const badgeColor = isApproved
                        ? 'bg-emerald-100 text-emerald-700'
                        : (isRejected ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-700');

                    const assetIcon = ev.jenis_aset === 'Ruangan'
                        ? 'fa-regular fa-building'
                        : 'fa-solid fa-box-archive';

                    return `
                        <div class="bg-[#F8FAFC] rounded-2xl p-4 border-l-4 ${borderColor} text-xs space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-bold text-gray-800 text-xs">${ev.kode}</span>
                                <span class="px-2 py-0.5 ${badgeColor} text-[10px] font-bold rounded-md">${ev.status}</span>
                            </div>
                            <p class="text-gray-600 font-medium text-[11px]">${ev.peminjam} - ${ev.nama_aset}</p>
                            <div class="space-y-1 text-gray-400 text-[11px] pt-1">
                                <p class="flex items-center gap-2"><i class="fa-regular fa-clock w-3.5"></i> ${ev.jam_mulai} - ${ev.jam_selesai}</p>
                                <p class="flex items-center gap-2"><i class="${assetIcon} w-3.5"></i> ${ev.jenis_aset}</p>
                                <p class="flex items-center gap-2"><i class="fa-solid fa-circle-info w-3.5"></i> ${ev.keterangan}</p>
                            </div>
                        </div>
                    `;
                }).join('');
            }

            // 5. Event Listeners Navigasi & Filter
            document.getElementById('prevMonth').addEventListener('click', () => {
                currentDate.setMonth(currentDate.getMonth() - 1);
                renderAll();
            });

            document.getElementById('nextMonth').addEventListener('click', () => {
                currentDate.setMonth(currentDate.getMonth() + 1);
                renderAll();
            });

            document.getElementById('todayBtn').addEventListener('click', () => {
                currentDate = new Date();
                selectedDateStr = formatDate(currentDate);
                renderAll();
            });

            filterJenisEl.addEventListener('change', renderAll);
            filterStatusEl.addEventListener('change', renderAll);

            // Export CSV (Excel)
            document.getElementById('exportExcelBtn').addEventListener('click', () => {
                const filteredData = getFilteredData();
                let csv = 'Tanggal,Kode,Peminjam,Aset,Jenis,Jam Mulai,Jam Selesai,Status,Keterangan\n';
                for (const [tgl, items] of Object.entries(filteredData)) {
                    items.forEach(ev => {
                        csv += `"${tgl}","${ev.kode}","${ev.peminjam}","${ev.nama_aset}","${ev.jenis_aset}","${ev.jam_mulai}","${ev.jam_selesai}","${ev.status}","${String(ev.keterangan).replace(/"/g, '""')}"\n`;
                    });
                }
                const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
                const link = document.createElement('a');
                link.href = URL.createObjectURL(blob);
                link.download = `kalender_peminjaman_kepala_${formatDate(new Date())}.csv`;
                link.click();
            });

            renderAll();
        });
    </script>

</body>

</html>