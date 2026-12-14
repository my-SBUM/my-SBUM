<?php

namespace App\Http\Controllers;

use App\Models\Alat;
use Illuminate\Http\Request;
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
            ->map(function ($item) {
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
                'foto_url' => $item->path_foto
                    ? url('api/alats/' . $item->id_alat . '/image')
                    : null,
            ];
            });

        return response()->json([
            'success' => true,
            'message' => 'Data katalog alat berhasil dimuat',
            'data' => $alats,
        ]);
    }

    public function image($id)
    {
        $alat = Alat::where('id_alat', $id)->firstOrFail();

        if (!$alat->path_foto || !Storage::disk('public')->exists($alat->path_foto)) {
            abort(404);
        }

        return Storage::disk('public')->response($alat->path_foto);
    }
}