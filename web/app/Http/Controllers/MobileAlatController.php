<?php

namespace App\Http\Controllers;

use App\Models\Alat;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;

class MobileAlatController extends Controller
{
    public function index(Request $request)
    {
        $query = Alat::query();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name_alat', 'like', "%{$search}%")
                    ->orWhere('kode_alat', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status') && $request->status !== 'semua') {
            $query->where('status_alat', $request->status);
        }

        $alats = $query
            ->with('pic:id_number,name,phone_number')
            ->orderBy('id_alat', 'asc')
            ->get()
            ->map(function ($item) use ($request) {
                return [
                    'id_alat' => $item->id_alat,
                    'kode_alat' => $item->kode_alat,
                    'name_alat' => $item->name_alat,
                    'deskripsi_alat' => $item->deskripsi_alat,
                    'stok' => $item->stok,
                    'jumlah_unit' => $item->jumlah_unit,
                    'lokasi_penyimpanan' => $item->lokasi_penyimpanan,
                    'status_alat' => $item->status_alat,
                    'id_number_pic' => $item->id_number_pic,
                    'pic_name' => $item->pic?->name,
                    'pic_phone' => $item->pic?->phone_number,
                    'foto_url' => !empty($item->path_foto)
                        ? $request->getSchemeAndHttpHost() . '/api/alats/' . $item->id_alat . '/image'
                        : null,
                ];
            });

        return response()->json([
            'success' => true,
            'message' => 'Data katalog alat berhasil dimuat',
            'data' => $alats,
        ]);
    }

    public function image(int $id): Response
    {
        $alat = Alat::query()->whereKey($id)->firstOrFail();
        $rawFoto = $alat->path_foto;
        abort_if(empty($rawFoto), 404);

        $image = $rawFoto;

        if (is_string($rawFoto) && str_starts_with($rawFoto, 'data:image/')) {
            $commaPosition = strpos($rawFoto, ',');
            if ($commaPosition !== false) {
                $image = base64_decode(substr($rawFoto, $commaPosition + 1), true) ?: null;
            }
        } elseif (@getimagesizefromstring($rawFoto) === false && is_string($rawFoto)) {
            $isLikelyLegacyPath =
                !str_contains($rawFoto, "\0")
                && strlen($rawFoto) < 2048
                && preg_match('/^[A-Za-z0-9_.\/ -]+$/', $rawFoto);

            if ($isLikelyLegacyPath && Storage::disk('public')->exists($rawFoto)) {
                $image = Storage::disk('public')->get($rawFoto);
            } else {
                $plainBase64 = base64_decode($rawFoto, true);
                if ($plainBase64 !== false) {
                    $base64ImageInfo = @getimagesizefromstring($plainBase64);
                    if ($base64ImageInfo !== false) {
                        $image = $plainBase64;
                    }
                }
            }
        }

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