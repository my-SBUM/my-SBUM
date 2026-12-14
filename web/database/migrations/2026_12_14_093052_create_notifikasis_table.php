<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('notifikasis')) {
            Schema::create('notifikasis', function (Blueprint $table) {
                $table->id();
                $table->string('id_peminjam')->nullable()->index(); // Menyimpan id_number atau id user peminjam
                $table->string('sumber_tabel'); // peminjaman / mobile_equipment_requests / mobile_room_requests
                $table->string('id_referensi'); // ID baris peminjaman
                $table->string('tahap'); // PJ, PIC, Admin, Kepala, Selesai, Ditolak
                $table->string('status_peminjaman'); // Menunggu PIC, Menunggu Admin, Disetujui, Ditolak
                $table->string('judul');
                $table->text('pesan');
                $table->boolean('is_read')->default(false);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('notifikasis');
    }
};