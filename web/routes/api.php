<?php

use App\Http\Controllers\MobileAlatController;
use App\Http\Controllers\MobileAuthController;
use App\Http\Controllers\MobileEquipmentRequestController;
use App\Http\Controllers\MobileNotificationController;
use App\Http\Controllers\MobileRoomRequestController;
use App\Http\Controllers\MobileRuanganController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

// Katalog Ruangan
Route::get('rooms', [MobileRuanganController::class, 'index']);
Route::get('rooms/{room}/image', [MobileRuanganController::class, 'image'])->whereNumber('room');

// Katalog Peralatan
Route::get('alats', [MobileAlatController::class, 'index']);
Route::get('alats/{alat}/image', [MobileAlatController::class, 'image'])->whereNumber('alat');

// Statistik & Aktivitas Dashboard Mobile (Real-time dari tabel utama peminjaman)
Route::get('dashboard/stats', function (Request $request) {
    $totalPeralatan = Schema::hasTable('alats') ? DB::table('alats')->count() : 0;
    $totalRuangan = Schema::hasTable('ruangans') ? DB::table('ruangans')->count() : 0;

    $prosesSelesai = 0;
    $prosesDitolak = 0;
    $aktivitas = collect();

    $user = $request->user('sanctum');
    $userId = $user ? (string) ($user->id_number ?? $user->id) : null;
    $nowWib = now('Asia/Jakarta');

    $statusDisetujui = ['diterima', 'disetujui', 'disetujui admin', 'dipinjam', 'sedang dipinjam'];
    $statusDitolak = ['ditolak', 'rejected'];

    if (Schema::hasTable('peminjaman')) {
        $baseQuery = DB::table('peminjaman');
        if ($userId) {
            $baseQuery->where('id_peminjam', $userId);
        }

        $prosesSelesai = (clone $baseQuery)
            ->whereIn(DB::raw('LOWER(status_persetujuan)'), array_merge($statusDisetujui, ['selesai']))
            ->count();

        $prosesDitolak = (clone $baseQuery)
            ->whereIn(DB::raw('LOWER(status_persetujuan)'), $statusDitolak)
            ->count();

        $activeRows = (clone $baseQuery)
            ->whereIn(DB::raw('LOWER(status_persetujuan)'), $statusDisetujui)
            ->whereRaw(
                "CONCAT(COALESCE(tanggal_selesai, hari_tanggal, tanggal_mulai), ' ', COALESCE(jam_selesai, '23:59:59')) >= ?",
                [$nowWib->format('Y-m-d H:i:s')]
            )
            ->orderByDesc('id_peminjaman')
            ->limit(5)
            ->get();

        foreach ($activeRows as $row) {
            $isRuangan = !empty($row->id_ruangan);
            $judul = null;
            $picId = null;
            $picName = null;

            if ($isRuangan && Schema::hasTable('ruangans')) {
                $ruangan = DB::table('ruangans')
                    ->where('id_ruangan', $row->id_ruangan)
                    ->first(['name_ruangan', 'id_number']);

                $judul = $ruangan?->name_ruangan;
                $picId = $ruangan?->id_number;
            } elseif (!$isRuangan && !empty($row->id_alat) && Schema::hasTable('alats')) {
                $alat = DB::table('alats')
                    ->where('id_alat', $row->id_alat)
                    ->first(['name_alat', 'id_number_pic']);

                $judul = $alat?->name_alat;
                $picId = $alat?->id_number_pic;
            }

            if (!empty($picId) && Schema::hasTable('users')) {
                $picName = DB::table('users')
                    ->where('id_number', $picId)
                    ->value('name');
            }

            $aktivitas->push([
                'id' => $row->id_peminjaman,
                'jenis' => $isRuangan ? 'ruangan' : 'peralatan',
                'judul' => (string) ($judul ?: ($row->name_kegiatan ?: 'Peminjaman')),
                'pic' => (string) ($picName ?: ($picId ?: '-')),
                'status' => (string) ($row->status_persetujuan ?: 'Diterima'),
                'tanggal_mulai' => (string) ($row->tanggal_mulai ?: $row->hari_tanggal ?? ''),
                'tanggal_selesai' => (string) ($row->tanggal_selesai ?: $row->hari_tanggal ?? ''),
                'jam_mulai' => (string) ($row->jam_mulai ?? ''),
                'jam_selesai' => (string) ($row->jam_selesai ?? ''),
                'created_at' => (string) ($row->dibuat_pada ?? ''),
            ]);
        }
    }

    return response()->json([
        'total_peralatan' => $totalPeralatan,
        'total_ruangan' => $totalRuangan,
        'proses_selesai' => $prosesSelesai,
        'proses_ditolak' => $prosesDitolak,
        'aktivitas' => $aktivitas->values(),
    ]);
});

