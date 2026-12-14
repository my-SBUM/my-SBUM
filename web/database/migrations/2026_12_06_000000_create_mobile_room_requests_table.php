<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mobile_room_requests', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('requester_id_number');
            $table->unsignedBigInteger('room_id');
            $table->unsignedBigInteger('responsible_id_number');
            $table->string('activity', 120);
            $table->date('booking_date');
            $table->time('start_time');
            $table->time('end_time');
            $table->unsignedInteger('duration_minutes');
            $table->text('notes')->nullable();
            $table->string('attachment_path')->nullable();
            $table->string('status', 20)->default('menunggu');
            $table->timestamps();

            $table->index(['requester_id_number', 'created_at']);
            $table->index(['room_id', 'booking_date']);
            $table->index(['responsible_id_number', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mobile_room_requests');
    }
};
