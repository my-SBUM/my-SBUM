<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('alats')) {
            return;
        }

        Schema::table('alats', function (Blueprint $table) {
            if (!Schema::hasColumn('alats', 'stok')) {
                $table->integer('stok')->default(1)->after('deskripsi_alat');
            }
            if (!Schema::hasColumn('alats', 'jumlah_unit')) {
                $table->integer('jumlah_unit')->default(1)->after('stok');
            }
            if (!Schema::hasColumn('alats', 'lokasi_penyimpanan')) {
                $table->string('lokasi_penyimpanan')->nullable()->after('jumlah_unit');
            }
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE alats MODIFY COLUMN status_alat ENUM('tersedia', 'tidak_tersedia', 'maintenance') NOT NULL DEFAULT 'tersedia'");
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('alats')) {
            return;
        }

        Schema::table('alats', function (Blueprint $table) {
            $columns = array_values(array_filter(
                ['stok', 'jumlah_unit', 'lokasi_penyimpanan'],
                static fn (string $col): bool => Schema::hasColumn('alats', $col),
            ));
            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE alats MODIFY COLUMN status_alat ENUM('tersedia', 'maintenance') NOT NULL DEFAULT 'tersedia'");
        }
    }
};