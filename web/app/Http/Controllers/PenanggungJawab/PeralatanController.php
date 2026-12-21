<?php

namespace App\Http\Controllers\PenanggungJawab;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PeralatanController extends Controller
{
    public function index()
    {
        $alats = collect();

        if (Schema::hasTable('alats')) {
            $userCols = Schema::hasTable('users') ? Schema::getColumnListing('users') : [];
            $userPk = in_array('id_number', $userCols, true) ? 'id_number' : (in_array('id_user', $userCols, true) ? 'id_user' : 'id');
            $userNameCol = in_array('nama', $userCols, true) ? 'nama' : 'name';

            $query = DB::table('alats')
                ->leftJoin('users as pic', 'alats.id_number_pic', '=', "pic.{$userPk}")
                ->select(
                    'alats.*',
                    "pic.{$userNameCol} as pic_nama"
                )
                ->orderBy('alats.name_alat');

            $alats = $query->get();
        }

        return view('pj.peralatan', compact('alats'));
    }

    public function storePinjam(Request $request)
    {
        $request->validate([
            'id_alat' => 'required|exists:alats,id_alat',
            'hari_tanggal' => 'required|date',
            'jam_mulai' => 'required',
            'jam_selesai' => 'required|after:jam_mulai',
            'name_kegiatan' => 'required|string|max:255',
            'jumlah' => 'nullable|integer|min:1',
            'keterangan' => 'nullable|string|max:1000',
            'lampiran_pdf' => 'nullable|file|mimes:pdf|max:2048',
        ], [
            'lampiran_pdf.mimes' => 'Lampiran harus berformat PDF.',
            'lampiran_pdf.max' => 'Ukuran file PDF maksimal 2 MB.',
        ]);

        $user = Auth::user();
        $userCols = Schema::hasTable('users') ? Schema::getColumnListing('users') : [];
        $userPk = in_array('id_number', $userCols, true) ? 'id_number' : (in_array('id_user', $userCols, true) ? 'id_user' : 'id');
        $idUser = $user->{$userPk} ?? $user->id;
        $jumlahPinjam = max(1, (int) ($request->jumlah ?? 1));

        $peminjamanCols = Schema::getColumnListing('peminjaman');
        $alatCols = Schema::getColumnListing('alats');

        // Gunakan transaction agar simpan peminjaman & pengurangan stok selalu sinkron
        $hasil = DB::transaction(function () use ($request, $idUser, $jumlahPinjam, $peminjamanCols, $alatCols) {
            $alat = DB::table('alats')
                ->where('id_alat', $request->id_alat)
                ->lockForUpdate()
                ->first();

            if (!$alat) {
                return ['ok' => false, 'message' => 'Data peralatan tidak ditemukan.'];
            }

            $stokSaatIni = (int) ($alat->stok ?? 0);
            if ($stokSaatIni < $jumlahPinjam) {
                return [
                    'ok' => false,
                    'message' => "Jumlah pinjam ({$jumlahPinjam}) melebihi stok yang tersedia ({$stokSaatIni}).",
                ];
            }

            $data = [
                'id_peminjam' => $idUser,
                'id_alat' => $request->id_alat,
                'id_ruangan' => null,
                'hari_tanggal' => $request->hari_tanggal,
                'jam_mulai' => $request->jam_mulai,
                'jam_selesai' => $request->jam_selesai,
                'name_kegiatan' => $request->name_kegiatan,
                'status_persetujuan' => 'menunggu',
            ];

            if (in_array('jumlah', $peminjamanCols, true)) {
                $data['jumlah'] = $jumlahPinjam;
            }

            if (in_array('keterangan', $peminjamanCols, true)) {
                $data['keterangan'] = $request->keterangan;
            } elseif (in_array('deskripsi', $peminjamanCols, true)) {
                $data['deskripsi'] = $request->keterangan;
            }

            // Simpan lampiran PDF ke database (base64) jika ada file yang diunggah
            if ($request->hasFile('lampiran_pdf')) {
                $file = $request->file('lampiran_pdf');
                $pdfBase64 = base64_encode(file_get_contents($file->getRealPath()));

                if (in_array('lampiran_pdf', $peminjamanCols, true)) {
                    $data['lampiran_pdf'] = $pdfBase64;
                } elseif (in_array('lampiran', $peminjamanCols, true)) {
                    $data['lampiran'] = $pdfBase64;
                } elseif (in_array('file_pendukung', $peminjamanCols, true)) {
                    $data['file_pendukung'] = $pdfBase64;
                }
            }

            if (in_array('created_at', $peminjamanCols, true)) {
                $data['created_at'] = now();
            }
            if (in_array('updated_at', $peminjamanCols, true)) {
                $data['updated_at'] = now();
            }

            $idPeminjaman = DB::table('peminjaman')->insertGetId($data);

            // Kurangi stok alat di database sesuai jumlah yang dipinjam (misal: 10 - 3 = 7)
            $sisaStok = $stokSaatIni - $jumlahPinjam;
            DB::table('alats')
                ->where('id_alat', $request->id_alat)
                ->decrement('stok', $jumlahPinjam);

            // Jika stok habis (0), ubah status alat menjadi tidak_tersedia
            if ($sisaStok <= 0 && in_array('status_alat', $alatCols, true)) {
                $updateAlat = ['status_alat' => 'tidak_tersedia'];
                if (in_array('updated_at', $alatCols, true)) {
                    $updateAlat['updated_at'] = now();
                }
                DB::table('alats')
                    ->where('id_alat', $request->id_alat)
                    ->update($updateAlat);
            }

            // Kirim notifikasi awal agar muncul di monitoring
            if (Schema::hasTable('notifikasis')) {
                DB::table('notifikasis')->insert([
                    'id_peminjam' => (string) $idUser,
                    'sumber_tabel' => 'peminjaman',
                    'id_referensi' => (string) $idPeminjaman,
                    'tahap' => 'PJ',
                    'status_peminjaman' => 'Menunggu Persetujuan',
                    'judul' => 'Pengajuan Peminjaman Alat Baru',
                    'pesan' => 'Pengajuan peminjaman ' . ($alat->name_alat ?? 'Alat') . " sebanyak {$jumlahPinjam} unit berhasil dikirim (sisa stok: {$sisaStok}).",
                    'is_read' => false,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            return [
                'ok' => true,
                'sisa_stok' => $sisaStok,
            ];
        });

        if (!$hasil['ok']) {
            return back()->withErrors(['jumlah' => $hasil['message']])->withInput();
        }

        return back()->with('success', "Pengajuan peminjaman {$jumlahPinjam} unit alat berhasil dikirim. Sisa stok saat ini: {$hasil['sisa_stok']} unit.");
    }
}