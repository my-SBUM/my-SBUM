<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MobileRoomCatalogTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);

        Schema::create('gedungs', function (Blueprint $table): void {
            $table->id('id_gedung');
            $table->string('name_gedung');
        });
        Schema::create('users', function (Blueprint $table): void {
            $table->unsignedBigInteger('id_number')->primary();
            $table->string('name');
            $table->string('phone_number')->nullable();
        });
        Schema::create('ruangans', function (Blueprint $table): void {
            $table->id('id_ruangan');
            $table->string('kode_ruangan');
            $table->string('name_ruangan');
            $table->unsignedInteger('kapasitas')->nullable();
            $table->text('deskripsi_ruangan')->nullable();
            $table->string('status_ruangan');
            $table->binary('path_foto')->nullable();
            $table->unsignedBigInteger('id_gedung');
            $table->unsignedBigInteger('id_number_pic');
            $table->unsignedBigInteger('nomor_lantai');
            $table->timestamps();
        });
        Schema::create('fasilitas', function (Blueprint $table): void {
            $table->id('id_fasilitas');
            $table->string('nama_fasilitas');
            $table->unsignedBigInteger('id_ruangan');
            $table->timestamps();
        });

        DB::table('gedungs')->insert(['id_gedung' => 1, 'name_gedung' => 'Gedung A']);
        DB::table('users')->insert([
            'id_number' => 12345,
            'name' => 'PIC Ruangan',
            'phone_number' => '081234567890',
        ]);
        DB::table('ruangans')->insert([
            'id_ruangan' => 1,
            'kode_ruangan' => 'A-201',
            'name_ruangan' => 'Ruang Seminar',
            'kapasitas' => 60,
            'deskripsi_ruangan' => json_encode([
                '_meta' => true,
                'lokasi' => 'Gedung A Lt. 2',
                'deskripsi' => 'Untuk seminar',
            ]),
            'status_ruangan' => 'maintenance',
            'id_gedung' => 1,
            'id_number_pic' => 12345,
            'nomor_lantai' => 2,
        ]);
        DB::table('fasilitas')->insert([
            'nama_fasilitas' => 'Proyektor',
            'id_ruangan' => 1,
        ]);
    }

    public function test_catalog_returns_admin_room_fields_and_facilities(): void
    {
        $this->getJson('/api/rooms')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', 1)
            ->assertJsonPath('data.0.name', 'Ruang Seminar')
            ->assertJsonPath('data.0.room_code', 'A-201')
            ->assertJsonPath('data.0.description', 'Untuk seminar')
            ->assertJsonPath('data.0.pic_name', 'PIC Ruangan')
            ->assertJsonPath('data.0.pic_phone', '081234567890')
            ->assertJsonPath('data.0.building', 'Gedung A')
            ->assertJsonPath('data.0.floor', 2)
            ->assertJsonPath('data.0.location', 'Gedung A Lt. 2')
            ->assertJsonPath('data.0.capacity', 60)
            ->assertJsonPath('data.0.status', 'maintenance')
            ->assertJsonPath('data.0.facilities.0', 'Proyektor')
            ->assertJsonPath('data.0.image_url', null);
    }

    public function test_room_without_photo_returns_not_found_from_image_endpoint(): void
    {
        $this->get('/api/rooms/1/image')->assertNotFound();
    }
}
