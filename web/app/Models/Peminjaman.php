<?php

namespace App\Models;

use App\Services\NotificationService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Peminjaman extends Model
{
    use HasFactory;

    protected $table = 'peminjaman';

    protected $primaryKey = 'id_peminjaman';

    protected $fillable = [
        'name_kegiatan',
        'jenis_kegiatan',
        'hari_tanggal',
        'tanggal_mulai',
        'tanggal_selesai',
        'jam_mulai',
        'jam_selesai',
        'keterangan',
        'status_persetujuan',
        'id_peminjam',
        'id_alat',
        'id_ruangan',
        'dibuat_pada',
        'diubah_pada',
    ];

    protected static function booted(): void
    {
        static::updated(function (Peminjaman $peminjaman): void {
            if (! $peminjaman->wasChanged('status_persetujuan')) {
                return;
            }

            app(NotificationService::class)->createStatusChange(
                $peminjaman,
                (string) $peminjaman->status_persetujuan,
            );
        });
    }
}
