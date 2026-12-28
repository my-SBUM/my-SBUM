<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MobileAuthTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        Schema::create('users', function (Blueprint $table) {
            $table->unsignedBigInteger('id_number')->primary();
            $table->string('email')->unique();
            $table->string('name');
            $table->string('phone_number');
            $table->string('role');
            $table->string('password');
            $table->string('profile_picture')->nullable();
            $table->unsignedTinyInteger('password_change_count')->default(0);
            $table->string('previous_password_1')->nullable();
            $table->string('previous_password_2')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        (require database_path('migrations/2026_04_12_151553_create_personal_access_tokens_table.php'))->up();
        DB::table('users')->insert([
            'id_number' => 12345, 'email' => 'uji@example.test', 'name' => 'Uji', 'phone_number' => '081234567890',
            'role' => 'mahasiswa', 'password' => Hash::make('sandi-uji'), 'is_active' => true,
        ]);
    }

    public function test_login_restore_and_revoke_only_current_session(): void
    {
        $login = fn ($identifier) => $this->postJson('/api/login', [
            'identifier' => $identifier, 'password' => 'sandi-uji',
        ])->assertOk()->json('token');
        $first = $login('12345');
        $second = $login('uji@example.test');
        $this->withToken($first)->getJson('/api/me')->assertOk()->assertJsonPath('role', 'mahasiswa');
        Auth::forgetGuards();
        $this->postJson('/api/logout')->assertNoContent();
        Auth::forgetGuards();
        $this->getJson('/api/me')->assertUnauthorized();
        Auth::forgetGuards();
        $this->withToken($second)->getJson('/api/me')->assertOk();
    }

    public function test_invalid_credentials_and_inactive_accounts_receive_no_token(): void
    {
        $this->postJson('/api/login', ['identifier' => '12345', 'password' => 'salah'])->assertUnauthorized();
        DB::table('users')->update(['is_active' => false]);
        $this->postJson('/api/login', ['identifier' => '12345', 'password' => 'sandi-uji'])->assertUnauthorized();
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_registration_persists_a_mahasiswa_account_with_a_hashed_password(): void
    {
        $this->postJson('/api/register', [
            'id_number' => '67890',
            'name' => 'Mahasiswa Baru',
            'email' => 'baru@example.test',
            'phone_number' => '081234567890',
            'password' => 'Sandi123',
            'password_confirmation' => 'Sandi123',
            'role' => 'admin',
        ])->assertCreated()
            ->assertJsonPath('message', 'Pendaftaran berhasil. Silakan masuk.');

        $user = DB::table('users')->where('id_number', '67890')->first();
        $this->assertNotNull($user);
        $this->assertSame('mahasiswa', $user->role);
        $this->assertSame('081234567890', $user->phone_number);
        $this->assertTrue(Hash::check('Sandi123', $user->password));
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_registration_rejects_duplicate_identity_and_password_mismatch(): void
    {
        $this->postJson('/api/register', [
            'id_number' => '12345',
            'name' => 'Mahasiswa Baru',
            'email' => 'baru@example.test',
            'phone_number' => '081234567890',
            'password' => 'Sandi123',
            'password_confirmation' => 'Sandi123',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('id_number');

        $this->postJson('/api/register', [
            'id_number' => '67890',
            'name' => 'Mahasiswa Baru',
            'email' => 'baru@example.test',
            'phone_number' => '081234567890',
            'password' => 'Sandi123',
            'password_confirmation' => 'Sandi456',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('password');

        $this->assertDatabaseCount('users', 1);
    }

    public function test_authenticated_user_can_update_profile_and_password(): void
    {
        $token = $this->postJson('/api/login', [
            'identifier' => '12345',
            'password' => 'sandi-uji',
        ])->assertOk()->json('token');

        $this->withToken($token)->patchJson('/api/profile', [
            'name' => 'Nama Baru',
            'email' => 'baru@example.test',
            'phone_number' => '081234567891',
        ])->assertOk()
            ->assertJsonPath('name', 'Nama Baru')
            ->assertJsonPath('email', 'baru@example.test')
            ->assertJsonPath('phone_number', '081234567891');

        $this->assertDatabaseHas('users', [
            'id_number' => 12345,
            'name' => 'Nama Baru',
            'email' => 'baru@example.test',
            'phone_number' => '081234567891',
        ]);

        $this->withToken($token)->postJson('/api/profile/password', [
            'current_password' => 'sandi-uji',
            'password' => 'SandiBaru123!',
            'password_confirmation' => 'SandiBaru123!',
        ])->assertOk();

        $this->withToken($token)->postJson('/api/profile/password', [
            'current_password' => 'SandiBaru123!',
            'password' => 'SandiBaru123!',
            'password_confirmation' => 'SandiBaru123!',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('password');

        $this->assertTrue(Hash::check(
            'SandiBaru123!',
            DB::table('users')->where('id_number', 12345)->value('password'),
        ));
    }

    public function test_profile_updates_validate_unique_email_and_current_password(): void
    {
        DB::table('users')->insert([
            'id_number' => 67890, 'email' => 'lain@example.test', 'name' => 'Lain',
            'phone_number' => '081111111111', 'role' => 'mahasiswa',
            'password' => Hash::make('Sandi123'), 'is_active' => true,
        ]);
        $token = $this->postJson('/api/login', [
            'identifier' => '12345',
            'password' => 'sandi-uji',
        ])->assertOk()->json('token');

        $this->withToken($token)->patchJson('/api/profile', [
            'name' => 'Uji',
            'email' => 'lain@example.test',
            'phone_number' => '081234567890',
        ])->assertUnprocessable()->assertJsonValidationErrors('email');

        $this->withToken($token)->postJson('/api/profile/password', [
            'current_password' => 'salah',
            'password' => 'SandiBaru123!',
            'password_confirmation' => 'SandiBaru123!',
        ])->assertUnprocessable()->assertJsonValidationErrors('current_password');

        $this->assertTrue(Hash::check(
            'sandi-uji',
            DB::table('users')->where('id_number', 12345)->value('password'),
        ));
    }

    public function test_mobile_password_change_is_limited_to_two_and_rejects_previous_passwords(): void
    {
        $token = $this->postJson('/api/login', [
            'identifier' => '12345',
            'password' => 'sandi-uji',
        ])->assertOk()->json('token');

        $this->withToken($token)->postJson('/api/profile/password', [
            'current_password' => 'sandi-uji',
            'password' => 'SandiBaru123!',
            'password_confirmation' => 'SandiBaru123!',
        ])->assertOk();

        $this->withToken($token)->postJson('/api/profile/password', [
            'current_password' => 'SandiBaru123!',
            'password' => 'SandiKetiga123!',
            'password_confirmation' => 'SandiKetiga123!',
        ])->assertOk();

        $this->withToken($token)->postJson('/api/profile/password', [
            'current_password' => 'SandiKetiga123!',
            'password' => 'SandiKeempat123!',
            'password_confirmation' => 'SandiKeempat123!',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('password');

        $this->withToken($token)->postJson('/api/profile/password', [
            'current_password' => 'SandiKetiga123!',
            'password' => 'SandiUji123!',
            'password_confirmation' => 'SandiUji123!',
        ])->assertUnprocessable();

        $this->assertSame(
            2,
            (int) DB::table('users')->where('id_number', 12345)->value('password_change_count'),
        );
    }

    public function test_mobile_profile_picture_is_saved_and_replaced(): void
    {
        Storage::fake('public');
        $previousPath = UploadedFile::fake()
            ->image('previous.png')
            ->storePublicly('profile-photos', 'public');
        DB::table('users')->where('id_number', 12345)->update([
            'profile_picture' => $previousPath,
        ]);
        $token = $this->postJson('/api/login', [
            'identifier' => '12345',
            'password' => 'sandi-uji',
        ])->assertOk()->json('token');

        $response = $this->withToken($token)->post('/api/profile/picture', [
            'profile_picture' => UploadedFile::fake()->image('profile.png'),
        ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('name', 'Uji');

        $path = DB::table('users')->where('id_number', 12345)->value('profile_picture');
        $this->assertNotNull($path);
        $this->assertStringContainsString('/storage/profile-photos/', $response->json('profile_picture'));
        $this->assertNotSame($previousPath, $path);
        Storage::disk('public')->assertMissing($previousPath);
        Storage::disk('public')->assertExists($path);
    }
}
