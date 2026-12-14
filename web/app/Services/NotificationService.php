<?php

namespace App\Services;

use App\Models\Peminjaman;
use Illuminate\Support\Facades\DB;

class NotificationService
{
    public function createSubmission(
        Peminjaman $peminjaman,
        string $itemType,
        string $itemName,
    ): void {
        DB::table('notifications')->insert([
            'id_number' => $peminjaman->id_peminjam,
            'type' => 'peminjaman_diajukan',
            'judul' => sprintf(
                'Pengajuan Peminjaman %s Berhasil Diajukan',
                ucfirst($itemType),
            ),
            'pesan' => sprintf(
                'Pengajuan peminjaman %s "%s" berhasil diajukan dan sedang menunggu persetujuan.',
                $itemType,
                $itemName,
            ),
            'peminjaman_id' => $peminjaman->getKey(),
            'read_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function createStatusChange(Peminjaman $peminjaman, string $status): void
    {
        $notification = match ($status) {
            'disetujui' => [
                'type' => 'peminjaman_disetujui',
                'judul' => 'Pengajuan Peminjaman Disetujui',
                'pesan' => sprintf(
                    'Pengajuan peminjaman "%s" telah disetujui.',
                    $peminjaman->name_kegiatan,
                ),
            ],
            'ditolak' => [
                'type' => 'peminjaman_ditolak',
                'judul' => 'Pengajuan Peminjaman Ditolak',
                'pesan' => $this->rejectionMessage($peminjaman),
            ],
            'dibatalkan' => [
                'type' => 'peminjaman_dibatalkan',
                'judul' => 'Pengajuan Peminjaman Dibatalkan',
                'pesan' => sprintf(
                    'Pengajuan peminjaman "%s" telah dibatalkan.',
                    $peminjaman->name_kegiatan,
                ),
            ],
            default => null,
        };

        if ($notification === null) {
            return;
        }

        DB::table('notifications')->insert([
            'id_number' => $peminjaman->id_peminjam,
            ...$notification,
            'peminjaman_id' => $peminjaman->getKey(),
            'read_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function rejectionMessage(Peminjaman $peminjaman): string
    {
        $reason = DB::table('persetujuans')
            ->where('id_peminjaman', $peminjaman->getKey())
            ->whereNotNull('alasan_penolakan')
            ->orderByDesc('id')
            ->value('alasan_penolakan');

        $message = sprintf(
            'Pengajuan peminjaman "%s" ditolak.',
            $peminjaman->name_kegiatan,
        );

        return $reason === null || trim((string) $reason) === ''
            ? $message
            : $message.' Alasan: '.$reason;
    }
}
