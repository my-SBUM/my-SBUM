<?php

namespace App\Http\Controllers\PenanggungJawab;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PersetujuanController extends Controller
{
    private function findColumn(array $columns, array $candidates): ?string
    {
        foreach ($candidates as $col) {
            if (in_array($col, $columns, true)) {
                return $col;
            }
        }
        return null;
    }

    private function normalizeStatus(?string $raw): string
    {
        $s = strtolower(trim($raw ?? 'menunggu'));

        return match (true) {
            str_contains($s, 'tolak')
            || str_contains($s, 'rejected')
            || str_contains($s, 'batal') => 'Ditolak',

            str_contains($s, 'menunggu') || str_contains($s, 'pending') => 'Menunggu',

            str_contains($s, 'setuju')
            || str_contains($s, 'terima')
            || str_contains($s, 'approved')
            || str_contains($s, 'accept')
            || str_contains($s, 'selesai') => 'Disetujui',

            default => 'Menunggu',
        };
    }

    public function indexPj()
    {
        return $this->renderPersetujuan('pj.persetujuan', 'PJ');
    }

    public function indexPic()
    {
        return $this->renderPersetujuan('pic.persetujuan', 'PIC');
    }

    public function indexAdmin()
    {
        return $this->renderPersetujuan('admin.persetujuan', 'Admin');
    }

    public function indexKepala()
    {
        return $this->renderPersetujuan('kepala.persetujuan', 'Kepala SBUM');
    }

