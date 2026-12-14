<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Persetujuan extends Model
{
    use HasFactory;

    protected $table = 'persetujuans';

    protected $fillable = [
        'id_peminjaman',
        'id_number_penyetuju',
        'status_persetujuan',
        'alasan_penolakan',
        'approval_token',
        'token_expires_at',
    ];
}
