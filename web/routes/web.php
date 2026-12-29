<?php

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\KepalaController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Admin\KalenderController;
use App\Http\Controllers\Admin\KelolaRuanganController;
use App\Http\Controllers\Admin\KelolaPeralatanController;
use App\Http\Controllers\Pic\KelolaRuanganController as PicKelolaRuanganController;
use App\Http\Controllers\Pic\KelolaPeralatanController as PicKelolaPeralatanController;
use App\Http\Controllers\PenanggungJawab\PeralatanController;
use App\Http\Controllers\PenanggungJawab\RuanganController;
use App\Http\Controllers\PenanggungJawab\PersetujuanController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return redirect()->route('login');
});

// Route Publik / Guest (Pendaftaran & Login)
Route::get('/register', function () {
    return view('auth.register');
})->name('register');

Route::post('/register', [AuthController::class, 'registerStore'])->name('register.store');

Route::get('/login', function () {
    return view('auth.login');
})->name('login');

Route::get('/privacy-policy', function () {
    return view('privacy-policy');
})->name('privacy-policy');

Route::get('/delete-account', function () {
    return view('delete-account');
})->name('delete-account');

Route::post('/login', [AuthController::class, 'loginStore'])->name('login.store');

Route::get('/reset-password/{token}', function (string $token) {
    return view('auth.reset-password', [
        'token' => $token,
        'email' => request()->query('email'),
    ]);
})->name('password.reset');

Route::post('/reset-password', function (\Illuminate\Http\Request $request) {
    $request->validate([
        'token' => ['required', 'string'],
        'email' => ['required', 'email'],
        'password' => [
            'required',
            'string',
            'min:8',
            'confirmed',
            'regex:/^(?=.*[A-Za-z])(?=.*\d).+$/',
        ],
    ]);

    $status = Password::reset(
        $request->only('email', 'password', 'password_confirmation', 'token'),
        function ($user, string $password): void {
            $user->forceFill([
                'password' => Hash::make($password),
            ])->save();
        },
    );

    if ($status !== Password::PASSWORD_RESET) {
        return back()->withErrors([
            'email' => 'Tautan reset tidak valid atau sudah kedaluwarsa.',
        ]);
    }

    $mobileLoginLink = rtrim(
        (string) env('MOBILE_LOGIN_DEEP_LINK', 'mysbum://login'),
        '/',
    ).'?reset=success';

    return redirect()->away($mobileLoginLink);
})->name('password.update');