    private function renderPersetujuan(string $viewName, string $currentRoleLabel = 'PJ')
    {
        $items = collect();

        $userCols = Schema::hasTable('users') ? Schema::getColumnListing('users') : [];
        $userPk = $this->findColumn($userCols, ['id_number', 'id_user', 'id']) ?? 'id';
        $userNameCol = $this->findColumn($userCols, ['nama', 'name', 'nama_lengkap']) ?? 'name';
        $userRoleCol = $this->findColumn($userCols, ['role', 'jabatan', 'level']);
        $userTelpCol = $this->findColumn($userCols, ['no_telp', 'nomor_telp', 'telepon', 'no_hp', 'phone']);

        // Ambil tahap terakhir dari tabel notifikasis (jika ada)
        $latestStages = collect();
        if (Schema::hasTable('notifikasis')) {
            $latestStages = DB::table('notifikasis')
                ->orderByDesc('id')
                ->get()
                ->unique(fn($n) => $n->sumber_tabel . '_' . $n->id_referensi)
                ->keyBy(fn($n) => $n->sumber_tabel . '_' . $n->id_referensi);
        }

        // 1. Ambil data dari tabel utama `peminjaman`
        if (Schema::hasTable('peminjaman')) {
            $q = DB::table('peminjaman')
                ->leftJoin('users as peminjam', 'peminjaman.id_peminjam', '=', "peminjam.{$userPk}")
                ->leftJoin('alats', 'peminjaman.id_alat', '=', 'alats.id_alat')
                ->leftJoin('users as pic_alat', 'alats.id_number_pic', '=', "pic_alat.{$userPk}")
                ->leftJoin('ruangans', 'peminjaman.id_ruangan', '=', 'ruangans.id_ruangan')
                ->leftJoin('users as pic_ruang', 'ruangans.id_number', '=', "pic_ruang.{$userPk}");

            $selects = [
                'peminjaman.*',
                "peminjam.{$userNameCol} as u_nama",
                'peminjam.email as u_email',
                $userRoleCol ? "peminjam.{$userRoleCol} as u_role" : DB::raw("NULL as u_role"),
                $userTelpCol ? "peminjam.{$userTelpCol} as u_telp" : DB::raw("NULL as u_telp"),
                'alats.name_alat as alat_nama',
                'alats.kode_alat as alat_kode',
                "pic_alat.{$userNameCol} as pic_alat_nama",
                'ruangans.name_ruangan as ruang_nama',
                'ruangans.kode_ruangan as ruang_kode',
                "pic_ruang.{$userNameCol} as pic_ruang_nama",
            ];

            foreach ($q->select($selects)->orderByDesc('peminjaman.id_peminjaman')->get() as $row) {
                $isRuangan = !is_null($row->id_ruangan);
                $rowId = $row->id_peminjaman;
                $tglRaw = $row->hari_tanggal ?? $row->tanggal_mulai ?? $row->created_at;
                $rawStatus = $row->status_persetujuan ?? 'menunggu';
                $stageInfo = $latestStages->get('peminjaman_' . $rowId);

                $items->push([
                    'source' => 'peminjaman',
                    'row_id' => $rowId,
                    'kategori' => $isRuangan ? 'RUANGAN' : 'ALAT',
                    'kode' => $isRuangan ? ($row->ruang_kode ?? 'RNG-' . $rowId) : ($row->alat_kode ?? 'ALT-' . $rowId),
                    'nama_aset' => $isRuangan ? ($row->ruang_nama ?? 'Ruangan #' . $row->id_ruangan) : ($row->alat_nama ?? 'Alat #' . $row->id_alat),
                    'peminjam' => $row->u_nama ?? 'Peminjam #' . $row->id_peminjam,
                    'role' => ucfirst($row->u_role ?? 'Mahasiswa'),
                    'email' => $row->u_email ?? '-',
                    'pic' => $isRuangan ? ($row->pic_ruang_nama ?? '-') : ($row->pic_alat_nama ?? '-'),
                    'telp' => $row->u_telp ?? '-',
                    'tanggal' => $tglRaw ? Carbon::parse($tglRaw)->locale('id')->translatedFormat('l, d F Y') : '-',
                    'waktu' => substr($row->jam_mulai ?? '08:00', 0, 5) . ' s/d ' . substr($row->jam_selesai ?? '10:00', 0, 5),
                    'jenis' => $row->jenis_kegiatan ?? 'akademik',
                    'kegiatan' => $row->name_kegiatan ?? $row->keterangan ?? '-',
                    'status' => $this->normalizeStatus($rawStatus),
                    'status_tahap' => $stageInfo->status_peminjaman ?? ucfirst($rawStatus),
                    'alasan_penolakan' => $row->alasan_kepala ?? null,
                ]);
            }
        }

        // 2. Ambil data dari tabel mobile_equipment_requests & mobile_room_requests (jika ada)
        $mobileConfigs = [
            'mobile_equipment_requests' => [
                'kat' => 'ALAT',
                'prefix' => 'EQP',
                'fk' => 'id_alat',
                'join' => 'alats',
                'pk' => 'id_alat',
                'name' => 'name_alat',
                'code' => 'kode_alat',
            ],
            'mobile_room_requests' => [
                'kat' => 'RUANGAN',
                'prefix' => 'ROM',
                'fk' => 'id_ruangan',
                'join' => 'ruangans',
                'pk' => 'id_ruangan',
                'name' => 'name_ruangan',
                'code' => 'kode_ruangan',
            ],
        ];

        foreach ($mobileConfigs as $tbl => $cfg) {
            if (!Schema::hasTable($tbl)) {
                continue;
            }

            $cols = Schema::getColumnListing($tbl);
            $userFk = $this->findColumn($cols, ['id_peminjam', 'id_number_peminjam', 'id_number', 'id_user', 'user_id']);

            $q = DB::table($tbl);
            if ($userFk && !empty($userCols)) {
                $q->leftJoin('users as peminjam', "{$tbl}.{$userFk}", '=', "peminjam.{$userPk}");
            }
            if (in_array($cfg['fk'], $cols, true) && Schema::hasTable($cfg['join'])) {
                $q->leftJoin($cfg['join'], "{$tbl}.{$cfg['fk']}", '=', "{$cfg['join']}.{$cfg['pk']}");
            }

            $sel = ["{$tbl}.*"];
            $sel[] = ($userFk && !empty($userCols)) ? "peminjam.{$userNameCol} as u_nama" : DB::raw("NULL as u_nama");
            $sel[] = ($userFk && !empty($userCols)) ? "peminjam.email as u_email" : DB::raw("NULL as u_email");
            $sel[] = ($userFk && $userRoleCol) ? "peminjam.{$userRoleCol} as u_role" : DB::raw("NULL as u_role");
            $sel[] = ($userFk && $userTelpCol) ? "peminjam.{$userTelpCol} as u_telp" : DB::raw("NULL as u_telp");
            $sel[] = in_array($cfg['fk'], $cols, true) ? "{$cfg['join']}.{$cfg['name']} as aset_nama" : DB::raw("NULL as aset_nama");
            $sel[] = in_array($cfg['fk'], $cols, true) ? "{$cfg['join']}.{$cfg['code']} as aset_kode" : DB::raw("NULL as aset_kode");

            foreach ($q->select($sel)->orderByDesc($cols[0])->get() as $row) {
                $rowId = $row->id ?? 0;
                $tglRaw = $row->hari_tanggal ?? $row->tanggal_peminjaman ?? $row->tanggal_mulai ?? $row->tanggal ?? $row->created_at;
                $rawStatus = $row->status_persetujuan ?? $row->status ?? 'menunggu';
                $stageInfo = $latestStages->get($tbl . '_' . $rowId);

                $items->push([
                    'source' => $tbl,
                    'row_id' => $rowId,
                    'kategori' => $cfg['kat'],
                    'kode' => $row->aset_kode ?? ('#' . $cfg['prefix'] . '-' . str_pad((string) $rowId, 6, '0', STR_PAD_LEFT)),
                    'nama_aset' => $row->aset_nama ?? $row->nama_alat ?? $row->nama_ruangan ?? ($cfg['kat'] . ' #' . $rowId),
                    'peminjam' => $row->u_nama ?? $row->nama_peminjam ?? 'Peminjam Mobile',
                    'role' => ucfirst($row->u_role ?? 'Mahasiswa'),
                    'email' => $row->u_email ?? '-',
                    'pic' => $row->penanggung_jawab ?? $row->nama_pj ?? '-',
                    'telp' => $row->u_telp ?? $row->no_telp ?? '-',
                    'tanggal' => $tglRaw ? Carbon::parse($tglRaw)->locale('id')->translatedFormat('l, d F Y') : '-',
                    'waktu' => substr($row->jam_mulai ?? '08:00', 0, 5) . ' s/d ' . substr($row->jam_selesai ?? '10:00', 0, 5),
                    'jenis' => $row->jenis_kegiatan ?? $row->kategori ?? 'praktikum',
                    'kegiatan' => $row->name_kegiatan ?? $row->keperluan ?? $row->keterangan ?? '-',
                    'status' => $this->normalizeStatus($rawStatus),
                    'status_tahap' => $stageInfo->status_peminjaman ?? ucfirst($rawStatus),
                    'alasan_penolakan' => $row->alasan_penolakan ?? $row->alasan_tolak ?? $row->alasan_kepala ?? null,
                ]);
            }
        }

        $stats = [
            'disetujui' => $items->where('status', 'Disetujui')->count(),
            'menunggu' => $items->where('status', 'Menunggu')->count(),
            'ditolak' => $items->where('status', 'Ditolak')->count(),
        ];

        return view($viewName, compact('items', 'stats', 'currentRoleLabel'));
    }

