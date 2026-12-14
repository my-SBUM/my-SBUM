<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Alat;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class KelolaPeralatanController extends Controller
{
    public function index(Request $request)
    {
        $query = Alat::with('pic');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name_alat', 'like', "%{$search}%")
                    ->orWhere('kode_alat', 'like', "%{$search}%")
                    ->orWhere('lokasi_penyimpanan', 'like', "%{$search}%")
                    ->orWhere('deskripsi_alat', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status_alat', $request->status);
        }

        $peralatans = $query->latest('id_alat')->paginate(6);

        $totalTersedia = Alat::where('status_alat', 'tersedia')->sum('stok');
        $totalAlat = Alat::sum('jumlah_unit');
        $totalMaintenance = Alat::whereIn('status_alat', ['maintenance', 'tidak_tersedia'])->sum('jumlah_unit');

        $pics = User::where('role', 'pic')->get();

        return view('admin.kelola-peralatan', compact(
            'peralatans',
            'totalTersedia',
            'totalAlat',
            'totalMaintenance',
            'pics'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name_alat' => 'required|string|max:255',
            'kode_alat' => 'required|string|max:255|unique:alats,kode_alat',
            'stok' => 'required|integer|min:0',
            'jumlah_unit' => 'required|integer|min:1',
            'lokasi_penyimpanan' => 'required|string|max:255',
            'status_alat' => 'required|in:tersedia,tidak_tersedia,maintenance',
            'id_number_pic' => 'nullable|exists:users,id_number',
            'deskripsi_alat' => 'nullable|string',
            'foto' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $pathFoto = null;
        if ($request->hasFile('foto')) {
            $pathFoto = $request->file('foto')->store('peralatan', 'public');
        }

        Alat::create([
            'kode_alat' => strtoupper($validated['kode_alat']),
            'name_alat' => $validated['name_alat'],
            'deskripsi_alat' => $validated['deskripsi_alat'] ?? null,
            'stok' => $validated['stok'],
            'jumlah_unit' => $validated['jumlah_unit'],
            'lokasi_penyimpanan' => $validated['lokasi_penyimpanan'],
            'status_alat' => $validated['status_alat'],
            'id_number_pic' => $validated['id_number_pic'] ?? null,
            'path_foto' => $pathFoto,
        ]);

        return redirect()
            ->route('kelola.peralatan.admin')
            ->with('success', 'Data peralatan baru berhasil disimpan ke database!');
    }

    public function update(Request $request, $id)
    {
        $alat = Alat::findOrFail($id);

        $validated = $request->validate([
            'name_alat' => 'required|string|max:255',
            'kode_alat' => [
                'required',
                'string',
                'max:255',
                Rule::unique('alats', 'kode_alat')->ignore($alat->id_alat, 'id_alat'),
            ],
            'stok' => 'required|integer|min:0',
            'jumlah_unit' => 'required|integer|min:1',
            'lokasi_penyimpanan' => 'required|string|max:255',
            'status_alat' => 'required|in:tersedia,tidak_tersedia,maintenance',
            'id_number_pic' => 'nullable|exists:users,id_number',
            'deskripsi_alat' => 'nullable|string',
            'foto' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $pathFoto = $alat->path_foto;
        if ($request->hasFile('foto')) {
            if ($alat->path_foto && Storage::disk('public')->exists($alat->path_foto)) {
                Storage::disk('public')->delete($alat->path_foto);
            }
            $pathFoto = $request->file('foto')->store('peralatan', 'public');
        }

        $alat->update([
            'kode_alat' => strtoupper($validated['kode_alat']),
            'name_alat' => $validated['name_alat'],
            'deskripsi_alat' => $validated['deskripsi_alat'] ?? null,
            'stok' => $validated['stok'],
            'jumlah_unit' => $validated['jumlah_unit'],
            'lokasi_penyimpanan' => $validated['lokasi_penyimpanan'],
            'status_alat' => $validated['status_alat'],
            'id_number_pic' => $validated['id_number_pic'] ?? null,
            'path_foto' => $pathFoto,
        ]);

        return redirect()
            ->route('kelola.peralatan.admin')
            ->with('success', 'Data peralatan berhasil diperbarui!');
    }

    public function destroy($id)
    {
        $alat = Alat::findOrFail($id);

        if ($alat->path_foto && Storage::disk('public')->exists($alat->path_foto)) {
            Storage::disk('public')->delete($alat->path_foto);
        }

        $alat->delete();

        return redirect()
            ->route('kelola.peralatan.admin')
            ->with('success', 'Data peralatan berhasil dihapus.');
    }
}