<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Admin - Kepala SBUM</title>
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
                <button class="md:hidden text-gray-500 hover:text-gray-700">
                    <i class="fa-solid fa-bars text-xl"></i>
                </button>
            </div>

            <!-- Profile User -->
            @include('components.profile-dropdown')
        </header>

        <!-- MAIN CONTENT AREA -->
        <main class="p-6 md:p-10 space-y-6 flex-grow overflow-y-auto">

            <!-- Breadcrumb, Header Title & Button Tambah Admin -->
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div>
                    <nav class="flex text-xs text-gray-400 gap-1.5 mb-2">
                        <a href="{{ route('kepala.dashboard') }}" class="hover:text-gray-600">Dashboard</a>
                        <span>&gt;</span>
                        <span class="text-[#006A4E] font-semibold">Kelola Admin</span>
                    </nav>
                    <h1 class="text-2xl md:text-3xl font-bold text-gray-800">Kelola Admin</h1>
                    <p class="text-xs text-gray-500 mt-1">
                        Kelola hak akses, tambah admin baru, perbarui status, dan hapus akun
                    </p>
                </div>

                <!-- Link ke Halaman Tambah Admin -->
                <a href="{{ route('admin.create.kepala') }}"
                    class="bg-[#006A4E] hover:bg-[#004D39] text-white text-xs font-bold px-5 py-3 rounded-xl transition-all flex items-center gap-2 shadow-sm shrink-0 self-start md:self-auto">
                    <i class="fa-solid fa-plus text-xs"></i> Tambah Admin Baru
                </a>
            </div>

            <!-- Alert Success / Error Message -->
            @if(session('success'))
                <div
                    class="bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs p-4 rounded-xl flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <i class="fa-solid fa-circle-check text-emerald-600"></i>
                        <span>{{ session('success') }}</span>
                    </div>
                </div>
            @endif
            @if(session('error'))
                <div
                    class="bg-red-50 border border-red-200 text-red-800 text-xs p-4 rounded-xl flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <i class="fa-solid fa-circle-exclamation text-red-600"></i>
                        <span>{{ session('error') }}</span>
                    </div>
                </div>
            @endif
            @if($errors->any())
                <div
                    class="bg-red-50 border border-red-200 text-red-800 text-xs p-4 rounded-xl flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <i class="fa-solid fa-circle-exclamation text-red-600"></i>
                        <span>{{ $errors->first() }}</span>
                    </div>
                </div>
            @endif

            <!-- Overview Cards (Hasil Hitung Dinamis Database) -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">

                <!-- Card 1: Total Pengguna Aktif -->
                <div
                    class="bg-white p-5 rounded-2xl border border-gray-100 shadow-[0_2px_10px_rgba(0,0,0,0.02)] flex flex-col justify-between">
                    <div>
                        <span class="text-[10px] font-bold text-gray-400 tracking-wider uppercase">Total Pengguna
                            Aktif</span>
                        <div class="flex items-baseline gap-2 mt-2">
                            <span class="text-3xl font-bold text-gray-800">{{ $totalActive }}</span>
                            <span class="text-xs text-gray-400 font-medium">Akun</span>
                        </div>
                    </div>
                </div>

                <!-- Card 2: PIC Laboratorium -->
                <div
                    class="bg-white p-5 rounded-2xl border border-gray-100 shadow-[0_2px_10px_rgba(0,0,0,0.02)] flex flex-col justify-between">
                    <div>
                        <span class="text-[10px] font-bold text-gray-400 tracking-wider uppercase">PIC
                            Laboratorium</span>
                        <div class="flex items-baseline gap-2 mt-2">
                            <span class="text-3xl font-bold text-gray-800">{{ $picCount }}</span>
                            <span class="text-xs text-gray-400 font-medium">PIC</span>
                        </div>
                    </div>
                </div>

                <!-- Card 3: Dosen Pembina -->
                <div
                    class="bg-white p-5 rounded-2xl border border-gray-100 shadow-[0_2px_10px_rgba(0,0,0,0.02)] flex flex-col justify-between">
                    <div>
                        <span class="text-[10px] font-bold text-gray-400 tracking-wider uppercase">Dosen Pembina</span>
                        <div class="flex items-baseline gap-2 mt-2">
                            <span class="text-3xl font-bold text-gray-800">{{ $lecturerCount }}</span>
                            <span class="text-xs text-gray-400 font-medium">Dosen</span>
                        </div>
                    </div>
                </div>

                <!-- Card 4: Akun Nonaktif / Suspend -->
                <div
                    class="bg-white p-5 rounded-2xl border border-gray-100 shadow-[0_2px_10px_rgba(0,0,0,0.02)] border-l-4 border-l-amber-500 flex flex-col justify-between">
                    <div>
                        <span class="text-[10px] font-bold text-gray-400 tracking-wider uppercase">Akun Nonaktif /
                            Suspend</span>
                        <div class="flex items-baseline gap-2 mt-2">
                            <span class="text-3xl font-bold text-gray-800">{{ $inactiveCount }}</span>
                            <span class="text-xs text-gray-400 font-medium">Akun</span>
                        </div>
                    </div>
                </div>

            </div>

            <!-- Table Container: Daftar Administrator & Otoritas -->
            <div class="bg-white rounded-2xl border border-gray-100 shadow-[0_2px_12px_rgba(0,0,0,0.02)] p-6 space-y-6">

                <!-- Table Header & Search Input -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <h2 class="font-bold text-gray-800 text-base">Daftar Administrator &amp; Otoritas</h2>

                    <form action="{{ route('admin.kepala') }}" method="GET" class="relative w-full sm:w-80">
                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-gray-400">
                            <i class="fa-solid fa-magnifying-glass text-xs"></i>
                        </span>
                        <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama atau NIP..."
                            class="w-full pl-9 pr-4 py-2.5 bg-[#F8FAFC] border border-gray-100 rounded-xl text-xs text-gray-700 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-[#006A4E] transition-all">
                    </form>
                </div>

                <!-- Data Table Dinamis -->
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr
                                class="text-[10px] font-bold text-gray-400 uppercase tracking-wider border-b border-gray-100 pb-3">
                                <th class="pb-3 font-semibold">PENGGUNA &amp; NIP</th>
                                <th class="pb-3 font-semibold">ROLE / PERAN</th>
                                <th class="pb-3 font-semibold">STATUS</th>
                                <th class="pb-3 font-semibold text-right pr-4">AKSI</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-50 text-xs">

                            @forelse($admins as $admin)
                                @php
                                    $adminPk = $admin->id_number ?? $admin->id;
                                    $isActiveVal = isset($admin->is_active) ? (int) $admin->is_active : 1;
                                    $roleRaw = strtolower($admin->role ?? '');
                                    [$roleLabel, $roleBadgeClass] = match ($roleRaw) {
                                        'kepala' => ['Kepala SBUM', 'bg-purple-50 text-purple-700 border border-purple-100'],
                                        'admin' => ['Admin SBUM', 'bg-blue-50 text-blue-700 border border-blue-100'],
                                        'pic' => ['PIC Lab', 'bg-amber-50 text-amber-700 border border-amber-100'],
                                        'lecturer' => ['PJ / Dosen Pembina', 'bg-teal-50 text-teal-700 border border-teal-100'],
                                        default => [ucfirst($admin->role ?? '-'), 'bg-gray-100 text-gray-600'],
                                    };
                                @endphp
                                <tr class="hover:bg-gray-50/50 transition-colors">
                                    <td class="py-4">
                                        <div class="flex items-center gap-3">
                                            <!-- Avatar Otomatis dari Nama -->
                                            <img src="https://ui-avatars.com/api/?name={{ urlencode($admin->name) }}&background=006A4E&color=fff&bold=true"
                                                alt="{{ $admin->name }}" class="w-10 h-10 rounded-full object-cover">
                                            <div>
                                                <h3 class="font-bold text-gray-800 text-xs">{{ $admin->name }}</h3>
                                                <p class="text-[11px] text-gray-400 font-medium">NIP:
                                                    {{ $admin->id_number }}
                                                </p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-4">
                                        <span
                                            class="inline-flex items-center px-3 py-1 rounded-full text-[10px] font-bold {{ $roleBadgeClass }}">
                                            {{ $roleLabel }}
                                        </span>
                                    </td>
                                    <td class="py-4">
                                        @if($isActiveVal === 0)
                                            <span
                                                class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[10px] font-bold bg-rose-50 text-rose-600">
                                                <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span> Nonaktif
                                            </span>
                                        @else
                                            <span
                                                class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[10px] font-bold bg-[#DCFCE7] text-[#15803D]">
                                                <span class="w-1.5 h-1.5 rounded-full bg-[#15803D]"></span> Aktif
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-4 text-right pr-2">
                                        <div class="flex items-center justify-end gap-2">
                                            <button type="button"
                                                onclick="openEditModal('{{ $adminPk }}', '{{ addslashes($admin->name) }}', '{{ addslashes($admin->id_number) }}', '{{ $isActiveVal }}')"
                                                class="bg-[#FF6B35] hover:bg-[#e05825] text-white text-[11px] font-bold px-3.5 py-1.5 rounded-xl transition-all flex items-center gap-1.5 shadow-sm">
                                                <i class="fa-solid fa-pen text-[10px]"></i> Edit
                                            </button>
                                            <button type="button"
                                                onclick="openDeleteModal('{{ $adminPk }}', '{{ addslashes($admin->name) }}', '{{ addslashes($admin->id_number) }}')"
                                                class="bg-[#F04438] hover:bg-[#d93226] text-white text-[11px] font-bold px-3.5 py-1.5 rounded-xl transition-all flex items-center gap-1.5 shadow-sm">
                                                <i class="fa-regular fa-trash-can text-[10px]"></i> Hapus
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center py-8 text-gray-400 text-xs">
                                        Belum ada data administrator atau data tidak ditemukan.
                                    </td>
                                </tr>
                            @endforelse

                        </tbody>
                    </table>
                </div>

                <!-- Footer Pagination Dinamis -->
                <div class="flex flex-col sm:flex-row items-center justify-between gap-4 pt-2 border-t border-gray-50">
                    <p class="text-xs text-gray-400">
                        Menampilkan <strong class="text-gray-700">{{ $admins->firstItem() ?? 0 }} -
                            {{ $admins->lastItem() ?? 0 }}</strong> dari <strong
                            class="text-gray-700">{{ $admins->total() }}</strong> pengguna
                    </p>
                    <div>
                        {{ $admins->links() }}
                    </div>
                </div>

            </div>

        </main>
    </div>

    <!-- MODAL EDIT STATUS ADMIN -->
    <div id="editModal"
        class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-[2px] p-4">
        <div class="bg-white w-full max-w-md rounded-2xl shadow-2xl border border-gray-100 overflow-hidden">
            <!-- Header -->
            <div class="px-6 py-4 bg-orange-50/70 border-b border-orange-100 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl bg-[#FF6B35] text-white flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-pen text-xs"></i>
                    </div>
                    <div>
                        <h3 class="font-bold text-gray-800 text-sm">Edit Status Admin</h3>
                        <p id="editModalSubtitle" class="text-[11px] font-medium text-[#FF6B35]"></p>
                    </div>
                </div>
                <button type="button" onclick="closeEditModal()"
                    class="w-8 h-8 rounded-lg flex items-center justify-center text-gray-400 hover:text-gray-600 hover:bg-white/80 transition">
                    <i class="fa-solid fa-xmark text-sm"></i>
                </button>
            </div>

            <!-- Form Body -->
            <form id="editAdminForm" method="POST" action="" class="p-6 space-y-4 text-xs">
                @csrf
                @method('PUT')

                <div>
                    <label for="editName" class="flex items-center justify-between font-semibold text-gray-700 mb-1.5">
                        <span>Nama Lengkap</span>
                        <span class="text-[10px] font-medium text-gray-400 flex items-center gap-1">
                        </span>
                    </label>
                    <input type="text" id="editName" readonly disabled
                        class="w-full rounded-xl bg-gray-100 border border-gray-200 px-3.5 py-2.5 text-gray-500 cursor-not-allowed">
                </div>

                <div>
                    <label for="editIdNumber"
                        class="flex items-center justify-between font-semibold text-gray-700 mb-1.5">
                        <span>NIP / NIM</span>
                        <span class="text-[10px] font-medium text-gray-400 flex items-center gap-1">
                        </span>
                    </label>
                    <input type="text" id="editIdNumber" readonly disabled
                        class="w-full rounded-xl bg-gray-100 border border-gray-200 px-3.5 py-2.5 text-gray-500 cursor-not-allowed">
                    <p class="text-[10px] text-gray-400 mt-1">
                        Nama dan NIP/NIM hanya dapat diubah oleh pemilik akun melalui menu Profil.
                    </p>
                </div>

                <div>
                    <label for="editStatus" class="block font-semibold text-gray-700 mb-1.5">
                        Status Akun <span class="text-red-500">*</span>
                    </label>
                    <select id="editStatus" name="is_active"
                        class="w-full rounded-xl bg-gray-50 border border-gray-200 px-3.5 py-2.5 text-gray-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#006A4E]/30 focus:border-[#006A4E] transition cursor-pointer">
                        <option value="1">Aktif</option>
                        <option value="0">Nonaktif / Suspend</option>
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-3 pt-2 border-t border-gray-100">
                    <button type="button" onclick="closeEditModal()"
                        class="w-full py-2.5 rounded-xl border border-gray-200 text-gray-600 hover:bg-gray-50 font-semibold transition">
                        Batal
                    </button>
                    <button type="submit"
                        class="w-full py-2.5 rounded-xl bg-[#006A4E] hover:bg-[#004D39] text-white font-semibold shadow-sm transition flex items-center justify-center gap-2">
                        <i class="fa-solid fa-floppy-disk text-[11px]"></i>
                        <span>Simpan Perubahan</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL KONFIRMASI HAPUS ADMIN -->
    <div id="deleteModal"
        class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-[2px] p-4">
        <div class="bg-white w-full max-w-sm rounded-2xl shadow-2xl border border-gray-100 overflow-hidden">
            <!-- Header -->
            <div class="px-6 py-4 bg-red-50/70 border-b border-red-100 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl bg-[#F04438] text-white flex items-center justify-center shrink-0">
                        <i class="fa-regular fa-trash-can text-xs"></i>
                    </div>
                    <div>
                        <h3 class="font-bold text-gray-800 text-sm">Konfirmasi Hapus</h3>
                        <p class="text-[11px] font-medium text-red-600">Tindakan tidak dapat dibatalkan</p>
                    </div>
                </div>
                <button type="button" onclick="closeDeleteModal()"
                    class="w-8 h-8 rounded-lg flex items-center justify-center text-gray-400 hover:text-gray-600 hover:bg-white/80 transition">
                    <i class="fa-solid fa-xmark text-sm"></i>
                </button>
            </div>

            <!-- Form Body -->
            <form id="deleteAdminForm" method="POST" action="" class="p-6 space-y-4 text-xs">
                @csrf
                @method('DELETE')

                <p class="text-gray-600 leading-relaxed">
                    Apakah Anda yakin ingin menghapus akun admin
                    <strong id="deleteAdminName" class="text-gray-900"></strong>
                    (NIP: <strong id="deleteAdminNip" class="text-gray-900"></strong>)?
                </p>

                <div class="grid grid-cols-2 gap-3 pt-2 border-t border-gray-100">
                    <button type="button" onclick="closeDeleteModal()"
                        class="w-full py-2.5 rounded-xl border border-gray-200 text-gray-600 hover:bg-gray-50 font-semibold transition">
                        Batal
                    </button>
                    <button type="submit"
                        class="w-full py-2.5 rounded-xl bg-[#F04438] hover:bg-[#d93226] text-white font-semibold shadow-sm transition flex items-center justify-center gap-2">
                        <i class="fa-regular fa-trash-can text-[11px]"></i>
                        <span>Ya, Hapus</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const adminBaseUrl = "{{ url('/kepala/kelola-admin') }}";

        function openEditModal(id, name, idNumber, isActive) {
            document.getElementById('editAdminForm').action = `${adminBaseUrl}/${encodeURIComponent(id)}`;
            document.getElementById('editModalSubtitle').textContent = `${name} (${idNumber})`;
            document.getElementById('editName').value = name;
            document.getElementById('editIdNumber').value = idNumber;
            document.getElementById('editStatus').value = isActive;

            const modal = document.getElementById('editModal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeEditModal() {
            const modal = document.getElementById('editModal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        function openDeleteModal(id, name, idNumber) {
            document.getElementById('deleteAdminForm').action = `${adminBaseUrl}/${encodeURIComponent(id)}`;
            document.getElementById('deleteAdminName').textContent = name;
            document.getElementById('deleteAdminNip').textContent = idNumber;

            const modal = document.getElementById('deleteModal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeDeleteModal() {
            const modal = document.getElementById('deleteModal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        document.addEventListener('DOMContentLoaded', () => {
            document.getElementById('editModal')?.addEventListener('click', (e) => {
                if (e.target.id === 'editModal') closeEditModal();
            });
            document.getElementById('deleteModal')?.addEventListener('click', (e) => {
                if (e.target.id === 'deleteModal') closeDeleteModal();
            });
        });
    </script>

</body>

</html>