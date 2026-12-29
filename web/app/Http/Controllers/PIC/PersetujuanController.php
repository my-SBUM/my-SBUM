<?php

namespace App\Http\Controllers\PIC;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PersetujuanController extends Controller
{
    public function index()
    {
        $user     = Auth::user();
        $userCols = Schema::hasTable('users') ? Schema::getColumnListing('users') : [];
        $userPk   = in_array('id_number', $userCols, true)
            ? 'id_number'
            : (in_array('id_user', $userCols, true) ? 'id_user' : 'id');
        $userNameCol = in_array('nama', $userCols, true) ? 'nama' : 'name';
        $picId       = $user->{$userPk} ?? $user->id;

        $telahDisetujui = 0;
        $perluDisetujui = 0;
        $telahDitolak   = 0;
        $peminjamans    = collect();

        if (Schema::hasTable('peminjaman')) {
            // Query dasar khusus alat & ruangan yang menjadi tanggung jawab PIC yang login
            $baseQuery = DB::table('peminjaman')
                ->leftJoin('users as peminjam', 'peminjaman.id_peminjam', '=', "peminjam.{$userPk}")
                ->leftJoin('alats', 'peminjaman.id_alat', '=', 'alats.id_alat')
                ->leftJoin('ruangans', 'peminjaman.id_ruangan', '=', 'ruangans.id_ruangan')
                ->where(function ($q) use ($picId) {
                    $q->where('alats.id_number_pic', $picId)
                      ->orWhere('ruangans.id_number_pic', $picId);
                });

            // Hitung indikator khusus PIC (case-insensitive & mencakup variasi status)
            $telahDisetujui = (clone $baseQuery)
                ->whereRaw('LOWER(peminjaman.status_persetujuan) IN (?, ?)', ['disetujui', 'diterima'])
                ->count();

            $perluDisetujui = (clone $baseQuery)
                ->whereRaw('LOWER(peminjaman.status_persetujuan) = ?', ['menunggu'])
                ->count();

            $telahDitolak = (clone $baseQuery)
                ->whereRaw('LOWER(peminjaman.status_persetujuan) IN (?, ?)', ['ditolak', 'dibatalkan'])
                ->count();

            // Ambil daftar pengajuan khusus PIC
            $peminjamans = (clone $baseQuery)
                ->select(
                    'peminjaman.*',
                    "peminjam.{$userNameCol} as peminjam_nama",
                    'alats.name_alat as alat_nama',
                    'ruangans.name_ruangan as ruang_nama'
                )
                ->orderByDesc('peminjaman.id_peminjaman')
                ->get();
        }

        return view('pic.persetujuan', compact(
            'telahDisetujui',
            'perluDisetujui',
            'telahDitolak',
            'peminjamans'
        ));
    }
}