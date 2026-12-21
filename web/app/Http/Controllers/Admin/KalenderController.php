<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class KalenderController extends Controller
{
    public function indexKepala()
    {
        return view('kepala.kalender');
    }

    public function indexAdmin()
    {
        return view('admin.kalender');
    }

    private function findColumn(array $columns, array $candidates): ?string
    {
        foreach ($candidates as $col) {
            if (in_array($col, $columns, true)) {
                return $col;
            }
        }
        return null;
    }

    private function normalizeStatus(?string $rawStatus): string
    {
        $status = strtolower(trim($rawStatus ?? 'menunggu'));

        return match (true) {
            str_contains($status, 'tolak')
            || str_contains($status, 'rejected')
            || str_contains($status, 'batal') => 'Ditolak',

            str_contains($status, 'menunggu') || str_contains($status, 'pending') => 'Menunggu',

            str_contains($status, 'setuju')
            || str_contains($status, 'terima')
            || str_contains($status, 'approved')
            || str_contains($status, 'accept')
            || str_contains($status, 'selesai') => 'Disetujui',

            default => 'Menunggu',
        };
    }

    public function getEvents(Request $request)
    {
        try {
            $groupedEvents = [];
            $userCols = Schema::hasTable('users') ? Schema::getColumnListing('users') : [];
            $userPkCol = $this->findColumn($userCols, ['id_number', 'id_user', 'id']) ?? 'id';
            $userNameCol = $this->findColumn($userCols, ['nama', 'name', 'nama_lengkap']) ?? 'name';

            // 1. Ambil data dari tabel utama `peminjaman`
            if (Schema::hasTable('peminjaman')) {
                $peminjaman = DB::table('peminjaman')
                    ->leftJoin('users', 'peminjaman.id_peminjam', '=', "users.{$userPkCol}")
                    ->leftJoin('alats', 'peminjaman.id_alat', '=', 'alats.id_alat')
                    ->leftJoin('ruangans', 'peminjaman.id_ruangan', '=', 'ruangans.id_ruangan')
                    ->select(
                        'peminjaman.*',
                        "users.{$userNameCol} as peminjam_nama",
                        'alats.name_alat as alat_nama',
                        'ruangans.name_ruangan as ruang_nama'
                    )
                    ->get();

                foreach ($peminjaman as $item) {
                    $rawTanggal = $item->hari_tanggal ?? $item->tanggal_mulai ?? $item->created_at;
                    if (!$rawTanggal) {
                        continue;
                    }

                    $tanggal = date('Y-m-d', strtotime($rawTanggal));
                    $isRuangan = !is_null($item->id_ruangan);
                    $namaAset = $isRuangan
                        ? ($item->ruang_nama ?? 'Ruangan #' . $item->id_ruangan)
                        : ($item->alat_nama ?? 'Alat #' . $item->id_alat);

                    $idPeminjaman = $item->id_peminjaman;
                    $kodePrefix = $isRuangan ? 'RNG' : 'ALT';

                    $groupedEvents[$tanggal][] = [
                        'id' => $idPeminjaman,
                        'kode' => '#' . $kodePrefix . '-' . str_pad((string) $idPeminjaman, 4, '0', STR_PAD_LEFT),
                        'peminjam' => !empty($item->peminjam_nama) ? $item->peminjam_nama : ('Peminjam #' . $item->id_peminjam),
                        'nama_aset' => $namaAset,
                        'jenis_aset' => $isRuangan ? 'Ruangan' : 'Alat',
                        'jam_mulai' => $item->jam_mulai ?? '08:00:00',
                        'jam_selesai' => $item->jam_selesai ?? '10:00:00',
                        'keterangan' => $item->name_kegiatan ?? $item->keterangan ?? 'Tanpa keterangan tambahan',
                        'status' => $this->normalizeStatus($item->status_persetujuan ?? 'menunggu'),
                    ];
                }
            }

            // 2. Ambil data tambahan dari tabel mobile_equipment_requests & mobile_room_requests
            $mobileTables = [
                'mobile_equipment_requests' => ['jenis' => 'Alat', 'prefix' => 'ALT', 'fk' => 'id_alat', 'join' => 'alats', 'pk' => 'id_alat', 'name' => 'name_alat'],
                'mobile_room_requests' => ['jenis' => 'Ruangan', 'prefix' => 'RNG', 'fk' => 'id_ruangan', 'join' => 'ruangans', 'pk' => 'id_ruangan', 'name' => 'name_ruangan'],
            ];

            foreach ($mobileTables as $tableName => $cfg) {
                if (!Schema::hasTable($tableName)) {
                    continue;
                }

                $cols = Schema::getColumnListing($tableName);
                $userFkCol = $this->findColumn($cols, ['id_peminjam', 'id_number_peminjam', 'id_number', 'id_user', 'user_id']);

                $q = DB::table($tableName);
                if ($userFkCol && !empty($userCols)) {
                    $q->leftJoin('users', "{$tableName}.{$userFkCol}", '=', "users.{$userPkCol}");
                }
                if (in_array($cfg['fk'], $cols, true) && Schema::hasTable($cfg['join'])) {
                    $q->leftJoin($cfg['join'], "{$tableName}.{$cfg['fk']}", '=', "{$cfg['join']}.{$cfg['pk']}");
                }

                $sel = ["{$tableName}.*"];
                $sel[] = ($userFkCol && !empty($userCols)) ? "users.{$userNameCol} as peminjam_nama" : DB::raw("NULL as peminjam_nama");
                $sel[] = in_array($cfg['fk'], $cols, true) ? "{$cfg['join']}.{$cfg['name']} as aset_nama" : DB::raw("NULL as aset_nama");

                foreach ($q->select($sel)->get() as $row) {
                    $rawTgl = $row->hari_tanggal ?? $row->tanggal_peminjaman ?? $row->tanggal_mulai ?? $row->tanggal ?? $row->created_at;
                    if (!$rawTgl) {
                        continue;
                    }

                    $tgl = date('Y-m-d', strtotime($rawTgl));
                    $rowId = $row->id ?? 0;

                    $groupedEvents[$tgl][] = [
                        'id' => "{$cfg['prefix']}-{$rowId}",
                        'kode' => '#' . $cfg['prefix'] . '-' . str_pad((string) $rowId, 4, '0', STR_PAD_LEFT),
                        'peminjam' => !empty($row->peminjam_nama) ? $row->peminjam_nama : ($row->nama_peminjam ?? 'Peminjam Mobile'),
                        'nama_aset' => $row->aset_nama ?? $row->nama_alat ?? $row->nama_ruangan ?? ($cfg['jenis'] . ' #' . $rowId),
                        'jenis_aset' => $cfg['jenis'],
                        'jam_mulai' => $row->jam_mulai ?? '08:00:00',
                        'jam_selesai' => $row->jam_selesai ?? '10:00:00',
                        'keterangan' => $row->name_kegiatan ?? $row->keperluan ?? $row->keterangan ?? 'Tanpa keterangan tambahan',
                        'status' => $this->normalizeStatus($row->status_persetujuan ?? $row->status ?? null),
                    ];
                }
            }

            return response()->json($groupedEvents);

        } catch (\Throwable $e) {
            return response()->json([
                'error' => true,
                'message' => $e->getMessage(),
            ], 500);
        }
    }
}