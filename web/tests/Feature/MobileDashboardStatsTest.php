<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MobileDashboardStatsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropAllTables();

        Schema::create('users', function (Blueprint $table): void {
            $table->unsignedBigInteger('id_number')->primary();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('phone_number')->nullable();
            $table->string('password');
            $table->string('role')->default('peminjam');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('alats', function (Blueprint $table): void {
            $table->id('id_alat');
            $table->string('kode_alat');
            $table->string('name_alat');
            $table->unsignedBigInteger('id_number_pic')->nullable();
            $table->timestamps();
        });

        Schema::create('ruangans', function (Blueprint $table): void {
            $table->id('id_ruangan');
            $table->string('kode_ruangan');
            $table->string('name_ruangan');
            $table->unsignedBigInteger('id_number_pic')->nullable();
            $table->timestamps();
        });

        Schema::create('peminjaman', function (Blueprint $table): void {
            $table->id('id_peminjaman');
            $table->string('name_kegiatan')->nullable();
            $table->date('hari_tanggal')->nullable();
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->time('jam_mulai')->nullable();
            $table->time('jam_selesai')->nullable();
            $table->string('status_persetujuan')->default('menunggu');
            $table->unsignedBigInteger('id_peminjam');
            $table->unsignedBigInteger('id_alat')->nullable();
            $table->unsignedBigInteger('id_ruangan')->nullable();
            $table->timestamp('dibuat_pada')->nullable();
            $table->timestamps();
        });

        DB::table('users')->insert([
            [
                'id_number' => 10001,
                'name' => 'Peminjam Satu',
                'email' => 'peminjam1@example.test',
                'password' => Hash::make('Password123'),
                'role' => 'peminjam',
                'is_active' => true,
            ],
            [
                'id_number' => 10002,
                'name' => 'Peminjam Dua',
                'email' => 'peminjam2@example.test',
                'password' => Hash::make('Password123'),
                'role' => 'peminjam',
                'is_active' => true,
            ],
            [
                'id_number' => 20001,
                'name' => 'PIC Ruangan',
                'email' => 'pic@example.test',
                'password' => Hash::make('Password123'),
                'role' => 'penanggung_jawab',
                'is_active' => true,
            ],
        ]);

        DB::table('alats')->insert([
            'id_alat' => 1,
            'kode_alat' => 'ALT-01',
            'name_alat' => 'Proyektor',
            'id_number_pic' => 20001,
        ]);

        DB::table('ruangans')->insert([
            'id_ruangan' => 1,
            'kode_ruangan' => 'R-101',
            'name_ruangan' => 'Ruang Seminar',
            'id_number_pic' => 20001,
        ]);

        $tomorrow = now('Asia/Jakarta')->addDay()->toDateString();
        DB::table('peminjaman')->insert([
            [
                'name_kegiatan' => 'Seminar Peminjam 1',
                'hari_tanggal' => $tomorrow,
                'tanggal_mulai' => $tomorrow,
                'tanggal_selesai' => $tomorrow,
                'jam_mulai' => '09:00:00',
                'jam_selesai' => '11:00:00',
                'status_persetujuan' => 'disetujui',
                'id_peminjam' => 10001,
                'id_alat' => null,
                'id_ruangan' => 1,
                'dibuat_pada' => now(),
            ],
            [
                'name_kegiatan' => 'Kegiatan Peminjam 2',
                'hari_tanggal' => $tomorrow,
                'tanggal_mulai' => $tomorrow,
                'tanggal_selesai' => $tomorrow,
                'jam_mulai' => '13:00:00',
                'jam_selesai' => '15:00:00',
                'status_persetujuan' => 'ditolak',
                'id_peminjam' => 10002,
                'id_alat' => 1,
                'id_ruangan' => null,
                'dibuat_pada' => now(),
            ],
        ]);
    }

    public function test_guest_dashboard_stats_does_not_leak_borrowing_activity(): void
    {
        $this->getJson('/api/dashboard/stats')
            ->assertOk()
            ->assertJsonPath('total_peralatan', 1)
            ->assertJsonPath('total_ruangan', 1)
            ->assertJsonPath('proses_selesai', 0)
            ->assertJsonPath('proses_ditolak', 0)
            ->assertJsonCount(0, 'aktivitas');
    }

    public function test_authenticated_dashboard_stats_returns_only_own_activity_with_pic_name(): void
    {
        $this->actingAs(User::query()->findOrFail(10001), 'sanctum')
            ->getJson('/api/dashboard/stats')
            ->assertOk()
            ->assertJsonPath('total_peralatan', 1)
            ->assertJsonPath('total_ruangan', 1)
            ->assertJsonPath('proses_selesai', 1)
            ->assertJsonPath('proses_ditolak', 0)
            ->assertJsonCount(1, 'aktivitas')
            ->assertJsonPath('aktivitas.0.judul', 'Ruang Seminar')
            ->assertJsonPath('aktivitas.0.pic', 'PIC Ruangan');
    }
}
