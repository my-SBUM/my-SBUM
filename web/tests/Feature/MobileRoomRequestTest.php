<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Auth\Notifications\ResetPassword;
use Tests\TestCase;

class MobileRoomRequestTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);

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
        Schema::create('ruangans', function (Blueprint $table): void {
            $table->id('id_ruangan');
            $table->string('name_ruangan');
            $table->string('kode_ruangan');
            $table->unsignedInteger('kapasitas')->nullable();
            $table->text('deskripsi_ruangan')->nullable();
            $table->binary('path_foto')->nullable();
            $table->unsignedBigInteger('id_gedung')->nullable();
            $table->unsignedInteger('nomor_lantai')->nullable();
            $table->unsignedBigInteger('id_number_pic')->nullable();
        });
        Schema::create('fasilitas', function (Blueprint $table): void {
            $table->id('id_fasilitas');
            $table->unsignedBigInteger('id_ruangan');
            $table->string('nama_fasilitas');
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
            $table->string('approval_token', 64)->nullable();
            $table->timestamp('token_expires_at')->nullable();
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
                'id_number' => 10002,
                'name' => 'Peminjam Lain',
                'email' => 'peminjam-lain@example.test',
                'phone_number' => '081234567894',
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
                'id_number' => 20002,
                'name' => 'PJ Bukan Dosen',
                'email' => 'pic@example.test',
                'phone_number' => '081234567892',
                'role' => 'pj',
                'is_active' => true,
                'password' => 'password',
            ],
            [
                'id_number' => 20003,
                'name' => 'Dosen Nonaktif',
                'email' => 'nonaktif@example.test',
                'phone_number' => '081234567893',
                'role' => 'lecturer',
                'is_active' => false,
                'password' => 'password',
            ],
        ]);
        DB::table('ruangans')->insert([
            'id_ruangan' => 8,
            'name_ruangan' => 'Ruang Seminar',
            'kode_ruangan' => 'A-201',
        ]);
        Schema::create('password_reset_tokens', function (Blueprint $table): void {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        $migration = require database_path(
            'migrations/2026_12_06_000000_create_mobile_room_requests_table.php',
        );
        $migration->up();
        $attachmentMigration = require database_path(
            'migrations/2026_12_06_000001_add_attachment_content_to_mobile_room_requests_table.php',
        );
        $attachmentMigration->up();
        $linkMigration = require database_path(
            'migrations/2026_12_06_000002_link_mobile_room_requests_to_peminjaman_table.php',
        );
        $linkMigration->up();
    }

    public function test_forgot_password_sends_reset_notification_to_registered_email(): void
    {
        Notification::fake();
        config(['mail.default' => 'smtp']);

        $this->postJson('/api/forgot-password', [
            'email' => 'peminjam@example.test',
        ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath(
                'message',
                'Instruksi reset kata sandi telah dikirim ke email Anda.',
            );

        Notification::assertSentTo(
            User::query()->findOrFail(10001),
            ResetPassword::class,
        );
        $this->assertDatabaseHas('password_reset_tokens', [
            'email' => 'peminjam@example.test',
        ]);
    }

    public function test_forgot_password_rejects_unknown_email(): void
    {
        $this->postJson('/api/forgot-password', [
            'email' => 'tidak-terdaftar@example.test',
        ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }

    public function test_successful_password_reset_redirects_to_mobile_login_deep_link(): void
    {
        $user = User::query()->findOrFail(10001);
        $token = Password::createToken($user);

        $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'PasswordBaru123',
            'password_confirmation' => 'PasswordBaru123',
        ], ['Accept' => 'text/html'])
            ->assertRedirect('mysbum://login?reset=success');
    }

    public function test_responsible_people_endpoint_returns_only_active_lecturers(): void
    {
        $this->actingAs(User::query()->findOrFail(10001), 'sanctum')
            ->getJson('/api/room-responsibles')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id_number', '20001')
            ->assertJsonPath('data.0.name', 'Dosen Aktif');
    }

    public function test_room_request_rejects_an_overlapping_schedule(): void
    {
        $date = now()->addDay()->toDateString();
        DB::table('peminjaman')->insert([
            'name_kegiatan' => 'Kegiatan Lama',
            'jenis_kegiatan' => 'akademik',
            'hari_tanggal' => $date,
            'tanggal_mulai' => $date,
            'tanggal_selesai' => $date,
            'jam_mulai' => '09:00:00',
            'jam_selesai' => '11:00:00',
            'status_persetujuan' => 'menunggu',
            'id_peminjam' => 10002,
            'id_ruangan' => 8,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs(User::query()->findOrFail(10001), 'sanctum')
            ->postJson('/api/room-requests', [
                'room_id' => 8,
                'responsible_id_number' => 20001,
                'activity' => 'Seminar',
                'date' => $date,
                'start_time' => '10:30',
                'end_time' => '12:00',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('schedule');

        $this->assertDatabaseCount('peminjaman', 1);
        $this->assertDatabaseCount('mobile_room_requests', 0);
    }

    public function test_room_request_allows_an_adjacent_schedule(): void
    {
        $date = now()->addDay()->toDateString();
        DB::table('peminjaman')->insert([
            'name_kegiatan' => 'Kegiatan Lama',
            'jenis_kegiatan' => 'akademik',
            'hari_tanggal' => $date,
            'tanggal_mulai' => $date,
            'tanggal_selesai' => $date,
            'jam_mulai' => '09:00:00',
            'jam_selesai' => '11:00:00',
            'status_persetujuan' => 'disetujui',
            'id_peminjam' => 10002,
            'id_ruangan' => 8,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs(User::query()->findOrFail(10001), 'sanctum')
            ->postJson('/api/room-requests', [
                'room_id' => 8,
                'responsible_id_number' => 20001,
                'activity' => 'Seminar',
                'date' => $date,
                'start_time' => '11:00',
                'end_time' => '12:00',
            ])
            ->assertCreated();

        $this->assertDatabaseCount('peminjaman', 2);
    }

    public function test_authenticated_borrower_can_save_a_room_request_without_pdf(): void
    {
        $date = now()->addDay()->toDateString();
        $this->actingAs(User::query()->findOrFail(10001), 'sanctum')
            ->post('/api/room-requests', [
                'room_id' => 8,
                'responsible_id_number' => 20001,
                'activity' => 'Seminar',
                'jenis_kegiatan' => 'akademik',
                'date' => $date,
                'start_time' => '09:00',
                'end_time' => '11:30',
                'notes' => 'Kegiatan mahasiswa',
            ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('message', 'Pengajuan ruangan berhasil disimpan.')
            ->assertJsonPath('data.status', 'menunggu');

        $peminjaman = DB::table('peminjaman')->first();
        $this->assertNotNull($peminjaman);
        $this->assertSame('Seminar', $peminjaman->name_kegiatan);
        $this->assertSame('akademik', $peminjaman->jenis_kegiatan);
        $this->assertSame($date, $peminjaman->hari_tanggal);
        $this->assertSame($date, $peminjaman->tanggal_mulai);
        $this->assertSame($date, $peminjaman->tanggal_selesai);
        $this->assertSame('09:00:00', $peminjaman->jam_mulai);
        $this->assertSame('11:30:00', $peminjaman->jam_selesai);
        $this->assertSame('Kegiatan mahasiswa', $peminjaman->keterangan);
        $this->assertSame('menunggu', $peminjaman->status_persetujuan);
        $this->assertSame(10001, $peminjaman->id_peminjam);
        $this->assertSame(8, $peminjaman->id_ruangan);

        $persetujuan = DB::table('persetujuans')->first();
        $this->assertNotNull($persetujuan);
        $this->assertSame($peminjaman->id_peminjaman, $persetujuan->id_peminjaman);
        $this->assertSame(20001, $persetujuan->id_number_penyetuju);
        $this->assertSame('menunggu', $persetujuan->status_persetujuan);

        $notification = DB::table('notifications')->first();
        $this->assertNotNull($notification);
        $this->assertSame(20001, $notification->id_number);
        $this->assertSame('peminjaman_baru', $notification->type);
        $this->assertSame($peminjaman->id_peminjaman, $notification->peminjaman_id);

        $request = DB::table('mobile_room_requests')->first();
        $this->assertNotNull($request);
        $this->assertSame($peminjaman->id_peminjaman, $request->peminjaman_id);
        $this->assertSame(10001, $request->requester_id_number);
        $this->assertSame(8, $request->room_id);
        $this->assertSame(20001, $request->responsible_id_number);
        $this->assertSame('Seminar', $request->activity);
        $this->assertSame('akademik', $request->jenis_kegiatan);
        $this->assertSame($date, $request->booking_date);
        $this->assertSame('09:00:00', $request->start_time);
        $this->assertSame('11:30:00', $request->end_time);
        $this->assertSame(150, $request->duration_minutes);
        $this->assertSame('Kegiatan mahasiswa', $request->notes);
        $this->assertSame('menunggu', $request->status);
    }

    public function test_room_request_rejects_non_lecturer_responsible_person(): void
    {
        $this->actingAs(User::query()->findOrFail(10001), 'sanctum')
            ->postJson('/api/room-requests', [
                'room_id' => 8,
                'responsible_id_number' => 20002,
                'activity' => 'Seminar',
                'jenis_kegiatan' => 'akademik',
                'date' => now()->addDay()->toDateString(),
                'start_time' => '09:00',
                'end_time' => '11:00',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('responsible_id_number');

        $this->assertDatabaseCount('mobile_room_requests', 0);
    }

    public function test_borrower_can_view_room_history_with_current_database_status(): void
    {
        $date = now()->addDay()->toDateString();
        DB::table('ruangans')->where('id_ruangan', 8)->update([
            'kapasitas' => 80,
            'deskripsi_ruangan' => json_encode([
                '_meta' => true,
                'lokasi' => 'Gedung A Lt. 2',
            ]),
            'path_foto' => 'photo-bytes',
            'id_number_pic' => 20002,
        ]);
        DB::table('fasilitas')->insert([
            'id_ruangan' => 8,
            'nama_fasilitas' => 'Proyektor',
        ]);
        $peminjamanId = DB::table('peminjaman')->insertGetId([
            'name_kegiatan' => 'Seminar',
            'jenis_kegiatan' => 'akademik',
            'hari_tanggal' => $date,
            'tanggal_mulai' => $date,
            'tanggal_selesai' => $date,
            'jam_mulai' => '09:00:00',
            'jam_selesai' => '11:00:00',
            'status_persetujuan' => 'disetujui',
            'id_peminjam' => 10001,
            'id_ruangan' => 8,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_peminjaman');

        DB::table('persetujuans')->insert([
            'id_peminjaman' => $peminjamanId,
            'id_number_penyetuju' => 20001,
            'status_persetujuan' => 'disetujui',
            'alasan_penolakan' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('notifikasis')->insert([
            [
                'id_peminjam' => '10001',
                'sumber_tabel' => 'peminjaman',
                'id_referensi' => (string) $peminjamanId,
                'tahap' => 'PIC',
                'status_peminjaman' => 'Disetujui PJ • Menunggu PIC',
                'judul' => 'Disetujui Penanggung Jawab',
                'pesan' => 'Pengajuan diteruskan ke PIC.',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id_peminjam' => '10001',
                'sumber_tabel' => 'peminjaman',
                'id_referensi' => (string) $peminjamanId,
                'tahap' => 'Admin SBUM',
                'status_peminjaman' => 'Disetujui PIC • Menunggu Admin',
                'judul' => 'Disetujui PIC',
                'pesan' => 'Pengajuan diteruskan ke admin.',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id_peminjam' => '10001',
                'sumber_tabel' => 'peminjaman',
                'id_referensi' => (string) $peminjamanId,
                'tahap' => 'Selesai',
                'status_peminjaman' => 'Disetujui Final (Admin SBUM)',
                'judul' => 'Peminjaman Disetujui',
                'pesan' => 'Pengajuan telah disetujui.',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
        DB::table('peminjaman')->insert([
            'name_kegiatan' => 'Data peminjam lain',
            'jenis_kegiatan' => 'akademik',
            'hari_tanggal' => $date,
            'status_persetujuan' => 'menunggu',
            'id_peminjam' => 10002,
            'id_ruangan' => 8,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs(User::query()->findOrFail(10001), 'sanctum')
            ->getJson('/api/room-requests')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $peminjamanId)
            ->assertJsonPath('data.0.room_name', 'Ruang Seminar')
            ->assertJsonPath('data.0.room_code', 'A-201')
            ->assertJsonPath(
                'data.0.image_url',
                'http://localhost:8000/api/rooms/8/image',
            )
            ->assertJsonPath('data.0.capacity', 80)
            ->assertJsonPath('data.0.location', 'Gedung A Lt. 2')
            ->assertJsonPath('data.0.room_pic_name', 'PJ Bukan Dosen')
            ->assertJsonPath('data.0.room_pic_phone', '081234567892')
            ->assertJsonPath('data.0.facilities.0', 'Proyektor')
            ->assertJsonPath('data.0.activity', 'Seminar')
            ->assertJsonPath('data.0.status', 'disetujui')
            ->assertJsonPath('data.0.approval_stages.0.status', 'disetujui')
            ->assertJsonPath('data.0.approval_stages.1.status', 'disetujui')
            ->assertJsonPath('data.0.approval_stages.2.status', 'disetujui')
            ->assertJsonPath('data.0.responsible_name', 'Dosen Aktif');
    }

    public function test_borrower_can_see_head_cancellation_reason_in_room_history(): void
    {
        $date = now()->addDay()->toDateString();
        $peminjamanId = DB::table('peminjaman')->insertGetId([
            'name_kegiatan' => 'Seminar',
            'jenis_kegiatan' => 'akademik',
            'hari_tanggal' => $date,
            'jam_mulai' => '09:00:00',
            'jam_selesai' => '11:00:00',
            'status_persetujuan' => 'dibatalkan',
            'id_peminjam' => 10001,
            'id_ruangan' => 8,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_peminjaman');
        DB::table('notifikasis')->insert([
            'id_peminjam' => '10001',
            'sumber_tabel' => 'peminjaman',
            'id_referensi' => (string) $peminjamanId,
            'tahap' => 'Dibatalkan',
            'status_peminjaman' => 'Dibatalkan oleh Kepala SBUM',
            'judul' => 'Peminjaman Dibatalkan',
            'pesan' => 'Peminjaman Anda dibatalkan oleh Kepala SBUM. Alasan: Jadwal kepala berubah.',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs(User::query()->findOrFail(10001), 'sanctum')
            ->getJson('/api/room-requests')
            ->assertOk()
            ->assertJsonPath('data.0.status', 'dibatalkan')
            ->assertJsonPath('data.0.rejected_by', 'Kepala SBUM')
            ->assertJsonPath('data.0.reason', 'Jadwal kepala berubah.');
    }

    public function test_borrower_can_see_rejection_stage_and_reason_in_room_history(): void
    {
        $date = now()->addDay()->toDateString();
        $peminjamanId = DB::table('peminjaman')->insertGetId([
            'name_kegiatan' => 'Seminar',
            'jenis_kegiatan' => 'akademik',
            'hari_tanggal' => $date,
            'jam_mulai' => '09:00:00',
            'jam_selesai' => '11:00:00',
            'status_persetujuan' => 'ditolak',
            'id_peminjam' => 10001,
            'id_ruangan' => 8,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_peminjaman');
        DB::table('persetujuans')->insert([
            'id_peminjaman' => $peminjamanId,
            'id_number_penyetuju' => 20001,
            'status_persetujuan' => 'ditolak',
            'alasan_penolakan' => 'Jadwal ruangan berbenturan.',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('notifikasis')->insert([
            'id_peminjam' => '10001',
            'sumber_tabel' => 'peminjaman',
            'id_referensi' => (string) $peminjamanId,
            'tahap' => 'Ditolak',
            'status_peminjaman' => 'Ditolak oleh PIC',
            'judul' => 'Pengajuan Peminjaman Ditolak',
            'pesan' => 'Pengajuan ditolak oleh PIC. Alasan: Jadwal ruangan berbenturan.',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs(User::query()->findOrFail(10001), 'sanctum')
            ->getJson('/api/room-requests')
            ->assertOk()
            ->assertJsonPath('data.0.status', 'ditolak')
            ->assertJsonPath('data.0.rejected_by', 'PIC')
            ->assertJsonPath('data.0.reason', 'Jadwal ruangan berbenturan.')
            ->assertJsonPath('data.0.approval_stages.0.status', 'disetujui')
            ->assertJsonPath('data.0.approval_stages.1.status', 'ditolak')
            ->assertJsonPath('data.0.approval_stages.2.status', 'menunggu');
    }

    public function test_authenticated_borrower_can_submit_without_an_attachment(): void
    {
        $this->actingAs(User::query()->findOrFail(10001), 'sanctum')
            ->postJson('/api/room-requests', [
                'room_id' => 8,
                'responsible_id_number' => 20001,
                'activity' => 'Seminar',
                'jenis_kegiatan' => 'non-akademik',
                'date' => now()->addDay()->toDateString(),
                'start_time' => '09:00',
                'end_time' => '11:00',
            ])
            ->assertCreated();

        $this->assertDatabaseHas('mobile_room_requests', [
            'requester_id_number' => 10001,
            'attachment_content' => null,
            'jenis_kegiatan' => 'non-akademik',
        ]);
        $this->assertDatabaseHas('peminjaman', [
            'id_peminjam' => 10001,
            'jenis_kegiatan' => 'non-akademik',
            'status_persetujuan' => 'menunggu',
        ]);
        $this->assertDatabaseCount('persetujuans', 1);
        $this->assertDatabaseCount('notifications', 2);
        $this->assertDatabaseHas('notifications', [
            'id_number' => 10001,
            'type' => 'peminjaman_diajukan',
            'read_at' => null,
        ]);
    }

    public function test_borrower_cancellation_deletes_room_request_and_related_records(): void
    {
        $this->actingAs(User::query()->findOrFail(10001), 'sanctum')
            ->postJson('/api/room-requests', [
                'room_id' => 8,
                'responsible_id_number' => 20001,
                'activity' => 'Seminar',
                'jenis_kegiatan' => 'akademik',
                'date' => now()->addDay()->toDateString(),
                'start_time' => '09:00',
                'end_time' => '11:00',
            ])
            ->assertCreated();

        $peminjaman = DB::table('peminjaman')->first();

        $this->actingAs(User::query()->findOrFail(10002), 'sanctum')
            ->deleteJson('/api/room-requests/'.$peminjaman->id_peminjaman)
            ->assertNotFound();

        $this->assertDatabaseHas('peminjaman', [
            'id_peminjaman' => $peminjaman->id_peminjaman,
        ]);
        $this->assertDatabaseCount('mobile_room_requests', 1);

        $this->actingAs(User::query()->findOrFail(10001), 'sanctum')
            ->deleteJson('/api/room-requests/'.$peminjaman->id_peminjaman)
            ->assertOk()
            ->assertJsonPath('message', 'Pengajuan ruangan berhasil dibatalkan.');

        $this->assertDatabaseMissing('peminjaman', [
            'id_peminjaman' => $peminjaman->id_peminjaman,
        ]);
        $this->assertDatabaseMissing('mobile_room_requests', [
            'peminjaman_id' => $peminjaman->id_peminjaman,
        ]);
        $this->assertDatabaseMissing('persetujuans', [
            'id_peminjaman' => $peminjaman->id_peminjaman,
        ]);
        $this->assertDatabaseHas('notifications', [
            'peminjaman_id' => $peminjaman->id_peminjaman,
            'id_number' => 10001,
            'type' => 'peminjaman_dibatalkan',
        ]);

        $this->actingAs(User::query()->findOrFail(10001), 'sanctum')
            ->getJson('/api/room-requests')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_borrower_cannot_cancel_an_already_approved_room_request(): void
    {
        $this->actingAs(User::query()->findOrFail(10001), 'sanctum')
            ->postJson('/api/room-requests', [
                'room_id' => 8,
                'responsible_id_number' => 20001,
                'activity' => 'Seminar',
                'jenis_kegiatan' => 'akademik',
                'date' => now()->addDay()->toDateString(),
                'start_time' => '09:00',
                'end_time' => '11:00',
            ])
            ->assertCreated();

        $peminjaman = DB::table('peminjaman')->first();
        DB::table('peminjaman')
            ->where('id_peminjaman', $peminjaman->id_peminjaman)
            ->update(['status_persetujuan' => 'disetujui']);

        $this->actingAs(User::query()->findOrFail(10001), 'sanctum')
            ->deleteJson('/api/room-requests/'.$peminjaman->id_peminjaman)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('request');

        $this->assertDatabaseHas('peminjaman', [
            'id_peminjaman' => $peminjaman->id_peminjaman,
        ]);
        $this->assertDatabaseCount('mobile_room_requests', 1);
    }

    public function test_room_request_endpoints_require_authentication(): void
    {
        $this->getJson('/api/room-responsibles')->assertUnauthorized();
        $this->getJson('/api/room-requests')->assertUnauthorized();
        $this->postJson('/api/room-requests')->assertUnauthorized();
        $this->deleteJson('/api/room-requests/1')->assertUnauthorized();
    }
}
