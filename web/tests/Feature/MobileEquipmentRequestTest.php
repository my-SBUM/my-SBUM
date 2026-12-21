<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MobileEquipmentRequestTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);

        Schema::create('users', function (Blueprint $table): void {
            $table->unsignedBigInteger('id_number')->primary();
            $table->string('name');
            $table->string('email');
            $table->string('phone_number');
            $table->string('role');
            $table->boolean('is_active')->default(true);
            $table->string('password');
            $table->timestamps();
        });
        Schema::create('alats', function (Blueprint $table): void {
            $table->id('id_alat');
            $table->string('kode_alat');
            $table->string('name_alat');
            $table->unsignedInteger('stok')->default(0);
            $table->string('status_alat');
            $table->string('path_foto')->nullable();
            $table->string('lokasi_penyimpanan')->nullable();
            $table->text('deskripsi_alat')->nullable();
            $table->unsignedBigInteger('id_number_pic')->nullable();
        });
        Schema::create('peminjaman', function (Blueprint $table): void {
            $table->id('id_peminjaman');
            $table->string('name_kegiatan');
            $table->string('jenis_kegiatan');
            $table->date('hari_tanggal');
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->time('jam_mulai')->nullable();
            $table->time('jam_selesai')->nullable();
            $table->text('keterangan')->nullable();
            $table->string('status_persetujuan')->default('menunggu');
            $table->unsignedBigInteger('id_peminjam');
            $table->unsignedBigInteger('id_alat')->nullable();
            $table->unsignedBigInteger('id_ruangan')->nullable();
            $table->timestamp('dibuat_pada')->nullable();
            $table->timestamp('diubah_pada')->nullable();
            $table->timestamps();
        });
        Schema::create('persetujuans', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('id_peminjaman');
            $table->unsignedBigInteger('id_number_penyetuju')->nullable();
            $table->string('status_persetujuan')->default('menunggu');
            $table->string('alasan_penolakan')->nullable();
            $table->timestamps();
        });
        Schema::create('notifications', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('id_number');
            $table->string('type');
            $table->string('judul');
            $table->text('pesan');
            $table->unsignedBigInteger('peminjaman_id')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
        Schema::create('notifikasis', function (Blueprint $table): void {
            $table->id();
            $table->string('id_peminjam')->nullable();
            $table->string('sumber_tabel');
            $table->string('id_referensi');
            $table->string('tahap');
            $table->string('status_peminjaman');
            $table->string('judul');
            $table->text('pesan');
            $table->boolean('is_read')->default(false);
            $table->timestamps();
        });

        DB::table('users')->insert([
            [
                'id_number' => 10001,
                'name' => 'Peminjam',
                'email' => 'peminjam@example.test',
                'phone_number' => '081234567890',
                'role' => 'mahasiswa',
                'is_active' => true,
                'password' => 'password',
            ],
            [
                'id_number' => 20001,
                'name' => 'Dosen Aktif',
                'email' => 'dosen@example.test',
                'phone_number' => '081234567891',
                'role' => 'lecturer',
                'is_active' => true,
                'password' => 'password',
            ],
            [
                'id_number' => 10002,
                'name' => 'Peminjam Lain',
                'email' => 'peminjam-lain@example.test',
                'phone_number' => '081234567892',
                'role' => 'mahasiswa',
                'is_active' => true,
                'password' => 'password',
            ],
        ]);
        DB::table('alats')->insert([
            'id_alat' => 8,
            'kode_alat' => 'ALT-008',
            'name_alat' => 'Kamera',
            'stok' => 1,
            'status_alat' => 'tersedia',
            'path_foto' => 'peralatan/kamera.jpg',
        ]);

        $migration = require database_path(
            'migrations/2026_12_07_000000_create_mobile_equipment_requests_table.php',
        );
        $migration->up();
        $linkMigration = require database_path(
            'migrations/2026_12_07_000001_link_mobile_equipment_requests_to_peminjaman.php',
        );
        $linkMigration->up();
    }

    public function test_borrower_can_save_equipment_request_and_view_it_in_history(): void
    {
        $date = now()->addDay()->toDateString();

        $this->actingAs(User::query()->findOrFail(10001), 'sanctum')
            ->postJson('/api/equipment-requests', [
                'equipment_id' => 8,
                'responsible_id_number' => 20001,
                'activity' => 'Dokumentasi kegiatan',
                'date' => $date,
                'start_time' => '09:00',
                'end_time' => '11:30',
                'quantity' => 1,
                'notes' => 'Kamera untuk acara kampus',
            ])
            ->assertCreated()
            ->assertJsonPath('message', 'Pengajuan peralatan berhasil disimpan.')
            ->assertJsonPath('data.status', 'menunggu');

        $this->assertDatabaseHas('mobile_equipment_requests', [
            'requester_id_number' => 10001,
            'equipment_id' => 8,
            'responsible_id_number' => 20001,
            'activity' => 'Dokumentasi kegiatan',
            'booking_date' => $date,
            'quantity' => 1,
            'notes' => 'Kamera untuk acara kampus',
            'status' => 'menunggu',
        ]);
        $this->assertDatabaseHas('peminjaman', [
            'id_peminjam' => 10001,
            'id_alat' => 8,
            'name_kegiatan' => 'Dokumentasi kegiatan',
            'status_persetujuan' => 'menunggu',
        ]);
        $peminjaman = DB::table('peminjaman')->first();
        $this->assertDatabaseHas('persetujuans', [
            'id_peminjaman' => $peminjaman->id_peminjaman,
            'id_number_penyetuju' => 20001,
            'status_persetujuan' => 'menunggu',
        ]);
        $this->assertDatabaseHas('notifications', [
            'id_number' => 20001,
            'peminjaman_id' => $peminjaman->id_peminjaman,
        ]);
        $this->assertDatabaseHas('notifications', [
            'id_number' => 10001,
            'type' => 'peminjaman_diajukan',
            'peminjaman_id' => $peminjaman->id_peminjaman,
            'read_at' => null,
        ]);
        $this->assertDatabaseHas('mobile_equipment_requests', [
            'peminjaman_id' => $peminjaman->id_peminjaman,
        ]);
        $this->assertDatabaseHas('alats', [
            'id_alat' => 8,
            'stok' => 0,
            'status_alat' => 'tidak_tersedia',
        ]);

        DB::table('peminjaman')->where(
            'id_peminjaman',
            $peminjaman->id_peminjaman,
        )->update(['status_persetujuan' => 'disetujui']);
        DB::table('notifikasis')->insert([
            'id_peminjam' => '10001',
            'sumber_tabel' => 'peminjaman',
            'id_referensi' => (string) $peminjaman->id_peminjaman,
            'tahap' => 'Selesai',
            'status_peminjaman' => 'Disetujui Final (Admin SBUM)',
            'judul' => 'Peminjaman Disetujui',
            'pesan' => 'Pengajuan telah disetujui.',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs(User::query()->findOrFail(10001), 'sanctum')
            ->getJson('/api/equipment-requests')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.equipment_name', 'Kamera')
            ->assertJsonPath('data.0.equipment_code', 'ALT-008')
            ->assertJsonPath('data.0.activity', 'Dokumentasi kegiatan')
            ->assertJsonPath('data.0.quantity', 1)
            ->assertJsonPath('data.0.responsible_name', 'Dosen Aktif')
            ->assertJsonPath('data.0.image_url', url('api/alats/8/image'))
            ->assertJsonPath('data.0.equipment_location', null)
            ->assertJsonPath('data.0.equipment_stock', 0)
            ->assertJsonPath('data.0.status', 'disetujui')
            ->assertJsonPath('data.0.approval_stages.0.status', 'disetujui')
            ->assertJsonPath('data.0.approval_stages.1.status', 'disetujui')
            ->assertJsonPath('data.0.approval_stages.2.status', 'disetujui');
    }

    public function test_borrower_can_see_equipment_cancellation_reason(): void
    {
        $this->actingAs(User::query()->findOrFail(10001), 'sanctum')
            ->postJson('/api/equipment-requests', [
                'equipment_id' => 8,
                'responsible_id_number' => 20001,
                'activity' => 'Dokumentasi kegiatan',
                'date' => now()->addDay()->toDateString(),
                'start_time' => '09:00',
                'end_time' => '11:30',
                'quantity' => 1,
            ])
            ->assertCreated();

        $equipmentRequest = DB::table('mobile_equipment_requests')->first();
        $peminjamanId = $equipmentRequest->peminjaman_id;
        DB::table('peminjaman')
            ->where('id_peminjaman', $peminjamanId)
            ->update(['status_persetujuan' => 'dibatalkan']);
        DB::table('notifikasis')->insert([
            'id_peminjam' => '10001',
            'sumber_tabel' => 'peminjaman',
            'id_referensi' => (string) $peminjamanId,
            'tahap' => 'Dibatalkan',
            'status_peminjaman' => 'Dibatalkan oleh Kepala SBUM',
            'judul' => 'Peminjaman Dibatalkan',
            'pesan' => 'Peminjaman Anda dibatalkan oleh Kepala SBUM. Alasan: Kegiatan dibatalkan kepala.',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs(User::query()->findOrFail(10001), 'sanctum')
            ->getJson('/api/equipment-requests')
            ->assertOk()
            ->assertJsonPath('data.0.status', 'dibatalkan')
            ->assertJsonPath('data.0.rejected_by', 'Kepala SBUM')
            ->assertJsonPath('data.0.reason', 'Kegiatan dibatalkan kepala.');
    }

    public function test_borrower_can_see_equipment_rejection_stage_and_reason(): void
    {
        $this->actingAs(User::query()->findOrFail(10001), 'sanctum')
            ->postJson('/api/equipment-requests', [
                'equipment_id' => 8,
                'responsible_id_number' => 20001,
                'activity' => 'Dokumentasi kegiatan',
                'date' => now()->addDay()->toDateString(),
                'start_time' => '09:00',
                'end_time' => '11:30',
                'quantity' => 1,
            ])
            ->assertCreated();

        $equipmentRequest = DB::table('mobile_equipment_requests')->first();
        $peminjamanId = $equipmentRequest->peminjaman_id;
        DB::table('peminjaman')
            ->where('id_peminjaman', $peminjamanId)
            ->update(['status_persetujuan' => 'ditolak']);
        DB::table('persetujuans')
            ->where('id_peminjaman', $peminjamanId)
            ->update([
                'status_persetujuan' => 'ditolak',
                'alasan_penolakan' => 'Stok alat tidak tersedia pada tanggal tersebut.',
            ]);
        DB::table('notifikasis')->insert([
            'id_peminjam' => '10001',
            'sumber_tabel' => 'peminjaman',
            'id_referensi' => (string) $peminjamanId,
            'tahap' => 'Ditolak',
            'status_peminjaman' => 'Ditolak oleh Admin SBUM',
            'judul' => 'Pengajuan Peminjaman Ditolak',
            'pesan' => 'Pengajuan ditolak oleh Admin SBUM. Alasan: Stok alat tidak tersedia pada tanggal tersebut.',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs(User::query()->findOrFail(10001), 'sanctum')
            ->getJson('/api/equipment-requests')
            ->assertOk()
            ->assertJsonPath('data.0.status', 'ditolak')
            ->assertJsonPath('data.0.rejected_by', 'Admin SBUM')
            ->assertJsonPath(
                'data.0.reason',
                'Stok alat tidak tersedia pada tanggal tersebut.',
            )
            ->assertJsonPath('data.0.approval_stages.0.status', 'disetujui')
            ->assertJsonPath('data.0.approval_stages.1.status', 'disetujui')
            ->assertJsonPath('data.0.approval_stages.2.status', 'ditolak');
    }

    public function test_equipment_request_cannot_exceed_current_available_stock(): void
    {
        $this->actingAs(User::query()->findOrFail(10001), 'sanctum')
            ->postJson('/api/equipment-requests', [
                'equipment_id' => 8,
                'responsible_id_number' => 20001,
                'activity' => 'Dokumentasi kegiatan',
                'date' => now()->addDay()->toDateString(),
                'start_time' => '09:00',
                'end_time' => '11:30',
                'quantity' => 2,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('quantity');

        $this->assertDatabaseCount('mobile_equipment_requests', 0);
        $this->assertDatabaseHas('alats', [
            'id_alat' => 8,
            'stok' => 1,
        ]);
    }

    public function test_request_reduces_stock_and_next_request_cannot_exceed_remaining_stock(): void
    {
        DB::table('alats')->where('id_alat', 8)->update([
            'stok' => 5,
            'status_alat' => 'tersedia',
        ]);

        $this->actingAs(User::query()->findOrFail(10001), 'sanctum')
            ->postJson('/api/equipment-requests', [
                'equipment_id' => 8,
                'responsible_id_number' => 20001,
                'activity' => 'Dokumentasi kegiatan',
                'date' => now()->addDay()->toDateString(),
                'start_time' => '09:00',
                'end_time' => '11:30',
                'quantity' => 3,
            ])
            ->assertCreated();

        $this->assertDatabaseHas('alats', [
            'id_alat' => 8,
            'stok' => 2,
            'status_alat' => 'tersedia',
        ]);

        $this->actingAs(User::query()->findOrFail(10001), 'sanctum')
            ->postJson('/api/equipment-requests', [
                'equipment_id' => 8,
                'responsible_id_number' => 20001,
                'activity' => 'Acara kampus',
                'date' => now()->addDay()->toDateString(),
                'start_time' => '13:00',
                'end_time' => '15:00',
                'quantity' => 3,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('quantity');

        $this->assertDatabaseCount('mobile_equipment_requests', 1);
        $this->assertDatabaseHas('alats', [
            'id_alat' => 8,
            'stok' => 2,
        ]);
    }

    public function test_borrower_cancellation_deletes_request_and_related_records_and_restores_stock(): void
    {
        DB::table('alats')->where('id_alat', 8)->update([
            'stok' => 5,
            'status_alat' => 'tersedia',
        ]);

        $this->actingAs(User::query()->findOrFail(10001), 'sanctum')
            ->postJson('/api/equipment-requests', [
                'equipment_id' => 8,
                'responsible_id_number' => 20001,
                'activity' => 'Dokumentasi kegiatan',
                'date' => now()->addDay()->toDateString(),
                'start_time' => '09:00',
                'end_time' => '11:30',
                'quantity' => 3,
            ])
            ->assertCreated();

        $equipmentRequest = DB::table('mobile_equipment_requests')->first();
        $peminjamanId = $equipmentRequest->peminjaman_id;

        $this->actingAs(User::query()->findOrFail(10002), 'sanctum')
            ->deleteJson('/api/equipment-requests/'.$equipmentRequest->id)
            ->assertNotFound();

        $this->assertDatabaseCount('mobile_equipment_requests', 1);
        $this->assertDatabaseHas('alats', ['id_alat' => 8, 'stok' => 2]);

        $this->actingAs(User::query()->findOrFail(10001), 'sanctum')
            ->deleteJson('/api/equipment-requests/'.$equipmentRequest->id)
            ->assertOk()
            ->assertJsonPath('message', 'Pengajuan peralatan berhasil dibatalkan.');

        $this->assertDatabaseMissing('mobile_equipment_requests', [
            'id' => $equipmentRequest->id,
        ]);
        $this->assertDatabaseMissing('peminjaman', [
            'id_peminjaman' => $peminjamanId,
        ]);
        $this->assertDatabaseMissing('persetujuans', [
            'id_peminjaman' => $peminjamanId,
        ]);
        $this->assertDatabaseHas('notifications', [
            'peminjaman_id' => $peminjamanId,
            'id_number' => 10001,
            'type' => 'peminjaman_dibatalkan',
        ]);
        $this->assertDatabaseHas('alats', [
            'id_alat' => 8,
            'stok' => 5,
            'status_alat' => 'tersedia',
        ]);
    }

    public function test_borrower_cannot_cancel_an_already_approved_equipment_request(): void
    {
        $this->actingAs(User::query()->findOrFail(10001), 'sanctum')
            ->postJson('/api/equipment-requests', [
                'equipment_id' => 8,
                'responsible_id_number' => 20001,
                'activity' => 'Dokumentasi kegiatan',
                'date' => now()->addDay()->toDateString(),
                'start_time' => '09:00',
                'end_time' => '11:30',
                'quantity' => 1,
            ])
            ->assertCreated();

        $equipmentRequest = DB::table('mobile_equipment_requests')->first();
        DB::table('peminjaman')
            ->where('id_peminjaman', $equipmentRequest->peminjaman_id)
            ->update(['status_persetujuan' => 'disetujui']);

        $this->actingAs(User::query()->findOrFail(10001), 'sanctum')
            ->deleteJson('/api/equipment-requests/'.$equipmentRequest->id)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('request');

        $this->assertDatabaseHas('mobile_equipment_requests', [
            'id' => $equipmentRequest->id,
        ]);
        $this->assertDatabaseHas('alats', ['id_alat' => 8, 'stok' => 0]);
    }

    public function test_equipment_request_endpoints_require_authentication(): void
    {
        $this->getJson('/api/equipment-requests')->assertUnauthorized();
        $this->postJson('/api/equipment-requests')->assertUnauthorized();
        $this->deleteJson('/api/equipment-requests/1')->assertUnauthorized();
    }
}
