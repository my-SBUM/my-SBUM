<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Fasilitas;
use App\Models\Ruangan;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class KelolaRuanganController extends Controller
{
    /**
     * Generate kode ruangan otomatis dengan format RNG-001, RNG-002, dst.
     */
    private function generateKodeRuangan(): string
    {
        $lastRuangan = Ruangan::where('kode_ruangan', 'like', 'RNG-%')
            ->orderByRaw('CAST(SUBSTRING(kode_ruangan, 5) AS UNSIGNED) DESC')
            ->first();

        if ($lastRuangan && preg_match('/^RNG-(\d+)$/', $lastRuangan->kode_ruangan, $matches)) {
            $nextNumber = ((int) $matches[1]) + 1;
        } else {
            $nextNumber = (Ruangan::max('id_ruangan') ?? 0) + 1;
        }

        return 'RNG-' . str_pad($nextNumber, 3, '0', STR_PAD_LEFT);
    }

    /**
     * Cari id_gedung berdasarkan name_gedung di tabel gedungs; jika belum ada, buat baru.
     */
    private function resolveIdGedung(string $namaGedung): int
    {
        $namaGedung = trim($namaGedung);

        $gedung = DB::table('gedungs')
            ->where('name_gedung', $namaGedung)
            ->first();

        if ($gedung) {
            return (int) $gedung->id_gedung;
        }

        return (int) DB::table('gedungs')->insertGetId([
            'name_gedung' => $namaGedung,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Pastikan nomor_lantai ada di tabel lantai; jika belum ada, buat baru.
     */
    private function resolveNomorLantai(int $nomorLantai): int
    {
        $exists = DB::table('lantai')
            ->where('nomor_lantai', $nomorLantai)
            ->exists();

        if (!$exists) {
            DB::table('lantai')->insert([
                'nomor_lantai' => $nomorLantai,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return $nomorLantai;
    }

    /**
     * Gabungkan checkbox fasilitas[] dan input teks fasilitas_lainnya.
     */
    private function parseFasilitas(Request $request): array
    {
        $fasilitas = $request->input('fasilitas', []);

        if ($request->filled('fasilitas_lainnya')) {
            $tambahan = array_map('trim', explode(',', $request->input('fasilitas_lainnya')));
            $tambahan = array_filter($tambahan, fn($item) => $item !== '');
            $fasilitas = array_values(array_unique(array_merge($fasilitas, $tambahan)));
        }

        return $fasilitas;
    }

    public function index()
    {
        $ruangans = Ruangan::with('fasilitasRelasi')
            ->leftJoin('gedungs', 'ruangans.id_gedung', '=', 'gedungs.id_gedung')
            ->select('ruangans.*', 'gedungs.name_gedung as nama_gedung_asli')
            ->latest('ruangans.id_ruangan')
            ->get();

        $pics = User::where('role', 'pic')->get();
        $autoKodeRuangan = $this->generateKodeRuangan();

        return view('admin.kelola-ruangan', compact(
            'ruangans',
            'pics',
            'autoKodeRuangan'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name_ruangan' => 'required|string|max:255',
            'nama_gedung' => 'required|string|max:255',
            'nomor_lantai' => 'required|integer|min:1',
            'kapasitas' => 'required|integer|min:1',
            'id_number' => 'required|exists:users,id_number',
            'status_ruangan' => 'required|in:tersedia,tidak_tersedia',
            'fasilitas' => 'nullable|array',
            'fasilitas_lainnya' => 'nullable|string|max:500',
            'deskripsi_ruangan' => 'nullable|string',
            'foto_ruangan' => 'nullable|image|mimes:jpg,jpeg,png|max:5120',
        ]);

        $fotoBinary = null;
        if ($request->hasFile('foto_ruangan')) {
            $fotoBinary = file_get_contents($request->file('foto_ruangan')->getRealPath());
        }

        $idGedung = $this->resolveIdGedung($validated['nama_gedung']);
        $nomorLantai = $this->resolveNomorLantai((int) $validated['nomor_lantai']);
        $daftarFasilitas = $this->parseFasilitas($request);
        $kodeRuangan = $this->generateKodeRuangan();

        DB::transaction(function () use ($validated, $kodeRuangan, $idGedung, $nomorLantai, $fotoBinary, $daftarFasilitas) {
            $ruangan = Ruangan::create([
                'kode_ruangan' => $kodeRuangan,
                'name_ruangan' => $validated['name_ruangan'],
                'id_gedung' => $idGedung,
                'nomor_lantai' => $nomorLantai,
                'kapasitas' => $validated['kapasitas'],
                'id_number_pic' => $validated['id_number'],
                'status_ruangan' => $validated['status_ruangan'],
                'deskripsi_ruangan' => $validated['deskripsi_ruangan'] ?? null,
                'path_foto' => $fotoBinary,
            ]);

            foreach ($daftarFasilitas as $namaFasilitas) {
                Fasilitas::create([
                    'nama_fasilitas' => $namaFasilitas,
                    'id_ruangan' => $ruangan->id_ruangan,
                ]);
            }
        });

        return redirect()
            ->route('kelola.ruangan.admin')
            ->with('success', "Data ruangan baru ({$kodeRuangan}) dan fasilitasnya berhasil disimpan!");
    }

    public function update(Request $request, $id)
    {
        $ruangan = Ruangan::findOrFail($id);

        $validated = $request->validate([
            'name_ruangan' => 'required|string|max:255',
            'nama_gedung' => 'required|string|max:255',
            'nomor_lantai' => 'required|integer|min:1',
            'kapasitas' => 'required|integer|min:1',
            'id_number' => 'required|exists:users,id_number',
            'status_ruangan' => 'required|in:tersedia,tidak_tersedia',
            'fasilitas' => 'nullable|array',
            'fasilitas_lainnya' => 'nullable|string|max:500',
            'deskripsi_ruangan' => 'nullable|string',
            'foto_ruangan' => 'nullable|image|mimes:jpg,jpeg,png|max:5120',
        ]);

        $fotoBinary = $ruangan->path_foto;
        if ($request->hasFile('foto_ruangan')) {
            $fotoBinary = file_get_contents($request->file('foto_ruangan')->getRealPath());
        }

        $idGedung = $this->resolveIdGedung($validated['nama_gedung']);
        $nomorLantai = $this->resolveNomorLantai((int) $validated['nomor_lantai']);
        $daftarFasilitas = $this->parseFasilitas($request);

        DB::transaction(function () use ($ruangan, $validated, $idGedung, $nomorLantai, $fotoBinary, $daftarFasilitas) {
            $ruangan->update([
                'kode_ruangan' => $ruangan->kode_ruangan,
                'name_ruangan' => $validated['name_ruangan'],
                'id_gedung' => $idGedung,
                'nomor_lantai' => $nomorLantai,
                'kapasitas' => $validated['kapasitas'],
                'id_number_pic' => $validated['id_number'],
                'status_ruangan' => $validated['status_ruangan'],
                'deskripsi_ruangan' => $validated['deskripsi_ruangan'] ?? null,
                'path_foto' => $fotoBinary,
            ]);

            // Sinkronisasi ulang fasilitas: hapus yang lama, simpan yang baru
            Fasilitas::where('id_ruangan', $ruangan->id_ruangan)->delete();
            foreach ($daftarFasilitas as $namaFasilitas) {
                Fasilitas::create([
                    'nama_fasilitas' => $namaFasilitas,
                    'id_ruangan' => $ruangan->id_ruangan,
                ]);
            }
        });

        return redirect()
            ->route('kelola.ruangan.admin')
            ->with('success', 'Data ruangan dan fasilitasnya berhasil diperbarui!');
    }

    public function destroy($id)
    {
        $ruangan = Ruangan::findOrFail($id);

        DB::transaction(function () use ($ruangan) {
            Fasilitas::where('id_ruangan', $ruangan->id_ruangan)->delete();
            $ruangan->delete();
        });

        return redirect()
            ->route('kelola.ruangan.admin')
            ->with('success', 'Data ruangan berhasil dihapus.');
    }
}