// Akses File Storage Publik (digunakan oleh foto ruangan & alat)
Route::get('storage/{path}', function (string $path) {
    if (str_contains($path, '..') || !Storage::disk('public')->exists($path)) {
        abort(404);
    }

    return Storage::disk('public')->response($path);
})->where('path', '.*');

// Autentikasi Mobile
Route::post('login', [MobileAuthController::class, 'login'])->middleware('throttle:10,1');
Route::post('register', [MobileAuthController::class, 'register'])->middleware('throttle:5,1');
Route::post('forgot-password', [MobileAuthController::class, 'forgotPassword'])
    ->middleware('throttle:3,1');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('me', [MobileAuthController::class, 'me']);
    Route::patch('profile', [MobileAuthController::class, 'updateProfile']);
    Route::post('profile/picture', [MobileAuthController::class, 'updateProfilePicture']);
    Route::post('profile/password', [MobileAuthController::class, 'updatePassword']);
    Route::get('room-responsibles', [MobileRoomRequestController::class, 'responsibles']);
    Route::get('rooms/{roomId}/availability', [MobileRoomRequestController::class, 'availability'])
        ->whereNumber('roomId');
    Route::get('room-requests', [MobileRoomRequestController::class, 'history']);
    Route::post('room-requests', [MobileRoomRequestController::class, 'store']);
    Route::delete('room-requests/{requestId}', [MobileRoomRequestController::class, 'destroy'])
        ->whereNumber('requestId');
    Route::get('equipment-requests', [MobileEquipmentRequestController::class, 'history']);
    Route::post('equipment-requests', [MobileEquipmentRequestController::class, 'store']);
    Route::delete('equipment-requests/{requestId}', [MobileEquipmentRequestController::class, 'destroy'])
        ->whereNumber('requestId');

    // Notifikasi bawaan Mobile
    Route::get('notifications', [MobileNotificationController::class, 'index']);
    Route::patch(
        'notifications/{notificationId}/read',
        [MobileNotificationController::class, 'markAsRead'],
    )->whereNumber('notificationId');

    // Notifikasi Persetujuan Berjenjang (PJ -> PIC -> Admin) untuk User Login
    Route::get('approval-notifications', function (Request $request) {
        if (!Schema::hasTable('notifikasis')) {
            return response()->json(['data' => []]);
        }

        $user = $request->user();
        $userId = (string) ($user->id_number ?? $user->id);

        $notifs = DB::table('notifikasis')
            ->where('id_peminjam', $userId)
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'unread_count' => $notifs->where('is_read', false)->count(),
            'data' => $notifs,
        ]);
    });

    // Tandai Notifikasi Persetujuan Sudah Dibaca
    Route::patch('approval-notifications/{notificationId}/read', function (Request $request, $notificationId) {
        if (Schema::hasTable('notifikasis')) {
            $user = $request->user();
            $userId = (string) ($user->id_number ?? $user->id);

            DB::table('notifikasis')
                ->where('id', $notificationId)
                ->where('id_peminjam', $userId)
                ->update(['is_read' => true, 'updated_at' => now()]);
        }

        return response()->json(['success' => true]);
    })->whereNumber('notificationId');

    // Tracking Tahap Persetujuan 1 Peminjaman (PJ -> PIC -> Admin)
    Route::get('tracking-peminjaman/{sumberTabel}/{idReferensi}', function (Request $request, string $sumberTabel, string $idReferensi) {
        if (!Schema::hasTable('notifikasis')) {
            return response()->json(['data' => []]);
        }

        $user = $request->user();
        $userId = (string) ($user->id_number ?? $user->id);

        $history = DB::table('notifikasis')
            ->where('sumber_tabel', $sumberTabel)
            ->where('id_referensi', $idReferensi)
            ->where('id_peminjam', $userId) // Cegah IDOR tracking milik user lain
            ->orderBy('id')
            ->get(['tahap', 'status_peminjaman', 'judul', 'pesan', 'created_at']);

        return response()->json([
            'current_stage' => $history->last()->tahap ?? 'PJ',
            'current_status' => $history->last()->status_peminjaman ?? 'Menunggu Persetujuan PJ',
            'history' => $history,
        ]);
    });

    Route::post('logout', [MobileAuthController::class, 'logout']);
});