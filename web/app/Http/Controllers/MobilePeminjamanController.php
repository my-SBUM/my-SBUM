<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class MobilePeminjamanController extends Controller
{
    private function periksaPeminjam(Request $request): void
    {
        abort_unless($request->user()->isActiveBorrower(),
            403, 'Pengajuan hanya tersedia untuk akun peminjam aktif.');
    }

    public function pilihan(Request $request): JsonResponse
    {
        $this->periksaPeminjam($request);
        $jenis = $request->validate(['jenis' => ['required', Rule::in(['ruangan', 'alat'])]])['jenis'];
        $mahasiswa = $request->user()->role === 'mahasiswa';
        $fasilitas = DB::table($jenis === 'ruangan' ? 'ruangans' : 'alats')
            ->where("status_{$jenis}", 'tersedia')
            ->orderBy("kode_{$jenis}")
            ->get(["id_{$jenis} as id", "kode_{$jenis} as kode", "name_{$jenis} as nama"]);

        return response()->json([
            'fasilitas' => $fasilitas,
            'perlu_pj' => $mahasiswa,
            'dosen' => $mahasiswa ? DB::table('users')->where('role', 'lecturer')->where('is_active', true)
                ->orderBy('name')->get(['id_number as id', 'name as nama']) : [],
        ]);
    }

    private function aturanJadwal(): array
    {
        return [
            'jenis' => ['required', Rule::in(['ruangan', 'alat'])],
            'fasilitas_id' => ['required', 'integer', 'min:1'],
            'tanggal' => ['required', 'date_format:Y-m-d'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i', 'after:jam_mulai'],
        ];
    }

    private function periksaWaktu(array $data): void
    {
        $tanggal = $data['tanggal'];
        if ($tanggal.' '.$data['jam_mulai'] <= now('Asia/Jakarta')->format('Y-m-d H:i')) {
            throw ValidationException::withMessages(['tanggal' => 'Pilih jadwal yang akan datang (WIB).']);
        }
    }

    private function periksaBentrok(array $data): void
    {
        $kolom = 'id_'.$data['jenis'];
        $tanggal = $data['tanggal'];
        $bentrok = DB::table('peminjaman')->where($kolom, $data['fasilitas_id'])
            ->whereIn('status_persetujuan', ['menunggu', 'disetujui'])
            ->whereRaw('COALESCE(tanggal_mulai, hari_tanggal) <= ?', [$tanggal])
            ->whereRaw('COALESCE(tanggal_selesai, tanggal_mulai, hari_tanggal) >= ?', [$tanggal])
            ->whereRaw("(COALESCE(tanggal_mulai, hari_tanggal) < ? OR COALESCE(jam_mulai, '00:00:00') < ?)", [$tanggal, $data['jam_selesai'].':00'])
            ->whereRaw("(COALESCE(tanggal_selesai, tanggal_mulai, hari_tanggal) > ? OR COALESCE(jam_selesai, '24:00:00') > ?)", [$tanggal, $data['jam_mulai'].':00'])
            ->exists();
        abort_if($bentrok, 409, 'Jadwal sudah terisi. Pilih waktu lain.');
    }

    public function cekJadwal(Request $request): JsonResponse
    {
        $this->periksaPeminjam($request);
        $data = $request->validate($this->aturanJadwal());
        $jenis = $data['jenis'];
        abort_unless(DB::table($jenis === 'ruangan' ? 'ruangans' : 'alats')
            ->where("id_{$jenis}", $data['fasilitas_id'])->where("status_{$jenis}", 'tersedia')->exists(),
            409, 'Fasilitas tidak tersedia.');
        $this->periksaWaktu($data);
        $this->periksaBentrok($data);

        return response()->json(['tersedia' => true]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->periksaPeminjam($request);
        $mahasiswa = $request->user()->role === 'mahasiswa';
        $data = $request->validate([
            ...$this->aturanJadwal(),
            'name_kegiatan' => ['required', 'string', 'max:255'],
            'jenis_kegiatan' => ['required', Rule::in(['akademik', 'non-akademik'])],
            'keterangan' => ['nullable', 'string', 'max:3000'],
            'pj' => [Rule::requiredIf($mahasiswa), Rule::prohibitedIf(! $mahasiswa), 'nullable', 'integer',
                Rule::exists('users', 'id_number')->where('role', 'lecturer')->where('is_active', true)],
            'surat' => ['required', 'file', 'mimes:pdf', 'max:2048'],
        ], [
            'pj.required' => 'Pilih dosen penanggung jawab.',
            'pj.exists' => 'Dosen penanggung jawab tidak tersedia.',
            'jam_selesai.after' => 'Jam selesai harus setelah jam mulai.',
            'surat.mimes' => 'Surat permohonan harus berupa PDF.',
        ]);
        $jenis = $data['jenis'];
        $kolom = "id_{$jenis}";
        $tanggal = $data['tanggal'];
        $this->periksaWaktu($data);

        $path = null;
        try {
            $id = DB::transaction(function () use ($request, $data, $jenis, $kolom, $tanggal, $mahasiswa, &$path) {
                // Semua pengajuan untuk unit yang sama diperiksa bergiliran.
                $kolomPic = $jenis === 'ruangan' ? 'id_number' : 'id_number_pic';
                $fasilitas = DB::table($jenis === 'ruangan' ? 'ruangans' : 'alats')
                    ->where($kolom, $data['fasilitas_id'])->lockForUpdate()->first(["status_{$jenis}", $kolomPic]);
                abort_if(! $fasilitas || $fasilitas->{"status_{$jenis}"} !== 'tersedia', 409, 'Fasilitas tidak tersedia.');
                $penyetuju = $mahasiswa ? $data['pj'] : $fasilitas->$kolomPic;
                abort_unless($penyetuju && DB::table('users')->where('id_number', $penyetuju)->where('is_active', true)
                    ->where('role', $mahasiswa ? 'lecturer' : 'pic')->exists(), 409, 'Penyetuju fasilitas belum tersedia.');

                $this->periksaBentrok($data);

                $now = now();
                $id = DB::table('peminjaman')->insertGetId([
                    $kolom => $data['fasilitas_id'], 'id_peminjam' => $request->user()->id_number,
                    'name_kegiatan' => $data['name_kegiatan'], 'jenis_kegiatan' => $data['jenis_kegiatan'],
                    'hari_tanggal' => $tanggal, 'tanggal_mulai' => $tanggal, 'tanggal_selesai' => $tanggal,
                    'jam_mulai' => $data['jam_mulai'].':00', 'jam_selesai' => $data['jam_selesai'].':00',
                    'keterangan' => $data['keterangan'] ?? null, 'status_persetujuan' => 'menunggu',
                    'dibuat_pada' => $now, 'diubah_pada' => $now, 'created_at' => $now, 'updated_at' => $now,
                ], 'id_peminjaman');
                DB::table('persetujuans')->insert([
                    'id_peminjaman' => $id, 'id_number_penyetuju' => $penyetuju,
                    'status_persetujuan' => 'menunggu', 'created_at' => $now, 'updated_at' => $now,
                ]);
                $path = "peminjaman/{$id}/surat.pdf";
                if (! $request->file('surat')->storeAs("peminjaman/{$id}", 'surat.pdf', 'local')) {
                    throw new \RuntimeException('Penyimpanan surat gagal.');
                }

                return $id;
            });
        } catch (Throwable $error) {
            if ($path !== null) {
                Storage::disk('local')->delete($path);
            }
            throw $error;
        }

        return response()->json(['id_peminjaman' => $id, 'status_persetujuan' => 'menunggu'], 201);
    }
}