// Route Terproteksi (Wajib Login)
Route::middleware(['auth'])->group(function () {

    // Endpoint API JSON Data Kalender (Digunakan bersama oleh Kepala & Admin)
    Route::get('/kalender/events', [KalenderController::class, 'getEvents'])->name('kalender.events');

    // Endpoint Aksi Persetujuan (Setujui / Tolak Peminjaman)
    Route::post('/persetujuan/update-status', [PersetujuanController::class, 'updateStatus'])->name('persetujuan.update');

    // Endpoint untuk melihat berkas PDF lampiran peminjaman
    Route::get('/persetujuan/pdf/{source}/{id}', [PersetujuanController::class, 'lihatPdf'])->name('persetujuan.pdf');

    // Helper data real dashboard (dipakai bersama oleh PJ & PIC)
    $getDashboardData = function () {
        $perluDisetujui = 0;
        $totalRuangan = Schema::hasTable('ruangans') ? DB::table('ruangans')->count() : 0;
        $totalAlat = Schema::hasTable('alats') ? DB::table('alats')->count() : 0;
        $ruanganDipinjam = 0;
        $alatDipinjam = 0;
        $pengajuanTerbaru = collect();
        $aktivitasTerbaru = collect();

        $userCols = Schema::hasTable('users') ? Schema::getColumnListing('users') : [];
        $userPk = in_array('id_number', $userCols, true) ? 'id_number' : (in_array('id_user', $userCols, true) ? 'id_user' : 'id');
        $userNameCol = in_array('nama', $userCols, true) ? 'nama' : (in_array('name', $userCols, true) ? 'name' : 'name');

        // 1. Ambil data real dari tabel utama `peminjaman`
        if (Schema::hasTable('peminjaman')) {
            $perluDisetujui = DB::table('peminjaman')->where('status_persetujuan', 'menunggu')->count();
            $ruanganDipinjam = DB::table('peminjaman')->whereNotNull('id_ruangan')->whereIn('status_persetujuan', ['menunggu', 'disetujui'])->count();
            $alatDipinjam = DB::table('peminjaman')->whereNotNull('id_alat')->whereIn('status_persetujuan', ['menunggu', 'disetujui'])->count();

            $rows = DB::table('peminjaman')
                ->leftJoin('users as peminjam', 'peminjaman.id_peminjam', '=', "peminjam.{$userPk}")
                ->leftJoin('alats', 'peminjaman.id_alat', '=', 'alats.id_alat')
                ->leftJoin('users as pic_alat', 'alats.id_number_pic', '=', "pic_alat.{$userPk}")
                ->leftJoin('ruangans', 'peminjaman.id_ruangan', '=', 'ruangans.id_ruangan')
                ->leftJoin('users as pic_ruang', 'ruangans.id_number_pic', '=', "pic_ruang.{$userPk}")
                ->select(
                    'peminjaman.*',
                    "peminjam.{$userNameCol} as peminjam_nama",
                    'alats.name_alat as alat_nama',
                    "pic_alat.{$userNameCol} as pic_alat_nama",
                    'ruangans.name_ruangan as ruang_nama',
                    "pic_ruang.{$userNameCol} as pic_ruang_nama"
                )
                ->orderByDesc('peminjaman.id_peminjaman')
                ->limit(5)
                ->get();

            foreach ($rows as $row) {
                $isRuangan = !is_null($row->id_ruangan);
                $tglRaw = $row->hari_tanggal ?? $row->tanggal_mulai ?? $row->created_at;
                $statusRaw = strtolower($row->status_persetujuan ?? 'menunggu');

                $pengajuanTerbaru->push([
                    'is_ruangan' => $isRuangan,
                    'nama_aset' => $isRuangan ? ($row->ruang_nama ?? 'Ruangan #' . $row->id_ruangan) : ($row->alat_nama ?? 'Alat #' . $row->id_alat),
                    'pic' => $isRuangan ? ($row->pic_ruang_nama ?? '-') : ($row->pic_alat_nama ?? '-'),
                    'kode' => ($isRuangan ? '#RNG-' : '#ALT-') . str_pad((string) $row->id_peminjaman, 4, '0', STR_PAD_LEFT),
                    'waktu' => ($tglRaw ? Carbon::parse($tglRaw)->locale('id')->translatedFormat('d F Y') : '-')
                        . ' - ' . substr($row->jam_mulai ?? '08:00', 0, 5)
                        . ' - ' . substr($row->jam_selesai ?? '10:00', 0, 5),
                    'status' => match ($statusRaw) {
                        'disetujui' => 'DITERIMA',
                        'ditolak' => 'DITOLAK',
                        'dibatalkan' => 'DIBATALKAN',
                        default => 'MENUNGGU',
                    },
                ]);
            }
        }

        // 2. Ambil data Aktivitas Terbaru dari tabel `notifikasis`
        if (Schema::hasTable('notifikasis')) {
            $notifs = DB::table('notifikasis')
                ->orderByDesc('id')
                ->limit(5)
                ->get();

            foreach ($notifs as $n) {
                $aktivitasTerbaru->push([
                    'judul' => $n->judul ?? 'Aktivitas Peminjaman',
                    'pesan' => $n->pesan ?? '-',
                    'tahap' => strtolower($n->tahap ?? ''),
                    'waktu' => $n->created_at ? Carbon::parse($n->created_at)->locale('id')->diffForHumans() : '-',
                ]);
            }
        }

        // Fallback ke 3 pengajuan terbaru jika tabel notifikasis belum ada isinya
        if ($aktivitasTerbaru->isEmpty() && $pengajuanTerbaru->isNotEmpty()) {
            foreach ($pengajuanTerbaru->take(3) as $item) {
                $aktivitasTerbaru->push([
                    'judul' => $item['status'] === 'MENUNGGU' ? 'Peminjaman Baru' : 'Status: ' . ucfirst(strtolower($item['status'])),
                    'pesan' => $item['nama_aset'] . ' (' . $item['kode'] . ') - ' . $item['status'],
                    'tahap' => strtolower($item['status']),
                    'waktu' => $item['waktu'],
                ]);
            }
        }

        $totalPengajuan = Schema::hasTable('peminjaman') ? DB::table('peminjaman')->count() : 0;

        return compact(
            'perluDisetujui',
            'totalRuangan',
            'totalAlat',
            'ruanganDipinjam',
            'alatDipinjam',
            'pengajuanTerbaru',
            'aktivitasTerbaru',
            'totalPengajuan'
        );
    };

    // Helper data real dashboard monitoring (dipakai bersama oleh Kepala & Admin SBUM)
    $getMonitoringDashboardData = function () {
        $menungguVerifikasi = 0;
        $totalDisetujui = 0;
        $totalDipinjam = 0;
        $totalDitolak = 0;
        $weeklyTrend = [];
        $peakDayLabel = '-';
        $peakDayCount = 0;
        $aktivitasTerkini = collect();
        $antreanMasuk = collect();

        $userCols = Schema::hasTable('users') ? Schema::getColumnListing('users') : [];
        $userPk = in_array('id_number', $userCols, true) ? 'id_number' : (in_array('id_user', $userCols, true) ? 'id_user' : 'id');
        $userNameCol = in_array('nama', $userCols, true) ? 'nama' : (in_array('name', $userCols, true) ? 'name' : 'name');

        // Siapkan struktur 7 hari minggu ini (Senin - Minggu)
        $startOfWeek = Carbon::now()->startOfWeek(Carbon::MONDAY);
        $dayNames = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
        $dayFull = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];

        for ($i = 0; $i < 7; $i++) {
            $d = $startOfWeek->copy()->addDays($i)->format('Y-m-d');
            $weeklyTrend[$d] = [
                'label' => $dayNames[$i],
                'full' => $dayFull[$i],
                'disetujui' => 0,
                'menunggu' => 0,
                'ditolak' => 0,
                'total' => 0,
            ];
        }

        // 1. Ambil data real dari tabel utama `peminjaman`
        if (Schema::hasTable('peminjaman')) {
            $menungguVerifikasi = DB::table('peminjaman')->where('status_persetujuan', 'menunggu')->count();
            $totalDisetujui = DB::table('peminjaman')->where('status_persetujuan', 'disetujui')->count();
            $totalDipinjam = DB::table('peminjaman')->whereIn('status_persetujuan', ['menunggu', 'disetujui'])->count();
            $totalDitolak = DB::table('peminjaman')->whereIn('status_persetujuan', ['ditolak', 'dibatalkan'])->count();

            // Hitung tren mingguan (Senin - Minggu)
            $allWeekRows = DB::table('peminjaman')
                ->select('hari_tanggal', 'tanggal_mulai', 'created_at', 'status_persetujuan')
                ->get();

            foreach ($allWeekRows as $r) {
                $rawTgl = $r->hari_tanggal ?? $r->tanggal_mulai ?? $r->created_at;
                if (!$rawTgl) {
                    continue;
                }
                $dateKey = Carbon::parse($rawTgl)->format('Y-m-d');
                if (!isset($weeklyTrend[$dateKey])) {
                    continue;
                }

                $st = strtolower($r->status_persetujuan ?? 'menunggu');
                if ($st === 'disetujui') {
                    $weeklyTrend[$dateKey]['disetujui']++;
                } elseif ($st === 'ditolak' || $st === 'dibatalkan') {
                    $weeklyTrend[$dateKey]['ditolak']++;
                } else {
                    $weeklyTrend[$dateKey]['menunggu']++;
                }
                $weeklyTrend[$dateKey]['total']++;
            }

            foreach ($weeklyTrend as $dayData) {
                if ($dayData['total'] > $peakDayCount) {
                    $peakDayCount = $dayData['total'];
                    $peakDayLabel = $dayData['full'];
                }
            }

            // Ambil 5 antrean permohonan masuk terbaru yang berstatus 'menunggu'
            $queueRows = DB::table('peminjaman')
                ->leftJoin('users as peminjam', 'peminjaman.id_peminjam', '=', "peminjam.{$userPk}")
                ->leftJoin('alats', 'peminjaman.id_alat', '=', 'alats.id_alat')
                ->leftJoin('ruangans', 'peminjaman.id_ruangan', '=', 'ruangans.id_ruangan')
                ->select(
                    'peminjaman.*',
                    "peminjam.{$userNameCol} as peminjam_nama",
                    'alats.name_alat as alat_nama',
                    'ruangans.name_ruangan as ruang_nama'
                )
                ->where('peminjaman.status_persetujuan', 'menunggu')
                ->orderByDesc('peminjaman.id_peminjaman')
                ->limit(5)
                ->get();

            foreach ($queueRows as $row) {
                $isRuangan = !is_null($row->id_ruangan);
                $tglRaw = $row->hari_tanggal ?? $row->tanggal_mulai ?? $row->created_at;

                $antreanMasuk->push([
                    'is_ruangan' => $isRuangan,
                    'kode' => ($isRuangan ? '#RNG-' : '#ALT-') . str_pad((string) $row->id_peminjaman, 4, '0', STR_PAD_LEFT),
                    'kegiatan' => $row->name_kegiatan ?? ($isRuangan ? 'Peminjaman Ruangan' : 'Peminjaman Alat'),
                    'pemohon' => $row->peminjam_nama ?? 'Peminjam #' . $row->id_peminjam,
                    'tanggal' => $tglRaw ? Carbon::parse($tglRaw)->locale('id')->translatedFormat('d M Y') : '-',
                    'nama_aset' => $isRuangan
                        ? ($row->ruang_nama ?? 'Ruangan #' . $row->id_ruangan)
                        : ($row->alat_nama ?? 'Alat #' . $row->id_alat),
                ]);
            }
        }

        // 2. Hitung persentase tinggi bar chart agar proporsional
        $maxDayTotal = max(1, $peakDayCount);
        foreach ($weeklyTrend as &$dayData) {
            $dayData['pct_disetujui'] = round(($dayData['disetujui'] / $maxDayTotal) * 90);
            $dayData['pct_menunggu'] = round(($dayData['menunggu'] / $maxDayTotal) * 90);
            $dayData['pct_ditolak'] = round(($dayData['ditolak'] / $maxDayTotal) * 90);
        }
        unset($dayData);

        // 3. Ambil Aktivitas Terkini dari tabel `notifikasis`
        if (Schema::hasTable('notifikasis')) {
            $notifs = DB::table('notifikasis')
                ->orderByDesc('id')
                ->limit(4)
                ->get();

            foreach ($notifs as $n) {
                $tahap = strtolower($n->tahap ?? '');
                $dotColor = match (true) {
                    str_contains($tahap, 'tolak') || str_contains($tahap, 'batal') => 'bg-red-500',
                    str_contains($tahap, 'selesai') || str_contains($tahap, 'setuju') => 'bg-emerald-500',
                    default => 'bg-amber-500',
                };

                $aktivitasTerkini->push([
                    'dot' => $dotColor,
                    'waktu' => $n->created_at ? Carbon::parse($n->created_at)->format('H:i') : '-',
                    'judul' => $n->judul ?? 'Pembaruan Peminjaman',
                    'pesan' => $n->pesan ?? '-',
                ]);
            }
        }

        // Fallback jika tabel notifikasis masih kosong
        if ($aktivitasTerkini->isEmpty() && $antreanMasuk->isNotEmpty()) {
            foreach ($antreanMasuk->take(4) as $item) {
                $aktivitasTerkini->push([
                    'dot' => 'bg-amber-500',
                    'waktu' => $item['tanggal'],
                    'judul' => 'Permohonan Baru (' . $item['kode'] . ')',
                    'pesan' => $item['nama_aset'] . ' - ' . $item['pemohon'],
                ]);
            }
        }

        return compact(
            'menungguVerifikasi',
            'totalDisetujui',
            'totalDipinjam',
            'totalDitolak',
            'weeklyTrend',
            'peakDayLabel',
            'peakDayCount',
            'aktivitasTerkini',
            'antreanMasuk'
        );
    };

    // 1. Kelompok Route Role Penanggung Jawab (PJ)
    Route::prefix('pj')->group(function () use ($getDashboardData) {
        Route::get('/dashboard', function () use ($getDashboardData) {
            return view('pj.dashboard', $getDashboardData());
        })->name('dashboard');

        Route::get('/ruangan', [RuanganController::class, 'index'])->name('ruangan.pj');
        Route::post('/ruangan/pinjam', [RuanganController::class, 'storePinjam'])->name('ruangan.pj.pinjam');

        Route::get('/peralatan', [PeralatanController::class, 'index'])->name('peralatan.pj');
        Route::post('/peralatan/pinjam', [PeralatanController::class, 'storePinjam'])->name('peralatan.pj.pinjam');

        Route::get('/persetujuan', [PersetujuanController::class, 'indexPj'])->name('persetujuan.pj');
    });

    // 2. Kelompok Route Role PIC
    Route::prefix('pic')->group(function () use ($getDashboardData) {
        Route::get('/dashboard', function () use ($getDashboardData) {
            return view('pic.dashboard', $getDashboardData());
        })->name('pic.dashboard');

        Route::get('/persetujuan', [PersetujuanController::class, 'indexPic'])->name('persetujuan.pic');

        // Kelola Ruangan PIC (Hanya Lihat & Update, tanpa Tambah/Hapus)
        Route::get('/kelola-ruangan', [PicKelolaRuanganController::class, 'index'])->name('kelola.ruangan.pic');
        Route::put('/kelola-ruangan/{id}', [PicKelolaRuanganController::class, 'update'])->name('kelola.ruangan.pic.update');

        // Kelola Peralatan PIC (Hanya Lihat & Update, tanpa Tambah/Hapus)
        Route::get('/kelola-peralatan', [PicKelolaPeralatanController::class, 'index'])->name('kelola.peralatan.pic');
        Route::put('/kelola-peralatan/{id}', [PicKelolaPeralatanController::class, 'update'])->name('kelola.peralatan.pic.update');
    });

    // 3. Kelompok Route Role Kepala SBUM
    Route::prefix('kepala')->group(function () use ($getMonitoringDashboardData) {
        Route::get('/dashboard', function () use ($getMonitoringDashboardData) {
            return view('kepala.dashboard', $getMonitoringDashboardData());
        })->name('kepala.dashboard');

        Route::get('/persetujuan', [PersetujuanController::class, 'indexKepala'])->name('persetujuan.kepala');

        Route::get('/kalender', [KalenderController::class, 'indexKepala'])->name('kalender.kepala');

        // Route Kelola Admin
        Route::get('/kelola-admin', [KepalaController::class, 'indexAdmin'])->name('admin.kepala');
        Route::get('/kelola-admin/tambah', [KepalaController::class, 'createAdmin'])->name('admin.create.kepala');
        Route::post('/kelola-admin/store', [KepalaController::class, 'storeAdmin'])->name('admin.store.kepala');
        Route::put('/kelola-admin/{id}', [KepalaController::class, 'updateAdmin'])->name('admin.update.kepala');
        Route::delete('/kelola-admin/{id}', [KepalaController::class, 'destroyAdmin'])->name('admin.destroy.kepala');
    });

    // 4. Kelompok Route Role Admin
    Route::prefix('admin')->group(function () use ($getMonitoringDashboardData) {
        Route::get('/dashboard', function () use ($getMonitoringDashboardData) {
            return view('admin.dashboard', $getMonitoringDashboardData());
        })->name('admin.dashboard');

        Route::get('/persetujuan', [PersetujuanController::class, 'indexAdmin'])->name('persetujuan.admin');

        // Kelola Ruangan Admin (Terhubung ke KelolaRuanganController)
        Route::get('/kelola-ruangan', [KelolaRuanganController::class, 'index'])->name('kelola.ruangan.admin');
        Route::post('/kelola-ruangan/store', [KelolaRuanganController::class, 'store'])->name('kelola.ruangan.store');
        Route::put('/kelola-ruangan/{id}', [KelolaRuanganController::class, 'update'])->name('kelola.ruangan.update');
        Route::delete('/kelola-ruangan/{id}', [KelolaRuanganController::class, 'destroy'])->name('kelola.ruangan.destroy');

        // Kelola Peralatan Admin (Terhubung ke KelolaPeralatanController)
        Route::get('/kelola-peralatan', [KelolaPeralatanController::class, 'index'])->name('kelola.peralatan.admin');
        Route::post('/kelola-peralatan/store', [KelolaPeralatanController::class, 'store'])->name('kelola.peralatan.store');
        Route::put('/kelola-peralatan/{id}', [KelolaPeralatanController::class, 'update'])->name('kelola.peralatan.update');
        Route::delete('/kelola-peralatan/{id}', [KelolaPeralatanController::class, 'destroy'])->name('kelola.peralatan.destroy');

        Route::get('/kalender', [KalenderController::class, 'indexAdmin'])->name('kalender.admin');
    });

    // Route Manajemen Profil Akun
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    // Process Logout
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

});