<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mobile_room_requests', function (Blueprint $table): void {
            $table->binary('attachment_content')->nullable();
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement(
                'ALTER TABLE mobile_room_requests MODIFY attachment_content LONGBLOB NULL',
            );
        }
    }

    public function down(): void
    {
        Schema::table('mobile_room_requests', function (Blueprint $table): void {
            $table->dropColumn('attachment_content');
        });
    }
};
