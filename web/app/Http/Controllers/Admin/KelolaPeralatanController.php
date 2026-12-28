<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Alat;
use App\Models\User;
use Illuminate\Http\Request;

class KelolaPeralatanController extends Controller
{
    /**
     * Generate kode alat otomatis dengan format ALT-001, ALT-002, dst.
     */
    private function generateKodeAlat(): string
    {
        $lastAlat = Alat::where('kode_alat', 'like', 'ALT-%')
            ->orderByRaw('CAST(SUBSTRING(kode_alat, 5) AS UNSIGNED) DESC')
            ->first();

        $nextNumber = 1;
        if ($lastAlat && preg_match('/^ALT-(\d+)$/', $lastAlat->kode_alat, $matches)) {
            $nextNumber = ((int) $matches[1]) + 1;
        }

        return 'ALT-' . str_pad($nextNumber, 3, '0', STR_PAD_LEFT);
    }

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

        // Total semua unit terdaftar
        $totalAlat = Alat::sum('jumlah_unit');

        // Total stok siap pakai (hanya dari alat berstatus tersedia)
        $totalTersedia = Alat::where('status_alat', 'tersedia')->sum('stok');

        // Total unit tidak tersedia / maintenance:
        // - Seluruh jumlah_unit jika status alat 'maintenance' atau 'tidak_tersedia'
        // - Ditambah selisih (jumlah_unit - stok) jika status alat 'tersedia'
        $totalMaintenance = Alat::selectRaw(
            "SUM(CASE 
                WHEN status_alat IN ('maintenance', 'tidak_tersedia') THEN jumlah_unit 
                ELSE GREATEST(jumlah_unit - stok, 0) 
            END) as total"
        )->value('total') ?? 0;

        $pics = User::where('role', 'pic')->get();

        // Kirim preview kode otomatis ke modal Tambah Peralatan
        $autoKodeAlat = $this->generateKodeAlat();

        return view('admin.kelola-peralatan', compact(
            'peralatans',
            'totalTersedia',
            'totalAlat',
            'totalMaintenance',
            'pics',
            'autoKodeAlat'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name_alat' => 'required|string|max:255',
            'stok' => 'required|integer|min:0',
            'jumlah_unit' => 'required|integer|min:1',
            'lokasi_penyimpanan' => 'required|string|max:255',
            'status_alat' => 'required|in:tersedia,tidak_tersedia,maintenance',
            'id_number_pic' => 'nullable|exists:users,id_number',
            'deskripsi_alat' => 'nullable|string',
            'foto' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        // Simpan gambar langsung sebagai binary (BLOB) di database
        $pathFoto = null;
        if ($request->hasFile('foto')) {
            $pathFoto = file_get_contents($request->file('foto')->getRealPath());
        }

        // Generate ulang kode alat di server agar selalu unik & berurutan
        $kodeAlat = $this->generateKodeAlat();

        Alat::create([
            'kode_alat' => $kodeAlat,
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
            ->with('success', "Data peralatan baru ({$kodeAlat}) berhasil disimpan ke database!");
    }

    public function update(Request $request, $id)
    {
        $alat = Alat::findOrFail($id);

        $validated = $request->validate([
            'name_alat' => 'required|string|max:255',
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
            // Langsung timpa dengan binary gambar baru tanpa memanggil Storage::disk('public')
            $pathFoto = file_get_contents($request->file('foto')->getRealPath());
        }

        $alat->update([
            'kode_alat' => $alat->kode_alat, // Tetap pakai kode asli (terkunci)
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
        $alat->delete();

        return redirect()
            ->route('kelola.peralatan.admin')
            ->with('success', 'Data peralatan berhasil dihapus.');
    }
}