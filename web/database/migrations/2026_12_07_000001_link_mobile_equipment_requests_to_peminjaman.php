<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('mobile_equipment_requests', 'peminjaman_id')) {
            Schema::table('mobile_equipment_requests', function (Blueprint $table): void {
                $table->unsignedBigInteger('peminjaman_id')->nullable()->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('mobile_equipment_requests', 'peminjaman_id')) {
            Schema::table('mobile_equipment_requests', function (Blueprint $table): void {
                $table->dropColumn('peminjaman_id');
            });
        }
    }
};
