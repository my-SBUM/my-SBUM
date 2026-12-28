<?php

namespace App\Http\Controllers;

use App\Models\MobileRoomRequest;
use App\Models\Peminjaman;
use App\Models\Persetujuan;
use App\Models\Ruangan;
use App\Models\User;
use App\Services\MobileApprovalProgressService;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class MobileRoomRequestController extends Controller
{
    public function availability(Request $request, int $roomId): JsonResponse
    {
        abort_unless($request->user()->is_active, 401);
        abort_unless(Ruangan::query()->whereKey($roomId)->exists(), 404);

        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
        ]);

        $conflict = $this->findScheduleConflict(
            $roomId,
            $data['date'],
            $data['start_time'].':00',
            $data['end_time'].':00',
        );

        if ($conflict !== null) {
            return response()->json([
                'available' => false,
                'message' => sprintf(
                    'Ruangan sudah dipinjam pada %s - %s pada tanggal tersebut.',
                    substr((string) $conflict->jam_mulai, 0, 5),
                    substr((string) $conflict->jam_selesai, 0, 5),
                ),
            ], 200)->header('Cache-Control', 'no-store');
        }

        return response()->json([
            'available' => true,
            'message' => 'Ruangan tersedia pada jadwal yang dipilih.',
        ], 200)->header('Cache-Control', 'no-store');
    }

    public function responsibles(Request $request): JsonResponse
    {
        abort_unless($request->user()->is_active, 401);

        return response()->json([
            'data' => User::query()
                ->where('role', 'lecturer')
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id_number', 'name'])
                ->map(fn (User $user) => [
                    'id_number' => (string) $user->id_number,
                    'name' => $user->name,
                ])
                ->values(),
        ])->header('Cache-Control', 'no-store');
    }

    public function history(Request $request): JsonResponse
    {
        abort_unless($request->user()->is_active, 401);

        $responsibleName = DB::table('persetujuans as approvals')
            ->join('users as responsible', 'responsible.id_number', '=', 'approvals.id_number_penyetuju')
            ->select('responsible.name')
            ->whereColumn('approvals.id_peminjaman', 'peminjaman.id_peminjaman')
            ->orderByDesc('approvals.id')
            ->limit(1);
        $approvalReason = DB::table('persetujuans as approvals')
            ->select('approvals.alasan_penolakan')
            ->whereColumn('approvals.id_peminjaman', 'peminjaman.id_peminjaman')
            ->whereNotNull('approvals.alasan_penolakan')
            ->orderByDesc('approvals.id')
            ->limit(1);

        $requests = DB::table('peminjaman')
            ->leftJoin('ruangans', 'ruangans.id_ruangan', '=', 'peminjaman.id_ruangan')
            ->where('peminjaman.id_peminjam', $request->user()->id_number)
            ->whereNotNull('peminjaman.id_ruangan')
            ->select([
                'peminjaman.id_peminjaman as id',
                'peminjaman.id_ruangan as room_id',
                'ruangans.name_ruangan as room_name',
                'ruangans.kode_ruangan as room_code',
                'peminjaman.name_kegiatan as activity',
                'peminjaman.hari_tanggal as date',
                'peminjaman.jam_mulai as start_time',
                'peminjaman.jam_selesai as end_time',
                'peminjaman.status_persetujuan as status',
            ])
            ->selectSub($responsibleName, 'responsible_name')
            ->selectSub($approvalReason, 'approval_reason')
            ->orderByDesc('peminjaman.created_at')
            ->orderByDesc('peminjaman.id_peminjaman')
            ->get();
        $approvalProgress = app(MobileApprovalProgressService::class)
            ->forRequests($requests);

        $rooms = Ruangan::query()
            ->leftJoin('users as room_pic', 'room_pic.id_number', '=', 'ruangans.id_number_pic')
            ->select([
                'ruangans.id_ruangan',
                'ruangans.kapasitas',
                'ruangans.deskripsi_ruangan',
                'ruangans.id_gedung',
                'ruangans.nomor_lantai',
                'room_pic.name as room_pic_name',
                'room_pic.phone_number as room_pic_phone',
            ])
            ->selectRaw(
                "CASE WHEN LENGTH(COALESCE(path_foto, '')) > 0 THEN 1 ELSE 0 END AS has_photo",
            )
            ->with('fasilitasRelasi')
            ->whereIn('id_ruangan', $requests->pluck('room_id')->filter()->unique())
            ->get()
            ->keyBy('id_ruangan');

        $data = $requests->map(function (object $item) use (
            $request,
            $rooms,
            $approvalProgress,
        ): array {
            $room = $rooms->get((int) $item->room_id);
            $hasPhoto = $room !== null && (bool) $room->has_photo;
            $progress = $approvalProgress[(string) $item->id] ?? [];

            return [
                'id' => (int) $item->id,
                'room_name' => $item->room_name,
                'room_code' => $item->room_code,
                'image_url' => $hasPhoto
                    ? $request->getSchemeAndHttpHost().'/api/rooms/'.$room->id_ruangan.'/image'
                    : null,
                'capacity' => $room?->kapasitas === null ? null : (int) $room->kapasitas,
                'location' => $room?->lokasi_teks,
                'room_pic_name' => $room?->room_pic_name ?? $room?->pic_name,
                'room_pic_phone' => $room?->room_pic_phone,
                'facilities' => $room?->fasilitasRelasi
                    ->pluck('nama_fasilitas')
                    ->values()
                    ->all() ?? [],
                'activity' => $item->activity,
                'date' => $item->date,
                'start_time' => $item->start_time,
                'end_time' => $item->end_time,
                'status' => $item->status,
                'responsible_name' => $item->responsible_name,
                'approval_stages' => $progress['approval_stages'] ?? [],
                'rejected_by' => $progress['rejected_by'] ?? null,
                'reason' => $progress['reason'] ?? $item->approval_reason,
            ];
        })->values();

        return response()->json(['data' => $data])
            ->header('Cache-Control', 'no-store');
    }

    public function store(Request $request): JsonResponse
    {
        abort_unless($request->user()->is_active, 401);

        $data = $request->validate([
            'room_id' => ['required', 'integer', 'exists:ruangans,id_ruangan'],
            'responsible_id_number' => [
                'required',
                'integer',
                Rule::exists('users', 'id_number')
                    ->where('role', 'lecturer')
                    ->where('is_active', true),
            ],
            'activity' => ['required', 'string', 'max:120'],
            'jenis_kegiatan' => [
                'nullable',
                Rule::in(['akademik', 'non-akademik']),
            ],
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $startMinutes = $this->timeInMinutes($data['start_time']);
        $endMinutes = $this->timeInMinutes($data['end_time']);
        $peminjaman = DB::transaction(function () use (
            $request,
            $data,
            $startMinutes,
            $endMinutes
        ): Peminjaman {
            Ruangan::query()
                ->whereKey($data['room_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $conflict = $this->findScheduleConflict(
                $data['room_id'],
                $data['date'],
                $data['start_time'].':00',
                $data['end_time'].':00',
            );

            if ($conflict !== null) {
                throw ValidationException::withMessages([
                    'schedule' => sprintf(
                        'Ruangan sudah dipinjam pada %s - %s pada tanggal tersebut.',
                        substr((string) $conflict->jam_mulai, 0, 5),
                        substr((string) $conflict->jam_selesai, 0, 5),
                    ),
                ]);
            }

            $now = now();
            $peminjaman = Peminjaman::query()->create([
                'name_kegiatan' => $data['activity'],
                'jenis_kegiatan' => $data['jenis_kegiatan'] ?? 'akademik',
                'hari_tanggal' => $data['date'],
                'tanggal_mulai' => $data['date'],
                'tanggal_selesai' => $data['date'],
                'jam_mulai' => $data['start_time'].':00',
                'jam_selesai' => $data['end_time'].':00',
                'keterangan' => $data['notes'] ?? null,
                'status_persetujuan' => 'menunggu',
                'id_peminjam' => $request->user()->id_number,
                'id_ruangan' => $data['room_id'],
                'dibuat_pada' => $now,
                'diubah_pada' => $now,
            ]);

            Persetujuan::query()->create([
                'id_peminjaman' => $peminjaman->getKey(),
                'id_number_penyetuju' => $data['responsible_id_number'],
                'status_persetujuan' => 'menunggu',
            ]);

            DB::table('notifications')->insert([
                'id_number' => $data['responsible_id_number'],
                'type' => 'peminjaman_baru',
                'judul' => 'Pengajuan Peminjaman Ruangan Baru',
                'pesan' => sprintf(
                    '%s mengajukan peminjaman ruangan untuk %s pada %s pukul %s-%s.',
                    $request->user()->name,
                    $data['activity'],
                    $data['date'],
                    $data['start_time'],
                    $data['end_time'],
                ),
                'peminjaman_id' => $peminjaman->getKey(),
                'read_at' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            app(NotificationService::class)->createSubmission(
                $peminjaman,
                'ruangan',
                Ruangan::query()
                    ->whereKey($data['room_id'])
                    ->value('name_ruangan') ?? 'Ruangan',
            );

            MobileRoomRequest::query()->create([
                'peminjaman_id' => $peminjaman->getKey(),
                'requester_id_number' => $request->user()->id_number,
                'room_id' => $data['room_id'],
                'responsible_id_number' => $data['responsible_id_number'],
                'activity' => $data['activity'],
                'jenis_kegiatan' => $data['jenis_kegiatan'] ?? null,
                'booking_date' => $data['date'],
                'start_time' => $data['start_time'].':00',
                'end_time' => $data['end_time'].':00',
                'duration_minutes' => $endMinutes - $startMinutes,
                'notes' => $data['notes'] ?? null,
                'status' => 'menunggu',
            ]);

            return $peminjaman;
        });

        return response()->json([
            'message' => 'Pengajuan ruangan berhasil disimpan.',
            'data' => [
                'id' => $peminjaman->getKey(),
                'status' => $peminjaman->status_persetujuan,
            ],
        ], 201)->header('Cache-Control', 'no-store');
    }

    public function destroy(Request $request, int $requestId): JsonResponse
    {
        abort_unless($request->user()->is_active, 401);

        DB::transaction(function () use ($request, $requestId): void {
            $peminjaman = Peminjaman::query()
                ->whereKey($requestId)
                ->where('id_peminjam', $request->user()->id_number)
                ->whereNotNull('id_ruangan')
                ->lockForUpdate()
                ->firstOrFail();

            if ($peminjaman->status_persetujuan !== 'menunggu') {
                throw ValidationException::withMessages([
                    'request' => 'Hanya pengajuan yang masih menunggu yang dapat dibatalkan.',
                ]);
            }

            DB::table('notifications')
                ->where('peminjaman_id', $peminjaman->getKey())
                ->delete();
            app(NotificationService::class)->createStatusChange(
                $peminjaman,
                'dibatalkan',
            );
            Persetujuan::query()
                ->where('id_peminjaman', $peminjaman->getKey())
                ->delete();
            MobileRoomRequest::query()
                ->where('peminjaman_id', $peminjaman->getKey())
                ->delete();
            $peminjaman->delete();
        });

        return response()->json([
            'message' => 'Pengajuan ruangan berhasil dibatalkan.',
        ])->header('Cache-Control', 'no-store');
    }

    private function timeInMinutes(string $time): int
    {
        [$hours, $minutes] = array_map('intval', explode(':', $time));

        return ($hours * 60) + $minutes;
    }

    private function findScheduleConflict(
        int $roomId,
        string $date,
        string $startTime,
        string $endTime,
    ): ?object {
        return Peminjaman::query()
            ->where('id_ruangan', $roomId)
            ->whereRaw(
                "LOWER(status_persetujuan) NOT LIKE 'ditolak%'
                AND LOWER(status_persetujuan) NOT LIKE 'dibatalkan%'
                AND LOWER(status_persetujuan) NOT LIKE 'batal%'
                AND LOWER(status_persetujuan) NOT IN ('rejected', 'selesai')",
            )
            ->where(function ($query) use ($date): void {
                $query
                    ->where('hari_tanggal', $date)
                    ->orWhere(function ($rangeQuery) use ($date): void {
                        $rangeQuery
                            ->whereNotNull('tanggal_mulai')
                            ->whereNotNull('tanggal_selesai')
                            ->where('tanggal_mulai', '<=', $date)
                            ->where('tanggal_selesai', '>=', $date);
                    });
            })
            ->whereNotNull('jam_mulai')
            ->whereNotNull('jam_selesai')
            ->where('jam_mulai', '<', $endTime)
            ->where('jam_selesai', '>', $startTime)
            ->orderBy('jam_mulai')
            ->first(['jam_mulai', 'jam_selesai']);
    }
}
