<?php

namespace Tests\Feature;

use App\Models\Peminjaman;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MobileNotificationTest extends TestCase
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
        Schema::create('peminjaman', function (Blueprint $table): void {
            $table->id('id_peminjaman');
            $table->string('name_kegiatan');
            $table->string('jenis_kegiatan');
            $table->date('hari_tanggal');
            $table->string('status_persetujuan')->default('menunggu');
            $table->unsignedBigInteger('id_peminjam');
            $table->unsignedBigInteger('id_alat')->nullable();
            $table->unsignedBigInteger('id_ruangan')->nullable();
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
                'name' => 'Penanggung Jawab',
                'email' => 'pj@example.test',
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
    }

    public function test_borrower_receives_status_notification_and_can_mark_it_read(): void
    {
        $peminjaman = Peminjaman::query()->create([
            'name_kegiatan' => 'Seminar',
            'jenis_kegiatan' => 'akademik',
            'hari_tanggal' => now()->addDay()->toDateString(),
            'status_persetujuan' => 'menunggu',
            'id_peminjam' => 10001,
            'id_ruangan' => 8,
        ]);
        DB::table('persetujuans')->insert([
            'id_peminjaman' => $peminjaman->getKey(),
            'id_number_penyetuju' => 20001,
            'status_persetujuan' => 'disetujui',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $peminjaman->update(['status_persetujuan' => 'disetujui']);

        $this->assertDatabaseHas('notifications', [
            'id_number' => 10001,
            'type' => 'peminjaman_disetujui',
            'peminjaman_id' => $peminjaman->getKey(),
            'read_at' => null,
        ]);

        $this->actingAs(User::query()->findOrFail(10001), 'sanctum')
            ->getJson('/api/notifications')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.actor', 'Penanggung Jawab')
            ->assertJsonPath('data.0.action', 'peminjaman_disetujui')
            ->assertJsonPath('data.0.kind', 'success')
            ->assertJsonPath('data.0.is_new', true);

        $notificationId = DB::table('notifications')->value('id');

        $this->actingAs(User::query()->findOrFail(10001), 'sanctum')
            ->patchJson('/api/notifications/'.$notificationId.'/read')
            ->assertOk();

        $this->assertNotNull(
            DB::table('notifications')->where('id', $notificationId)->value('read_at'),
        );
    }

    public function test_rejection_notification_contains_reason_and_is_scoped_to_borrower(): void
    {
        $peminjaman = Peminjaman::query()->create([
            'name_kegiatan' => 'Peminjaman Alat',
            'jenis_kegiatan' => 'non-akademik',
            'hari_tanggal' => now()->addDay()->toDateString(),
            'status_persetujuan' => 'menunggu',
            'id_peminjam' => 10001,
            'id_alat' => 8,
        ]);
        DB::table('persetujuans')->insert([
            'id_peminjaman' => $peminjaman->getKey(),
            'id_number_penyetuju' => 20001,
            'status_persetujuan' => 'ditolak',
            'alasan_penolakan' => 'Kuota peminjaman penuh.',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $peminjaman->update(['status_persetujuan' => 'ditolak']);

        $notificationId = DB::table('notifications')->value('id');
        $this->assertStringContainsString(
            'Kuota peminjaman penuh.',
            DB::table('notifications')->value('pesan'),
        );

        $this->actingAs(User::query()->findOrFail(10001), 'sanctum')
            ->getJson('/api/notifications')
            ->assertJsonPath('data.0.kind', 'rejected');

        $this->actingAs(User::query()->findOrFail(10001), 'sanctum')
            ->patchJson('/api/notifications/'.$notificationId.'/read')
            ->assertOk();

        $this->actingAs(User::query()->findOrFail(10001), 'sanctum')
            ->patchJson('/api/notifications/'.$notificationId.'/read')
            ->assertNotFound();

        $this->actingAs(User::query()->findOrFail(10002), 'sanctum')
            ->patchJson('/api/notifications/'.$notificationId.'/read')
            ->assertNotFound();
    }

    public function test_notifications_require_authentication(): void
    {
        $this->getJson('/api/notifications')->assertUnauthorized();
        $this->patchJson('/api/notifications/1/read')->assertUnauthorized();
    }
}
