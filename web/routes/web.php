<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\KepalaController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RuanganController;
use App\Http\Controllers\Admin\KalenderController;
use App\Http\Controllers\Admin\KelolaPeralatanController;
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

// Route Terproteksi (Wajib Login)
Route::middleware(['auth'])->group(function () {

    // Endpoint API JSON Data Kalender (Digunakan bersama oleh Kepala & Admin)
    Route::get('/kalender/events', [KalenderController::class, 'getEvents'])->name('kalender.events');

    // Endpoint Aksi Persetujuan (Setujui / Tolak Peminjaman)
    Route::post('/persetujuan/update-status', [PersetujuanController::class, 'updateStatus'])->name('persetujuan.update');

    // 1. Kelompok Route Role Penanggung Jawab (PJ)
    Route::prefix('pj')->group(function () {
        Route::get('/dashboard', function () {
            return view('pj.dashboard');
        })->name('dashboard');

        Route::get('/ruangan', function () {
            return view('pj.ruangan');
        })->name('ruangan.pj');

        Route::get('/peralatan', function () {
            return view('pj.peralatan');
        })->name('peralatan.pj');

        Route::get('/persetujuan', [PersetujuanController::class, 'indexPj'])->name('persetujuan.pj');

        Route::get('/riwayat', function () {
            return view('pj.riwayat');
        })->name('riwayat.pj');
    });

    // 2. Kelompok Route Role PIC
    Route::prefix('pic')->group(function () {
        Route::get('/dashboard', function () {
            return view('pic.dashboard');
        })->name('pic.dashboard');

        Route::get('/ruangan', function () {
            return view('pic.ruangan');
        })->name('ruangan.pic');

        Route::get('/peralatan', function () {
            return view('pic.peralatan');
        })->name('peralatan.pic');

        Route::get('/persetujuan', [PersetujuanController::class, 'indexPic'])->name('persetujuan.pic');

        Route::get('/riwayat', function () {
            return view('pic.riwayat');
        })->name('riwayat.pic');

        Route::get('/kelola-ruangan', function () {
            return view('pic.kelola-ruangan');
        })->name('kelola.ruangan.pic');

        Route::get('/kelola-peralatan', function () {
            return view('pic.kelola-peralatan');
        })->name('kelola.peralatan.pic');
    });

    // 3. Kelompok Route Role Kepala SBUM
    Route::prefix('kepala')->group(function () {
        Route::get('/dashboard', function () {
            return view('kepala.dashboard');
        })->name('kepala.dashboard');

        Route::get('/persetujuan', [PersetujuanController::class, 'indexKepala'])->name('persetujuan.kepala');

        Route::get('/kalender', [KalenderController::class, 'indexKepala'])->name('kalender.kepala');

        // Route Kelola Admin
        Route::get('/kelola-admin', [KepalaController::class, 'indexAdmin'])->name('admin.kepala');
        Route::get('/kelola-admin/tambah', [KepalaController::class, 'createAdmin'])->name('admin.create.kepala');
        Route::post('/kelola-admin/store', [KepalaController::class, 'storeAdmin'])->name('admin.store.kepala');
    });

    // 4. Kelompok Route Role Admin
    Route::prefix('admin')->group(function () {
        Route::get('/dashboard', function () {
            return view('admin.dashboard');
        })->name('admin.dashboard');

        Route::get('/persetujuan', [PersetujuanController::class, 'indexAdmin'])->name('persetujuan.admin');

        // Kelola Ruangan Admin (Terhubung ke RuanganController)
        Route::get('/kelola-ruangan', [RuanganController::class, 'index'])->name('kelola.ruangan.admin');
        Route::post('/kelola-ruangan/store', [RuanganController::class, 'store'])->name('kelola.ruangan.store');
        Route::put('/kelola-ruangan/{id}', [RuanganController::class, 'update'])->name('kelola.ruangan.update');
        Route::delete('/kelola-ruangan/{id}', [RuanganController::class, 'destroy'])->name('kelola.ruangan.destroy');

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