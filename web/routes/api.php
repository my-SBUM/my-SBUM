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

Route::middleware('auth:sanctum')->group(function () {
    Route::get('me', [MobileAuthController::class, 'me']);
    Route::patch('profile', [MobileAuthController::class, 'updateProfile']);
    Route::post('profile/picture', [MobileAuthController::class, 'updateProfilePicture']);
    Route::post('profile/password', [MobileAuthController::class, 'updatePassword']);
    Route::get('room-responsibles', [MobileRoomRequestController::class, 'responsibles']);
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