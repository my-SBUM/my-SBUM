<?php

namespace App\Http\Controllers;

use App\Models\Ruangan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class MobileRuanganController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $ruangans = Ruangan::query()
            ->leftJoin('gedungs', 'gedungs.id_gedung', '=', 'ruangans.id_gedung')
            ->leftJoin('users', 'users.id_number', '=', 'ruangans.id_number_pic')
            ->select([
                'ruangans.id_ruangan',
                'ruangans.kode_ruangan',
                'ruangans.name_ruangan',
                'ruangans.kapasitas',
                'ruangans.deskripsi_ruangan',
                'ruangans.status_ruangan',
                'ruangans.id_gedung',
                'ruangans.nomor_lantai',
                'gedungs.name_gedung',
                'users.name as pic_user_name',
                'users.phone_number as pic_phone',
            ])
            ->selectRaw('CASE WHEN LENGTH(ruangans.path_foto) > 0 THEN 1 ELSE 0 END AS has_photo')
            ->with('fasilitasRelasi')
            ->orderByDesc('ruangans.id_ruangan')
            ->get();

        return response()->json([
            'data' => $ruangans->map(fn (Ruangan $ruangan) => [
                'id' => $ruangan->id_ruangan,
                'name' => $ruangan->name_ruangan,
                'room_code' => $ruangan->kode_ruangan,
                'description' => $ruangan->deskripsi_teks,
                'pic_name' => $ruangan->pic_user_name ?? $ruangan->pic_name,
                'pic_phone' => $ruangan->pic_phone,
                'building' => $ruangan->name_gedung,
                'floor' => $ruangan->nomor_lantai === null ? null : (int) $ruangan->nomor_lantai,
                'location' => $ruangan->lokasi_teks,
                'capacity' => $ruangan->kapasitas === null ? 0 : (int) $ruangan->kapasitas,
                'status' => $ruangan->status_ruangan,
                'facilities' => $ruangan->fasilitasRelasi->pluck('nama_fasilitas')->values(),
                'image_url' => ! $ruangan->has_photo
                    ? null
                    : $request->getSchemeAndHttpHost().'/api/rooms/'.$ruangan->id_ruangan.'/image',
            ])->values(),
        ])->header('Cache-Control', 'no-store');
    }

    public function image(int $room): Response
    {
        $image = Ruangan::query()->whereKey($room)->value('path_foto');
        abort_if(empty($image), 404);

        $imageInfo = @getimagesizefromstring($image);
        $mime = $imageInfo['mime'] ?? null;
        abort_unless(in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true), 404);

        return response($image)
            ->header('Content-Type', $mime)
            ->header('Content-Disposition', 'inline')
            ->header('Cache-Control', 'no-store')
            ->header('X-Content-Type-Options', 'nosniff');
    }
}
