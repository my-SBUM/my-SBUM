<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Penghapusan Akun - mySBUM Polibatam</title>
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
            <div class="flex items-center gap-4 text-sm font-medium">
                <a href="{{ route('privacy-policy') }}" class="text-slate-600 hover:text-slate-900">
                    Kebijakan Privasi
                </a>
                <a href="{{ route('login') }}" class="text-blue-700 hover:text-blue-800">
                    Masuk
                </a>
            </div>
        </div>
    </header>

    <main class="max-w-3xl mx-auto px-6 py-10">
        <article class="bg-white border border-slate-200 rounded-2xl p-6 sm:p-10 space-y-6">
            <header class="border-b border-slate-200 pb-6">
                <h1 class="text-2xl sm:text-3xl font-bold text-slate-900 tracking-tight">
                    Permintaan Penghapusan Akun &amp; Data
                </h1>
                <p class="text-sm text-slate-500 mt-2">
                    Aplikasi &amp; Layanan: <strong>mySBUM Polibatam</strong> (Subbagian Umum Politeknik Negeri Batam)
                </p>
            </header>

            <section class="space-y-2 text-sm leading-relaxed text-slate-700">
                <h2 class="text-base font-semibold text-slate-900">1. Langkah Mengajukan Penghapusan Akun</h2>
                <p>
                    Pengguna aplikasi seluler dan web <strong>mySBUM Polibatam</strong> dapat mengajukan
                    penghapusan akun beserta data terkait melalui langkah berikut:
                </p>
                <ol class="list-decimal pl-5 space-y-1.5">
                    <li>Pastikan tidak ada pengajuan peminjaman ruangan atau peralatan yang masih aktif/berjalan.</li>
                    <li>
                        Kirim permintaan penghapusan akun ke administrator SBUM Politeknik Negeri Batam melalui
                        email ke <code>admin@mysbum.site</code> dengan subjek
                        <em>"Permintaan Hapus Akun mySBUM"</em>, atau hubungi langsung layanan SBUM kampus.
                    </li>
                    <li>Sertakan <strong>NIM/NIP</strong>, <strong>nama lengkap</strong>, dan <strong>alamat email</strong> yang terdaftar untuk verifikasi kepemilikan akun.</li>
                    <li>Tim administrator memverifikasi dan memproses penghapusan akun maksimal <strong>7 hari kerja</strong> setelah permintaan diterima.</li>
                </ol>
            </section>

            <section class="space-y-2 text-sm leading-relaxed text-slate-700">
                <h2 class="text-base font-semibold text-slate-900">2. Data yang Dihapus</h2>
                <ul class="list-disc pl-5 space-y-1.5">
                    <li>Informasi profil akun (nama lengkap, email, nomor telepon, dan foto profil).</li>
                    <li>Kredensial masuk (kata sandi terenkripsi) dan seluruh token sesi autentikasi aktif (Sanctum).</li>
                    <li>Notifikasi aplikasi yang terikat pada akun pengguna.</li>
                </ul>
            </section>

            <section class="space-y-2 text-sm leading-relaxed text-slate-700">
                <h2 class="text-base font-semibold text-slate-900">3. Data yang Disimpan &amp; Masa Retensi</h2>
                <p>
                    Catatan transaksi peminjaman yang sudah selesai, status persetujuan, serta log audit
                    administratif dapat disimpan secara terbatas untuk keperluan pertanggungjawaban aset
                    kampus paling lama <strong>1 tahun</strong> (atau sesuai ketentuan arsip institusi),
                    dan tidak lagi digunakan untuk akses masuk aplikasi.
                </p>
            </section>
        </article>
    </main>
</body>

</html>
