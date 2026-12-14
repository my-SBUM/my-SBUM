<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MobileRoomRequest extends Model
{
    protected $table = 'mobile_room_requests';

    protected $fillable = [
        'peminjaman_id',
        'requester_id_number',
        'room_id',
        'responsible_id_number',
        'activity',
        'jenis_kegiatan',
        'booking_date',
        'start_time',
        'end_time',
        'duration_minutes',
        'notes',
        'attachment_content',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'booking_date' => 'date:Y-m-d',
            'start_time' => 'datetime:H:i',
            'end_time' => 'datetime:H:i',
        ];
    }
}
