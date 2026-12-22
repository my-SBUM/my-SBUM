<?php

namespace App\Http\Controllers\PenanggungJawab;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class RuanganController extends Controller
{
    public function index()
    {
        $ruangans = collect();

        if (Schema::hasTable('ruangans')) {
            $userCols = Schema::hasTable('users') ? Schema::getColumnListing('users') : [];
            $userPk = in_array('id_number', $userCols, true) ? 'id_number' : (in_array('id_user', $userCols, true) ? 'id_user' : 'id');
            $userNameCol = in_array('nama', $userCols, true) ? 'nama' : 'name';

            $ruangans = DB::table('ruangans')
                ->leftJoin('users as pic', 'ruangans.id_number_pic', '=', "pic.{$userPk}")
                ->select(
                    'ruangans.*',
                    "pic.{$userNameCol} as pic_nama"
                )
                ->orderBy('ruangans.name_ruangan')
                ->get();
        }

        return view('pj.ruangan', compact('ruangans'));
    }

    public function storePinjam(Request $request)
    {
        $request->validate([
            'id_ruangan' => 'required|exists:ruangans,id_ruangan',
            'hari_tanggal' => 'required|date',
            'jam_mulai' => 'required',
            'jam_selesai' => 'required|after:jam_mulai',
            'name_kegiatan' => 'required|string|max:255',
            'keterangan' => 'nullable|string|max:1000',
        ]);

        $user = Auth::user();
        $userCols = Schema::hasTable('users') ? Schema::getColumnListing('users') : [];
        $userPk = in_array('id_number', $userCols, true) ? 'id_number' : (in_array('id_user', $userCols, true) ? 'id_user' : 'id');
        $idUser = $user->{$userPk} ?? $user->id;

        $peminjamanCols = Schema::getColumnListing('peminjaman');

        $hasil = DB::transaction(function () use ($request, $idUser, $peminjamanCols) {
            $ruangan = DB::table('ruangans')
                ->where('id_ruangan', $request->id_ruangan)
                ->lockForUpdate()
                ->first();

            if (!$ruangan) {
                return ['ok' => false, 'message' => 'Data ruangan tidak ditemukan.'];
            }

            $data = [
                'id_peminjam' => $idUser,
                'id_alat' => null,
                'id_ruangan' => $request->id_ruangan,
                'hari_tanggal' => $request->hari_tanggal,
                'jam_mulai' => $request->jam_mulai,
                'jam_selesai' => $request->jam_selesai,
                'name_kegiatan' => $request->name_kegiatan,
                'status_persetujuan' => 'menunggu',
            ];

            if (in_array('keterangan', $peminjamanCols, true)) {
                $data['keterangan'] = $request->keterangan;
            } elseif (in_array('deskripsi', $peminjamanCols, true)) {
                $data['deskripsi'] = $request->keterangan;
            }

            if (in_array('created_at', $peminjamanCols, true)) {
                $data['created_at'] = now();
            }
            if (in_array('updated_at', $peminjamanCols, true)) {
                $data['updated_at'] = now();
            }

            $idPeminjaman = DB::table('peminjaman')->insertGetId($data);

            // Kirim notifikasi awal agar muncul di monitoring
            if (Schema::hasTable('notifikasis')) {
                DB::table('notifikasis')->insert([
                    'id_peminjam' => (string) $idUser,
                    'sumber_tabel' => 'peminjaman',
                    'id_referensi' => (string) $idPeminjaman,
                    'tahap' => 'PJ',
                    'status_peminjaman' => 'Menunggu Persetujuan',
                    'judul' => 'Pengajuan Peminjaman Ruangan Baru',
                    'pesan' => 'Pengajuan peminjaman ' . ($ruangan->name_ruangan ?? 'Ruangan') . ' berhasil dikirim dan menunggu persetujuan.',
                    'is_read' => false,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            return ['ok' => true];
        });

        if (!$hasil['ok']) {
            return back()->withErrors(['id_ruangan' => $hasil['message']])->withInput();
        }

        return back()->with('success', 'Pengajuan peminjaman ruangan berhasil dikirim dan menunggu persetujuan.');
    }
}