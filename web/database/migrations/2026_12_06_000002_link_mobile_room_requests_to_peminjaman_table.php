<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mobile_room_requests', function (Blueprint $table): void {
            $table->string('jenis_kegiatan', 20)->nullable();
            $table->unsignedBigInteger('peminjaman_id')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('mobile_room_requests', function (Blueprint $table): void {
            $table->dropColumn(['jenis_kegiatan', 'peminjaman_id']);
        });
    }
};
