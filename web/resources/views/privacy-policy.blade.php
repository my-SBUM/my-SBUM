<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kebijakan Privasi - mySBUM Polibatam</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
        }
    </style>
</head>

<body class="min-h-screen bg-slate-50 text-slate-800 antialiased">
    <header class="bg-white border-b border-slate-200">
        <div class="max-w-3xl mx-auto px-6 py-4 flex items-center justify-between">
            <a href="{{ route('login') }}" class="text-base font-bold text-slate-900 tracking-tight">
                mySBUM Polibatam
            </a>
            <a href="{{ route('login') }}" class="text-sm font-medium text-blue-700 hover:text-blue-800">
                Masuk
            </a>
        </div>
    </header>

    <main class="max-w-3xl mx-auto px-6 py-10">
        <article class="bg-white border border-slate-200 rounded-2xl p-6 sm:p-10 space-y-6">
            <header class="border-b border-slate-200 pb-6">
                <h1 class="text-2xl sm:text-3xl font-bold text-slate-900 tracking-tight">
                    Kebijakan Privasi
                </h1>
                <p class="text-sm text-slate-500 mt-2">
                    Berlaku sejak: 17 Desember 2026 &middot; Layanan Web &amp; Aplikasi Mobile mySBUM
                </p>
            </header>

            <section class="space-y-2 text-sm leading-relaxed text-slate-700">
                <h2 class="text-base font-semibold text-slate-900">1. Ruang Lingkup</h2>
                <p>
                    Kebijakan Privasi ini menjelaskan bagaimana <strong>mySBUM Polibatam</strong>
                    (pengelola layanan peminjaman ruangan dan peralatan Subbagian Umum / SBUM
                    Politeknik Negeri Batam) mengumpulkan, menggunakan, dan melindungi informasi
                    pengguna pada situs web <code>mysbum.site</code> serta aplikasi seluler mySBUM.
                </p>
            </section>

            <section class="space-y-2 text-sm leading-relaxed text-slate-700">
                <h2 class="text-base font-semibold text-slate-900">2. Data yang Dikumpulkan</h2>
                <ul class="list-disc pl-5 space-y-1.5">
                    <li>
                        <strong>Data Akun &amp; Identitas:</strong> nomor identitas (NIM/NIP), nama lengkap,
                        alamat email, nomor telepon, program studi/departemen, peran pengguna, serta foto
                        profil (opsional).
                    </li>
                    <li>
                        <strong>Data Kredensial:</strong> kata sandi yang disimpan dalam bentuk terenkripsi
                        (hash) dan token sesi autentikasi yang disimpan secara aman di perangkat.
                    </li>
                    <li>
                        <strong>Data Aktivitas Peminjaman:</strong> rincian pengajuan peminjaman ruangan
                        dan peralatan, nama kegiatan, jadwal penggunaan, catatan, penanggung jawab, status
                        persetujuan, serta lampiran dokumen PDF (opsional).
                    </li>
                </ul>
            </section>

            <section class="space-y-2 text-sm leading-relaxed text-slate-700">
                <h2 class="text-base font-semibold text-slate-900">3. Tujuan Penggunaan Data</h2>
                <ul class="list-disc pl-5 space-y-1.5">
                    <li>Memverifikasi akun dan mengelola akses masuk pengguna pada aplikasi web dan seluler.</li>
                    <li>Memproses pengajuan, persetujuan, pembatalan, dan riwayat peminjaman ruangan maupun peralatan.</li>
                    <li>Menampilkan notifikasi status pengajuan kepada peminjam dan penanggung jawab terkait.</li>
                    <li>Menjaga keamanan sistem dan mencegah penyalahgunaan layanan.</li>
                </ul>
            </section>

            <section class="space-y-2 text-sm leading-relaxed text-slate-700">
                <h2 class="text-base font-semibold text-slate-900">4. Penyimpanan &amp; Keamanan Data</h2>
                <p>
                    Seluruh komunikasi antara aplikasi seluler dan server <code>mysbum.site</code>
                    dilindungi menggunakan enkripsi HTTPS/TLS. Token sesi pada perangkat disimpan
                    menggunakan penyimpanan terenkripsi lokal. Aplikasi mySBUM tidak menampilkan iklan
                    dan tidak menjual, menyewakan, atau membagikan data pribadi pengguna kepada pihak
                    ketiga di luar keperluan operasional layanan peminjaman SBUM.
                </p>
            </section>

            <section class="space-y-2 text-sm leading-relaxed text-slate-700">
                <h2 class="text-base font-semibold text-slate-900">5. Hak Pengguna &amp; Penghapusan Data</h2>
                <p>
                    Pengguna dapat memperbarui data profil, foto profil, dan kata sandi langsung melalui
                    menu profil pada aplikasi. Untuk permintaan koreksi data identitas atau penonaktifan
                    maupun penghapusan akun beserta data terkait, pengguna dapat menghubungi administrator
                    layanan SBUM Politeknik Negeri Batam melalui saluran resmi kampus atau pengelola
                    <code>mysbum.site</code>.
                </p>
            </section>

            <section class="space-y-2 text-sm leading-relaxed text-slate-700">
                <h2 class="text-base font-semibold text-slate-900">6. Perubahan Kebijakan</h2>
                <p>
                    Kebijakan Privasi ini dapat diperbarui sewaktu-waktu sesuai perkembangan layanan.
                    Versi terbaru akan selalu dipublikasikan pada halaman ini beserta tanggal berlaku
                    terkini.
                </p>
            </section>
        </article>
    </main>
</body>

</html>
