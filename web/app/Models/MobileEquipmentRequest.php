<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MobileEquipmentRequest extends Model
{
    use HasFactory;

    protected $table = 'mobile_equipment_requests';

    protected $fillable = [
        'requester_id_number',
        'equipment_id',
        'peminjaman_id',
        'responsible_id_number',
        'activity',
        'booking_date',
        'start_time',
        'end_time',
        'duration_minutes',
        'quantity',
        'notes',
        'status',
    ];
}