<?php

namespace App\Http\Controllers;

use App\Models\Alat;
use App\Models\MobileEquipmentRequest;
use App\Models\Peminjaman;
use App\Models\Persetujuan;
use App\Services\MobileApprovalProgressService;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class MobileEquipmentRequestController extends Controller
{
    public function history(Request $request): JsonResponse
    {
        abort_unless($request->user() && $request->user()->is_active, 401);

        $hasPeminjamanId = Schema::hasColumn('mobile_equipment_requests', 'peminjaman_id');

        $query = MobileEquipmentRequest::query()
            ->join(
                'alats',
                'alats.id_alat',
                '=',
                'mobile_equipment_requests.equipment_id',
            )
            ->leftJoin(
                'users as equipment_pic',
                'equipment_pic.id_number',
                '=',
                'alats.id_number_pic',
            )
            ->leftJoin(
                'users as responsible',
                'responsible.id_number',
                '=',
                'mobile_equipment_requests.responsible_id_number',
            );

        if ($hasPeminjamanId) {
            $query->leftJoin(
                'peminjaman',
                'peminjaman.id_peminjaman',
                '=',
                'mobile_equipment_requests.peminjaman_id',
            );
            $approvalReason = DB::table('persetujuans as approvals')
                ->select('approvals.alasan_penolakan')
                ->whereColumn('approvals.id_peminjaman', 'peminjaman.id_peminjaman')
                ->whereNotNull('approvals.alasan_penolakan')
                ->orderByDesc('approvals.id')
                ->limit(1);
        }

        $query->where(
            'mobile_equipment_requests.requester_id_number',
            $request->user()->id_number,
        )
            ->select([
                'mobile_equipment_requests.id',
                'alats.id_alat as equipment_id',
                'alats.name_alat as equipment_name',
                'alats.kode_alat as equipment_code',
                'alats.path_foto as equipment_image_path',
                'alats.lokasi_penyimpanan as equipment_location',
                'alats.stok as equipment_stock',
                'alats.deskripsi_alat as equipment_description',
                'equipment_pic.name as equipment_pic_name',
                'equipment_pic.phone_number as equipment_pic_phone',
                'mobile_equipment_requests.activity',
                'mobile_equipment_requests.booking_date as date',
                'mobile_equipment_requests.start_time',
                'mobile_equipment_requests.end_time',
                'mobile_equipment_requests.quantity',
                'responsible.name as responsible_name',
            ]);

        if ($hasPeminjamanId) {
            $query->addSelect('peminjaman.id_peminjaman as approval_reference_id')
                ->selectSub($approvalReason, 'approval_reason');
            $query->selectRaw(
                'COALESCE(peminjaman.status_persetujuan, mobile_equipment_requests.status) as status',
            );
        } else {
            $query->addSelect('mobile_equipment_requests.status as status');
        }

        $requests = $query
            ->orderByDesc('mobile_equipment_requests.created_at')
            ->orderByDesc('mobile_equipment_requests.id')
            ->get();
        $approvalProgress = app(MobileApprovalProgressService::class)
            ->forRequests($requests);

        $requests = $requests->map(function (object $item) use ($approvalProgress): array {
            $progress = $approvalProgress[(string) $item->id] ?? [];

            return [
                'id' => (int) $item->id,
                'equipment_name' => $item->equipment_name,
                'equipment_code' => $item->equipment_code,
                'equipment_location' => $item->equipment_location,
                'equipment_stock' => (int) $item->equipment_stock,
                'equipment_description' => $item->equipment_description,
                'equipment_pic_name' => $item->equipment_pic_name,
                'equipment_pic_phone' => $item->equipment_pic_phone,
                'image_url' => $item->equipment_image_path
                    ? url('api/alats/' . $item->equipment_id . '/image')
                    : null,
                'activity' => $item->activity,
                'date' => $item->date,
                'start_time' => $item->start_time,
                'end_time' => $item->end_time,
                'status' => $item->status,
                'quantity' => (int) $item->quantity,
                'responsible_name' => $item->responsible_name ?? '',
                'approval_stages' => $progress['approval_stages'] ?? [],
                'rejected_by' => $progress['rejected_by'] ?? null,
                'reason' => $progress['reason'] ?? null,
            ];
        })
            ->values();

        return response()->json(['data' => $requests])
            ->header('Cache-Control', 'no-store');
    }

    public function store(Request $request): JsonResponse
    {
        abort_unless($request->user() && $request->user()->is_active, 401);

        $data = $request->validate([
            'equipment_id' => ['required', 'integer', 'exists:alats,id_alat'],
            'responsible_id_number' => [
                'required',
                'integer',
                Rule::exists('users', 'id_number')
                    ->where('role', 'lecturer')
                    ->where('is_active', true),
            ],
            'activity' => ['required', 'string', 'max:120'],
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'quantity' => ['required', 'integer', 'min:1'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        [$startHour, $startMinute] = array_map('intval', explode(':', $data['start_time']));
        [$endHour, $endMinute] = array_map('intval', explode(':', $data['end_time']));
        $durationMinutes = ($endHour * 60 + $endMinute) - ($startHour * 60 + $startMinute);

        $equipmentRequest = DB::transaction(function () use ($request, $data, $durationMinutes): MobileEquipmentRequest {
            $equipment = Alat::query()
                ->whereKey($data['equipment_id'])
                ->lockForUpdate()
                ->firstOrFail();

            if (
                $equipment->status_alat !== 'tersedia' ||
                $data['quantity'] > (int) $equipment->stok
            ) {
                throw ValidationException::withMessages([
                    'quantity' => 'Jumlah pinjaman melebihi stok peralatan yang tersedia.',
                ]);
            }

            $now = now();
            $peminjaman = Peminjaman::query()->create([
                'name_kegiatan' => $data['activity'],
                'jenis_kegiatan' => 'non-akademik',
                'hari_tanggal' => $data['date'],
                'tanggal_mulai' => $data['date'],
                'tanggal_selesai' => $data['date'],
                'jam_mulai' => $data['start_time'].':00',
                'jam_selesai' => $data['end_time'].':00',
                'keterangan' => $data['notes'] ?? null,
                'status_persetujuan' => 'menunggu',
                'id_peminjam' => $request->user()->id_number,
                'id_alat' => $equipment->getKey(),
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
                'judul' => 'Pengajuan Peminjaman Peralatan Baru',
                'pesan' => sprintf(
                    '%s mengajukan peminjaman %s sebanyak %s unit pada %s pukul %s-%s.',
                    $request->user()->name,
                    $equipment->name_alat,
                    $data['quantity'],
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
                'alat',
                $equipment->name_alat,
            );

            $payload = [
                'requester_id_number' => $request->user()->id_number,
                'equipment_id' => $equipment->getKey(),
                'responsible_id_number' => $data['responsible_id_number'],
                'activity' => $data['activity'],
                'booking_date' => $data['date'],
                'start_time' => $data['start_time'].':00',
                'end_time' => $data['end_time'].':00',
                'duration_minutes' => $durationMinutes,
                'quantity' => $data['quantity'],
                'notes' => $data['notes'] ?? null,
                'status' => 'menunggu',
            ];

            if (Schema::hasColumn('mobile_equipment_requests', 'peminjaman_id')) {
                $payload['peminjaman_id'] = $peminjaman->getKey();
            }

            $mobileRequest = MobileEquipmentRequest::query()->create($payload);

            $remainingStock = (int) $equipment->stok - $data['quantity'];
            $stockChanges = ['stok' => $remainingStock];
            if ($remainingStock === 0) {
                $stockChanges['status_alat'] = 'tidak_tersedia';
            }
            DB::table('alats')
                ->where('id_alat', $equipment->getKey())
                ->update($stockChanges);

            return $mobileRequest;
        });

        return response()->json([
            'message' => 'Pengajuan peralatan berhasil disimpan.',
            'data' => [
                'id' => $equipmentRequest->getKey(),
                'status' => $equipmentRequest->status,
            ],
        ], 201)->header('Cache-Control', 'no-store');
    }

    public function destroy(Request $request, int $requestId): JsonResponse
    {
        abort_unless($request->user() && $request->user()->is_active, 401);

        DB::transaction(function () use ($request, $requestId): void {
            $equipmentRequest = MobileEquipmentRequest::query()
                ->whereKey($requestId)
                ->where('requester_id_number', $request->user()->id_number)
                ->lockForUpdate()
                ->firstOrFail();

            $peminjaman = null;
            if (
                Schema::hasColumn('mobile_equipment_requests', 'peminjaman_id') &&
                $equipmentRequest->peminjaman_id !== null
            ) {
                $peminjaman = Peminjaman::query()
                    ->whereKey($equipmentRequest->peminjaman_id)
                    ->lockForUpdate()
                    ->first();
            }

            $status = $peminjaman?->status_persetujuan ?? $equipmentRequest->status;
            if ($status !== 'menunggu') {
                throw ValidationException::withMessages([
                    'request' => 'Hanya pengajuan yang masih menunggu yang dapat dibatalkan.',
                ]);
            }

            $equipment = Alat::query()
                ->whereKey($equipmentRequest->equipment_id)
                ->lockForUpdate()
                ->first();

            if ($equipment !== null) {
                $restoredStock = (int) $equipment->stok + (int) $equipmentRequest->quantity;
                $stockChanges = ['stok' => $restoredStock];
                if (
                    $equipment->status_alat !== 'maintenance'
                    && $equipment->status_alat === 'tidak_tersedia'
                    && $restoredStock > 0
                ) {
                    $stockChanges['status_alat'] = 'tersedia';
                }

                DB::table('alats')
                    ->where('id_alat', $equipment->getKey())
                    ->update($stockChanges);
            }

            if ($peminjaman !== null) {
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
                $peminjaman->delete();
            }

            $equipmentRequest->delete();
        });

        return response()->json([
            'message' => 'Pengajuan peralatan berhasil dibatalkan.',
        ])->header('Cache-Control', 'no-store');
    }
}
