<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MobilePeminjamanTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        Storage::fake('local');
        DB::statement('CREATE TABLE users (id_number INTEGER PRIMARY KEY, name TEXT, role TEXT, is_active INTEGER)');
        DB::statement('CREATE TABLE ruangans (id_ruangan INTEGER PRIMARY KEY, kode_ruangan TEXT, name_ruangan TEXT, status_ruangan TEXT, id_number INTEGER)');
        DB::statement('CREATE TABLE alats (id_alat INTEGER PRIMARY KEY, kode_alat TEXT, name_alat TEXT, status_alat TEXT, id_number_pic INTEGER)');
        DB::statement('CREATE TABLE peminjaman (id_peminjaman INTEGER PRIMARY KEY, id_ruangan INTEGER, id_alat INTEGER, id_peminjam INTEGER, name_kegiatan TEXT, jenis_kegiatan TEXT, hari_tanggal TEXT, tanggal_mulai TEXT, tanggal_selesai TEXT, jam_mulai TEXT, jam_selesai TEXT, keterangan TEXT, status_persetujuan TEXT, dibuat_pada TEXT, diubah_pada TEXT, created_at TEXT, updated_at TEXT)');
        DB::statement('CREATE TABLE persetujuans (id INTEGER PRIMARY KEY, id_peminjaman INTEGER, id_number_penyetuju INTEGER, status_persetujuan TEXT, created_at TEXT, updated_at TEXT)');
        foreach ([1 => 'mahasiswa', 2 => 'lecturer', 3 => 'pic', 4 => 'admin'] as $id => $role) {
            DB::table('users')->insert(['id_number' => $id, 'name' => $role, 'role' => $role, 'is_active' => 1]);
        }
        DB::table('ruangans')->insert(['id_ruangan' => 1, 'kode_ruangan' => 'R1', 'name_ruangan' => 'Ruang A', 'status_ruangan' => 'tersedia', 'id_number' => 3]);
        DB::table('alats')->insert(['id_alat' => 1, 'kode_alat' => 'A1', 'name_alat' => 'Proyektor', 'status_alat' => 'tersedia', 'id_number_pic' => 3]);
    }

    private function jadwal(string $jenis = 'ruangan'): array
    {
        return ['jenis' => $jenis, 'fasilitas_id' => 1, 'tanggal' => now()->addDays(2)->toDateString(),
            'jam_mulai' => '09:00', 'jam_selesai' => '10:00'];
    }

    private function formulir(string $jenis = 'ruangan'): array
    {
        return $this->jadwal($jenis) + ['name_kegiatan' => 'PBL', 'jenis_kegiatan' => 'akademik',
            'surat' => UploadedFile::fake()->createWithContent('surat.pdf', "%PDF-1.4\n%%EOF")];
    }

    public function test_mahasiswa_mengajukan_ruangan_dan_jadwal_diperiksa_lagi_saat_kirim(): void
    {
        Sanctum::actingAs(User::findOrFail(1));
        $this->getJson('/api/peminjaman/pilihan?jenis=ruangan')->assertOk()->assertJsonPath('perlu_pj', true)->assertJsonPath('fasilitas.0.kode', 'R1');
        $this->getJson('/api/peminjaman/jadwal?'.http_build_query($this->jadwal()))->assertOk();
        $this->postJson('/api/peminjaman', $this->formulir() + ['pj' => 2, 'id_peminjam' => 4])
            ->assertCreated()->assertJsonPath('status_persetujuan', 'menunggu');
        $this->assertDatabaseHas('peminjaman', ['id_peminjam' => 1, 'id_ruangan' => 1, 'id_alat' => null]);
        $this->assertDatabaseHas('persetujuans', ['id_peminjaman' => 1, 'id_number_penyetuju' => 2]);
        Storage::disk('local')->assertExists('peminjaman/1/surat.pdf');
        $this->postJson('/api/peminjaman', $this->formulir() + ['pj' => 2])->assertConflict();
        $adjacent = array_replace($this->jadwal(), ['jam_mulai' => '10:00', 'jam_selesai' => '11:00']);
        $this->getJson('/api/peminjaman/jadwal?'.http_build_query($adjacent))->assertOk();
        $this->assertDatabaseCount('peminjaman', 1);
    }

    public function test_dosen_mengajukan_alat_ke_pic(): void
    {
        Sanctum::actingAs(User::findOrFail(2));
        $this->postJson('/api/peminjaman', $this->formulir('alat'))->assertCreated();
        $this->assertDatabaseHas('peminjaman', ['id_alat' => 1, 'id_ruangan' => null, 'id_peminjam' => 2]);
        $this->assertDatabaseHas('persetujuans', ['id_number_penyetuju' => 3]);
    }

    public function test_izin_lampiran_dan_penyetuju_divalidasi(): void
    {
        $this->getJson('/api/peminjaman/pilihan?jenis=alat')->assertUnauthorized();
        Sanctum::actingAs(User::findOrFail(4));
        $this->postJson('/api/peminjaman', [])->assertForbidden();
        Sanctum::actingAs(User::findOrFail(1));
        $this->postJson('/api/peminjaman', $this->jadwal())->assertUnprocessable()->assertJsonValidationErrors(['surat', 'pj']);
        DB::table('alats')->update(['status_alat' => 'maintenance']);
        $this->postJson('/api/peminjaman', $this->formulir('alat') + ['pj' => 2])->assertConflict();
        $this->assertDatabaseCount('peminjaman', 0);
    }
}
