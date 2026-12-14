<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('mobile_equipment_requests', function (Blueprint $table) {
            if (!Schema::hasColumn('mobile_equipment_requests', 'peminjaman_id')) {
                $table->unsignedBigInteger('peminjaman_id')->nullable()->after('equipment_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('mobile_equipment_requests', function (Blueprint $table) {
            if (Schema::hasColumn('mobile_equipment_requests', 'peminjaman_id')) {
                $table->dropColumn('peminjaman_id');
            }
        });
    }
};