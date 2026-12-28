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
            str_contains($s, 'batal') => 'Dibatalkan',

            str_contains($s, 'tolak')
            || str_contains($s, 'rejected') => 'Ditolak',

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
        $userTelpCol = $this->findColumn($userCols, ['phone_number', 'no_telp', 'nomor_telp', 'telepon', 'no_hp', 'phone']);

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
                ->leftJoin('users as pic_ruang', 'ruangans.id_number_pic', '=', "pic_ruang.{$userPk}");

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
                    'kode' => $isRuangan
                        ? ($row->ruang_kode ?? ('#RNG-' . str_pad((string) $rowId, 4, '0', STR_PAD_LEFT)))
                        : ($row->alat_kode ?? ('#ALT-' . str_pad((string) $rowId, 4, '0', STR_PAD_LEFT))),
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
                    'tahap_terakhir' => $stageInfo->tahap ?? 'PJ',
                    'alasan_penolakan' => $row->alasan_kepala ?? null,
                    'has_pdf' => !empty($row->lampiran_pdf ?? $row->lampiran ?? $row->file_pendukung ?? null),
                ]);
            }
        }

        // 2. Ambil data dari tabel mobile_equipment_requests & mobile_room_requests (jika ada)
        $mobileConfigs = [
            'mobile_equipment_requests' => [
                'kat' => 'ALAT',
                'prefix' => 'ALT',
                'fk' => 'id_alat',
                'join' => 'alats',
                'pk' => 'id_alat',
                'name' => 'name_alat',
                'code' => 'kode_alat',
                'pic_fk' => 'id_number_pic',
            ],
            'mobile_room_requests' => [
                'kat' => 'RUANGAN',
                'prefix' => 'RNG',
                'fk' => 'id_ruangan',
                'join' => 'ruangans',
                'pk' => 'id_ruangan',
                'name' => 'name_ruangan',
                'code' => 'kode_ruangan',
                'pic_fk' => 'id_number_pic',
            ],
        ];

        foreach ($mobileConfigs as $tbl => $cfg) {
            if (!Schema::hasTable($tbl)) {
                continue;
            }

            $cols = Schema::getColumnListing($tbl);
            $userFk = $this->findColumn($cols, ['requester_id_number', 'id_peminjam', 'id_number_peminjam', 'id_number', 'id_user', 'user_id']);
            $assetFk = $this->findColumn($cols, ['equipment_id', 'room_id', $cfg['fk'], 'alat_id', 'ruangan_id']);
            $picFk = $this->findColumn($cols, ['responsible_id_number', 'pic_id', 'id_number_pic']);

            $q = DB::table($tbl);
            if ($userFk && !empty($userCols)) {
                $q->leftJoin('users as peminjam', "{$tbl}.{$userFk}", '=', "peminjam.{$userPk}");
            }
            if ($assetFk && Schema::hasTable($cfg['join'])) {
                $q->leftJoin($cfg['join'], "{$tbl}.{$assetFk}", '=', "{$cfg['join']}.{$cfg['pk']}");
            }
            if ($picFk && !empty($userCols)) {
                $q->leftJoin('users as pic_mobile', "{$tbl}.{$picFk}", '=', "pic_mobile.{$userPk}");
            } elseif ($assetFk && Schema::hasTable($cfg['join']) && !empty($userCols)) {
                $q->leftJoin('users as pic_mobile', "{$cfg['join']}.{$cfg['pic_fk']}", '=', "pic_mobile.{$userPk}");
            }

            $sel = ["{$tbl}.*"];
            $sel[] = ($userFk && !empty($userCols)) ? "peminjam.{$userNameCol} as u_nama" : DB::raw("NULL as u_nama");
            $sel[] = ($userFk && !empty($userCols)) ? "peminjam.email as u_email" : DB::raw("NULL as u_email");
            $sel[] = ($userFk && $userRoleCol) ? "peminjam.{$userRoleCol} as u_role" : DB::raw("NULL as u_role");
            $sel[] = ($userFk && $userTelpCol) ? "peminjam.{$userTelpCol} as u_telp" : DB::raw("NULL as u_telp");
            $sel[] = ($assetFk && Schema::hasTable($cfg['join'])) ? "{$cfg['join']}.{$cfg['name']} as aset_nama" : DB::raw("NULL as aset_nama");
            $sel[] = ($assetFk && Schema::hasTable($cfg['join'])) ? "{$cfg['join']}.{$cfg['code']} as aset_kode" : DB::raw("NULL as aset_kode");
            $sel[] = !empty($userCols) ? "pic_mobile.{$userNameCol} as pic_nama_join" : DB::raw("NULL as pic_nama_join");

            foreach ($q->select($sel)->orderByDesc($cols[0])->get() as $row) {
                $rowId = $row->id ?? $row->id_peminjaman ?? 0;
                $tglRaw = $row->booking_date ?? $row->hari_tanggal ?? $row->tanggal_peminjaman ?? $row->tanggal_mulai ?? $row->tanggal ?? $row->created_at;
                $rawStatus = $row->status_persetujuan ?? $row->status ?? 'menunggu';
                $stageInfo = $latestStages->get($tbl . '_' . $rowId);

                $items->push([
                    'source' => $tbl,
                    'row_id' => $rowId,
                    'kategori' => $cfg['kat'],
                    'kode' => $row->aset_kode ?? ('#' . $cfg['prefix'] . '-' . str_pad((string) $rowId, 4, '0', STR_PAD_LEFT)),
                    'nama_aset' => $row->aset_nama ?? $row->nama_alat ?? $row->nama_ruangan ?? ($cfg['kat'] . ' #' . $rowId),
                    'peminjam' => $row->u_nama ?? $row->nama_peminjam ?? 'Peminjam Mobile',
                    'role' => ucfirst($row->u_role ?? 'Mahasiswa'),
                    'email' => $row->u_email ?? '-',
                    'pic' => $row->pic_nama_join ?? $row->penanggung_jawab ?? $row->nama_pj ?? '-',
                    'telp' => $row->u_telp ?? $row->no_telp ?? '-',
                    'tanggal' => $tglRaw ? Carbon::parse($tglRaw)->locale('id')->translatedFormat('l, d F Y') : '-',
                    'waktu' => substr($row->start_time ?? $row->jam_mulai ?? '08:00', 0, 5) . ' s/d ' . substr($row->end_time ?? $row->jam_selesai ?? '10:00', 0, 5),
                    'jenis' => $row->jenis_kegiatan ?? $row->kategori ?? 'praktikum',
                    'kegiatan' => $row->activity ?? $row->name_kegiatan ?? $row->keperluan ?? $row->keterangan ?? '-',
                    'status' => $this->normalizeStatus($rawStatus),
                    'status_tahap' => $stageInfo->status_peminjaman ?? ucfirst($rawStatus),
                    'tahap_terakhir' => $stageInfo->tahap ?? 'PJ',
                    'alasan_penolakan' => $row->alasan_penolakan ?? $row->alasan_tolak ?? $row->alasan_kepala ?? null,
                    'has_pdf' => !empty($row->lampiran_pdf ?? $row->lampiran ?? $row->file_pendukung ?? null),
                ]);
            }
        }

        // Hitung indikator $stats sesuai tahap dan role yang sedang login
        $stats = [
            'disetujui' => 0,
            'menunggu' => 0,
            'ditolak' => 0,
            'dibatalkan' => $items->where('status', 'Dibatalkan')->count(),
        ];

        foreach ($items as $item) {
            $status = $item['status'];
            $tahap = strtolower(trim((string) ($item['tahap_terakhir'] ?? 'pj')));
            $stTeks = strtolower(trim((string) ($item['status_tahap'] ?? '')));

            if ($status === 'Dibatalkan') {
                continue;
            }

            if ($currentRoleLabel === 'PJ') {
                // Ditolak khusus oleh PJ
                if ($status === 'Ditolak') {
                    if (str_contains($stTeks, 'penanggung jawab') || str_contains($stTeks, 'pj')) {
                        $stats['ditolak']++;
                    }
                }
                // Menunggu PJ: tahap masih 'pj' atau belum ada notifikasi
                elseif ($status === 'Menunggu' && ($tahap === 'pj' || $tahap === '')) {
                    $stats['menunggu']++;
                }
                // Telah disetujui PJ: sudah lewat tahap PJ (berada di PIC / Admin SBUM / Selesai)
                elseif (
                    $status === 'Disetujui'
                    || in_array($tahap, ['pic', 'admin sbum', 'selesai'], true)
                    || str_contains($stTeks, 'disetujui pj')
                ) {
                    $stats['disetujui']++;
                }
            } elseif ($currentRoleLabel === 'PIC') {
                // Ditolak khusus oleh PIC
                if ($status === 'Ditolak') {
                    if (str_contains($stTeks, 'pic')) {
                        $stats['ditolak']++;
                    }
                }
                // Menunggu PIC: sudah disetujui PJ dan sekarang tahapnya di 'pic'
                elseif ($status === 'Menunggu' && $tahap === 'pic') {
                    $stats['menunggu']++;
                }
                // Telah disetujui PIC: sudah lewat tahap PIC (berada di Admin SBUM / Selesai)
                elseif (
                    $status === 'Disetujui'
                    || in_array($tahap, ['admin sbum', 'selesai'], true)
                    || str_contains($stTeks, 'disetujui pic')
                ) {
                    $stats['disetujui']++;
                }
            } else {
                // Khusus Admin SBUM & Kepala SBUM
                if ($status === 'Ditolak') {
                    if (str_contains($stTeks, 'admin') || str_contains($stTeks, 'kepala')) {
                        $stats['ditolak']++;
                    }
                } elseif ($status === 'Menunggu' && in_array($tahap, ['admin sbum', 'admin', 'kepala sbum'], true)) {
                    $stats['menunggu']++;
                } elseif ($status === 'Disetujui' || $tahap === 'selesai') {
                    $stats['disetujui']++;
                }
            }
        }

        return view($viewName, compact('items', 'stats', 'currentRoleLabel'));
    }

    public function updateStatus(Request $request)
    {
        $request->validate([
            'source' => 'required|string|in:peminjaman,mobile_equipment_requests,mobile_room_requests',
            'row_id' => 'required',
            'aksi' => 'required|string|in:setujui,tolak,batalkan',
            'alasan_penolakan' => 'nullable|string|max:1000',
        ]);

        if (in_array($request->aksi, ['tolak', 'batalkan'], true) && blank($request->alasan_penolakan)) {
            $pesan = $request->aksi === 'batalkan'
                ? 'Alasan pembatalan wajib diisi sebelum membatalkan peminjaman.'
                : 'Alasan penolakan wajib diisi sebelum menolak pengajuan.';
            return back()->with('error', $pesan);
        }

        $table = $request->source;
        if (!Schema::hasTable($table)) {
            return back()->with('error', 'Tabel data tidak ditemukan.');
        }

        $cols = Schema::getColumnListing($table);
        $pkCol = $table === 'peminjaman' ? 'id_peminjaman' : ($this->findColumn($cols, ['id_peminjaman', 'id']) ?? 'id');
        $statusCol = $table === 'peminjaman' ? 'status_persetujuan' : ($this->findColumn($cols, ['status_persetujuan', 'status']) ?? 'status');
        $userFkCol = $table === 'peminjaman' ? 'id_peminjam' : $this->findColumn($cols, ['requester_id_number', 'id_peminjam', 'id_number_peminjam', 'id_number', 'id_user', 'user_id']);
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
        $isCancelled = $request->aksi === 'batalkan';
        $alasanText = trim((string) $request->alasan_penolakan);

        // Sesuaikan nilai ENUM untuk tabel `peminjaman`: enum('menunggu','disetujui','ditolak','dibatalkan')
        if ($isCancelled) {
            $tahapLabel = 'Dibatalkan';
            $statusTeks = "Dibatalkan oleh {$approver}";
            $judulNotif = 'Peminjaman Dibatalkan';
            $pesanNotif = "Peminjaman Anda dibatalkan oleh {$approver}. Alasan: {$alasanText}";
            $dbStatusVal = ($table === 'peminjaman') ? 'dibatalkan' : 'Dibatalkan';
        } elseif (!$isApproved) {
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

        // 1. Update tabel pengajuan beserta alasan penolakan / pembatalan
        $updateData = [$statusCol => $dbStatusVal];
        if ((!$isApproved || $isCancelled) && $alasanCol) {
            $updateData[$alasanCol] = $alasanText;
        }
        if (in_array('diubah_pada', $cols, true)) {
            $updateData['diubah_pada'] = now();
        }
        if (in_array('updated_at', $cols, true)) {
            $updateData['updated_at'] = now();
        }

        DB::table($table)->where($pkCol, $request->row_id)->update($updateData);

        // 1b. Kembalikan stok alat otomatis jika pengajuan ditolak / dibatalkan
        $statusLama = strtolower((string) ($row->{$statusCol} ?? 'menunggu'));
        $sudahDikembalikanSebelumnya = in_array($statusLama, ['ditolak', 'dibatalkan', 'selesai', 'dikembalikan'], true);

        if (
            $table === 'peminjaman'
            && !empty($row->id_alat)
            && !$sudahDikembalikanSebelumnya
            && ($isCancelled || !$isApproved)
        ) {
            $qtyKembali = 1;
            if (Schema::hasTable('mobile_equipment_requests')) {
                $mobileQuantity = DB::table('mobile_equipment_requests')
                    ->where('peminjaman_id', $request->row_id)
                    ->value('quantity');
                if ($mobileQuantity !== null) {
                    $qtyKembali = (int) $mobileQuantity;
                } elseif (isset($row->jumlah)) {
                    $qtyKembali = (int) $row->jumlah;
                }
            } elseif (isset($row->jumlah)) {
                $qtyKembali = (int) $row->jumlah;
            }
            $alat = DB::table('alats')->where('id_alat', $row->id_alat)->first();

            if ($alat) {
                $stokBaru = (int) ($alat->stok ?? 0) + $qtyKembali;
                $stockChanges = [
                    'stok' => $stokBaru,
                    'updated_at' => now(),
                ];
                if (($alat->status_alat ?? null) !== 'maintenance') {
                    $stockChanges['status_alat'] = 'tersedia';
                }
                DB::table('alats')
                    ->where('id_alat', $row->id_alat)
                    ->update($stockChanges);
            }
        }

        // 2. Simpan riwayat tahap, alasan penolakan/pembatalan & notifikasi untuk aplikasi mobile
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

    public function lihatPdf(string $source, $id)
    {
        $allowed = ['peminjaman', 'mobile_equipment_requests', 'mobile_room_requests'];
        if (!in_array($source, $allowed, true) || !Schema::hasTable($source)) {
            abort(404, 'Sumber data tidak ditemukan.');
        }

        $cols = Schema::getColumnListing($source);
        $pkCol = $source === 'peminjaman'
            ? 'id_peminjaman'
            : ($this->findColumn($cols, ['id_peminjaman', 'id']) ?? 'id');

        $row = DB::table($source)->where($pkCol, $id)->first();
        if (!$row) {
            abort(404, 'Data peminjaman tidak ditemukan.');
        }

        $pdfCol = $this->findColumn($cols, ['lampiran_pdf', 'lampiran', 'file_pendukung']);
        if (!$pdfCol || empty($row->{$pdfCol})) {
            abort(404, 'Berkas PDF tidak tersedia.');
        }

        $rawValue = $row->{$pdfCol};

        // Jika berupa path file di storage
        if (str_ends_with(strtolower($rawValue), '.pdf') && strlen($rawValue) < 255) {
            $path = storage_path('app/public/' . ltrim($rawValue, '/'));
            if (file_exists($path)) {
                return response()->file($path, ['Content-Type' => 'application/pdf']);
            }
        }

        // Bersihkan prefix data URI jika ada, lalu decode base64
        $cleanBase64 = preg_replace('/^data:application\/pdf;base64,/', '', trim($rawValue));
        $pdfBinary = base64_decode($cleanBase64, true);

        if ($pdfBinary === false) {
            abort(422, 'Format berkas PDF tidak valid.');
        }

        return response($pdfBinary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="lampiran-peminjaman-' . $id . '.pdf"',
        ]);
    }
}