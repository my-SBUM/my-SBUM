<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MobileEquipmentCatalogTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);

        Schema::create('users', function (Blueprint $table): void {
            $table->unsignedBigInteger('id_number')->primary();
            $table->string('name');
            $table->string('phone_number')->nullable();
        });
        Schema::create('alats', function (Blueprint $table): void {
            $table->id('id_alat');
            $table->string('kode_alat');
            $table->string('name_alat');
            $table->text('deskripsi_alat')->nullable();
            $table->unsignedInteger('stok')->default(0);
            $table->unsignedInteger('jumlah_unit')->default(0);
            $table->string('lokasi_penyimpanan')->nullable();
            $table->string('status_alat');
            $table->unsignedBigInteger('id_number_pic')->nullable();
            $table->string('path_foto')->nullable();
        });

        DB::table('users')->insert([
            'id_number' => 10001,
            'name' => 'PIC Audio',
            'phone_number' => '081234567890',
        ]);
        DB::table('alats')->insert([
            'id_alat' => 8,
            'kode_alat' => 'ALT-008',
            'name_alat' => 'Mikrofon',
            'deskripsi_alat' => 'Set mikrofon wireless',
            'stok' => 5,
            'jumlah_unit' => 8,
            'lokasi_penyimpanan' => 'Gudang Audio',
            'status_alat' => 'tersedia',
            'id_number_pic' => 10001,
        ]);
    }

    public function test_catalog_returns_equipment_details_from_database(): void
    {
        $this->getJson('/api/alats')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.kode_alat', 'ALT-008')
            ->assertJsonPath('data.0.stok', 5)
            ->assertJsonPath('data.0.jumlah_unit', 8)
            ->assertJsonPath('data.0.lokasi_penyimpanan', 'Gudang Audio')
            ->assertJsonPath('data.0.pic_name', 'PIC Audio')
            ->assertJsonPath('data.0.pic_phone', '081234567890')
            ->assertJsonPath('data.0.deskripsi_alat', 'Set mikrofon wireless');
    }

    public function test_equipment_image_endpoint_returns_database_blob(): void
    {
        $png = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=',
            true,
        );

        DB::table('alats')
            ->where('id_alat', 8)
            ->update(['path_foto' => $png]);

        $this->get('/api/alats/8/image')
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');
    }
}
