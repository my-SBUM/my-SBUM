<?php

namespace App\Http\Controllers\PIC;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class KelolaPeralatanController extends Controller
{
    /**
     * Menampilkan daftar peralatan untuk role PIC.
     */
    public function index()
    {
        $alats = DB::table('alats')
            ->orderByDesc('id_alat')
            ->get();

        // Ambil daftar user dengan posisi/role PIC (aman untuk variasi nama kolom)
        $userCols = Schema::hasTable('users') ? Schema::getColumnListing('users') : [];
        $roleCol = in_array('role', $userCols, true)
            ? 'role'
            : (in_array('posisi', $userCols, true) ? 'posisi' : null);

        $picsQuery = DB::table('users');
        if ($roleCol) {
            $picsQuery->whereRaw("LOWER({$roleCol}) = ?", ['pic']);
        }
        $pics = $picsQuery->get();

        return view('pic.kelola-peralatan', compact('alats', 'pics'));
    }

    /**
     * Memperbarui data peralatan oleh PIC (tanpa hak tambah/hapus).
     * Perubahan langsung tersimpan di database sehingga tersinkron ke web & mobile.
     */
    public function update(Request $request, $id)
    {
        $alat = DB::table('alats')->where('id_alat', $id)->first();
        if (!$alat) {
            return redirect()
                ->route('kelola.peralatan.pic')
                ->withErrors(['Data peralatan tidak ditemukan.']);
        }

        $validated = $request->validate([
            'name_alat' => 'required|string|max:255',
            'stok' => 'required|integer|min:0',
            'jumlah' => 'required|integer|min:0',
            'status_alat' => 'required|in:tersedia,dipinjam,rusak,maintenance',
            'lokasi_penyimpanan' => 'required|string|max:255',
            'id_number_pic' => 'nullable|string|max:100',
            'deskripsi_alat' => 'nullable|string',
            'foto_alat' => 'nullable|image|mimes:jpg,jpeg,png|max:5120',
        ]);

        // Cek kolom yang tersedia di tabel `alats` agar tidak error jika ada perbedaan nama kolom
        $alatCols = Schema::getColumnListing('alats');

        $updateData = [
            'name_alat' => $validated['name_alat'],
            'stok' => $validated['stok'],
            'status_alat' => strtolower($validated['status_alat']),
            'lokasi_penyimpanan' => $validated['lokasi_penyimpanan'],
        ];

        if (in_array('jumlah', $alatCols, true)) {
            $updateData['jumlah'] = $validated['jumlah'];
        }

        if (in_array('id_number_pic', $alatCols, true)) {
            $updateData['id_number_pic'] = $validated['id_number_pic'] ?: null;
        }

        if (in_array('deskripsi_alat', $alatCols, true)) {
            $updateData['deskripsi_alat'] = $validated['deskripsi_alat'] ?? '';
        } elseif (in_array('deskripsi', $alatCols, true)) {
            $updateData['deskripsi'] = $validated['deskripsi_alat'] ?? '';
        }

        if (in_array('updated_at', $alatCols, true)) {
            $updateData['updated_at'] = now();
        }

        // Jika PIC mengunggah foto baru, simpan langsung sebagai BLOB di database
        if ($request->hasFile('foto_alat') && in_array('path_foto', $alatCols, true)) {
            $updateData['path_foto'] = file_get_contents($request->file('foto_alat')->getRealPath());
        }

        DB::table('alats')
            ->where('id_alat', $id)
            ->update($updateData);

        return redirect()
            ->route('kelola.peralatan.pic')
            ->with('success', 'Data peralatan berhasil diperbarui.');
    }
}