<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Alat extends Model
{
    use HasFactory;

    protected $table = 'alats';
    protected $primaryKey = 'id_alat';

    protected $fillable = [
        'kode_alat',
        'name_alat',
        'deskripsi_alat',
        'stok',
        'jumlah_unit',
        'lokasi_penyimpanan',
        'status_alat',
        'id_number_pic',
        'path_foto',
    ];

    public function pic()
    {
        return $this->belongsTo(User::class, 'id_number_pic', 'id_number');
    }
}