    public function updateStatus(Request $request)
    {
        $request->validate([
            'source' => 'required|string|in:peminjaman,mobile_equipment_requests,mobile_room_requests',
            'row_id' => 'required',
            'aksi' => 'required|string|in:setujui,tolak',
            'alasan_penolakan' => 'nullable|string|max:1000',
        ]);

        if ($request->aksi === 'tolak' && blank($request->alasan_penolakan)) {
            return back()->with('error', 'Alasan penolakan wajib diisi sebelum menolak pengajuan.');
        }

        $table = $request->source;
        if (!Schema::hasTable($table)) {
            return back()->with('error', 'Tabel data tidak ditemukan.');
        }

        $cols = Schema::getColumnListing($table);
        $pkCol = $table === 'peminjaman' ? 'id_peminjaman' : ($this->findColumn($cols, ['id_peminjaman', 'id']) ?? 'id');
        $statusCol = $table === 'peminjaman' ? 'status_persetujuan' : ($this->findColumn($cols, ['status_persetujuan', 'status']) ?? 'status');
        $userFkCol = $table === 'peminjaman' ? 'id_peminjam' : $this->findColumn($cols, ['id_peminjam', 'id_number_peminjam', 'id_number', 'id_user', 'user_id']);
        $alasanCol = $this->findColumn($cols, ['alasan_penolakan', 'alasan_tolak', 'alasan_kepala', 'alasan', 'catatan_penolakan', 'catatan']);

        $row = DB::table($table)->where($pkCol, $request->row_id)->first();
        if (!$row) {
            return back()->with('error', 'Data pengajuan tidak ditemukan.');
        }

        // Deteksi role approver yang sedang login
        $user = Auth::user();
        $roleRaw = strtolower($user->role ?? $user->jabatan ?? 'pj');
        $approver = match (true) {
            str_contains($roleRaw, 'admin') => 'Admin SBUM',
            str_contains($roleRaw, 'kepala') => 'Kepala SBUM',
            str_contains($roleRaw, 'pic') => 'PIC',
            default => 'Penanggung Jawab',
        };

        $isApproved = $request->aksi === 'setujui';
        $alasanText = trim((string) $request->alasan_penolakan);

        // Sesuaikan nilai ENUM untuk tabel `peminjaman`: enum('menunggu','disetujui','ditolak','dibatalkan')
        if (!$isApproved) {
            $tahapLabel = 'Ditolak';
            $statusTeks = "Ditolak oleh {$approver}";
            $judulNotif = 'Pengajuan Peminjaman Ditolak';
            $pesanNotif = "Pengajuan peminjaman Anda ditolak oleh {$approver}. Alasan: {$alasanText}";
            $dbStatusVal = ($table === 'peminjaman') ? 'ditolak' : 'Ditolak';
        } else {
            if ($approver === 'Penanggung Jawab') {
                $tahapLabel = 'PIC';
                $statusTeks = 'Disetujui PJ • Menunggu PIC';
                $judulNotif = 'Disetujui Penanggung Jawab';
                $pesanNotif = 'Pengajuan Anda telah disetujui oleh Penanggung Jawab dan diteruskan ke tahap PIC.';
                $dbStatusVal = ($table === 'peminjaman') ? 'menunggu' : 'Menunggu';
            } elseif ($approver === 'PIC') {
                $tahapLabel = 'Admin SBUM';
                $statusTeks = 'Disetujui PIC • Menunggu Admin';
                $judulNotif = 'Disetujui PIC';
                $pesanNotif = 'Pengajuan Anda telah disetujui oleh PIC dan sedang menunggu persetujuan akhir Admin SBUM.';
                $dbStatusVal = ($table === 'peminjaman') ? 'menunggu' : 'Menunggu';
            } else {
                $tahapLabel = 'Selesai';
                $statusTeks = "Disetujui Final ({$approver})";
                $judulNotif = 'Peminjaman Disetujui!';
                $pesanNotif = "Selamat! Pengajuan peminjaman Anda telah disetujui sepenuhnya oleh {$approver}.";
                $dbStatusVal = ($table === 'peminjaman') ? 'disetujui' : 'Diterima';
            }
        }

        // 1. Update tabel pengajuan beserta alasan penolakan
        $updateData = [$statusCol => $dbStatusVal];
        if (!$isApproved && $alasanCol) {
            $updateData[$alasanCol] = $alasanText;
        }
        if (in_array('diubah_pada', $cols, true)) {
            $updateData['diubah_pada'] = now();
        }
        if (in_array('updated_at', $cols, true)) {
            $updateData['updated_at'] = now();
        }

        DB::table($table)->where($pkCol, $request->row_id)->update($updateData);

        // 2. Simpan riwayat tahap, alasan penolakan & notifikasi untuk aplikasi mobile
        if (Schema::hasTable('notifikasis')) {
            $idPeminjam = $userFkCol ? ($row->{$userFkCol} ?? null) : null;

            DB::table('notifikasis')->insert([
                'id_peminjam' => $idPeminjam ? (string) $idPeminjam : null,
                'sumber_tabel' => $table,
                'id_referensi' => (string) $request->row_id,
                'tahap' => $tahapLabel,
                'status_peminjaman' => $statusTeks,
                'judul' => $judulNotif,
                'pesan' => $pesanNotif,
                'is_read' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return back()->with('success', "Status diperbarui: {$statusTeks} (Notifikasi terkirim ke peminjam).");
    }
}