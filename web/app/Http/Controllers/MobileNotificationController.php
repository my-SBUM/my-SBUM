<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MobileNotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->is_active, 401);

        $notifications = DB::table('notifications')
            ->leftJoin(
                'peminjaman',
                'peminjaman.id_peminjaman',
                '=',
                'notifications.peminjaman_id',
            )
            ->leftJoin(
                'persetujuans',
                'persetujuans.id_peminjaman',
                '=',
                'peminjaman.id_peminjaman',
            )
            ->leftJoin(
                'users',
                'users.id_number',
                '=',
                'persetujuans.id_number_penyetuju',
            )
            ->where('notifications.id_number', $request->user()->id_number)
            ->select([
                'notifications.id',
                'notifications.type',
                'notifications.judul',
                'notifications.pesan',
                'notifications.created_at',
                'notifications.read_at',
                'users.name as actor_name',
            ])
            ->orderByDesc('notifications.created_at')
            ->orderByDesc('notifications.id')
            ->get()
            ->map(fn (object $notification): array => [
                'id' => (int) $notification->id,
                'actor' => $notification->actor_name ?: 'SBUM',
                'action' => $notification->type,
                'object' => $notification->judul,
                'message' => $notification->pesan,
                'timestamp' => $notification->created_at,
                'kind' => match ($notification->type) {
                    'peminjaman_disetujui' => 'success',
                    'peminjaman_ditolak' => 'rejected',
                    'peminjaman_dibatalkan' => 'cancelled',
                    default => 'reminder',
                },
                'is_new' => $notification->read_at === null,
            ])
            ->values();

        return response()->json(['data' => $notifications])
            ->header('Cache-Control', 'no-store');
    }

    public function markAsRead(Request $request, int $notificationId): JsonResponse
    {
        abort_unless($request->user()->is_active, 401);

        $updated = DB::table('notifications')
            ->where('id', $notificationId)
            ->where('id_number', $request->user()->id_number)
            ->whereNull('read_at')
            ->update([
                'read_at' => now(),
                'updated_at' => now(),
            ]);

        if ($updated === 0) {
            abort(404);
        }

        return response()->json(['message' => 'Notifikasi telah dibaca.'])
            ->header('Cache-Control', 'no-store');
    }
}
