<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AuthLoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Schema::table('users', function (Blueprint $table): void {
            if (!Schema::hasColumn('users', 'id_number')) {
                $table->unsignedBigInteger('id_number')->unique();
            }
            if (!Schema::hasColumn('users', 'phone_number')) {
                $table->string('phone_number', 15)->nullable();
            }
            if (!Schema::hasColumn('users', 'role')) {
                $table->string('role')->default('lecturer');
            }
        });

        if (!Schema::hasTable('audit_logs')) {
            Schema::create('audit_logs', function (Blueprint $table): void {
                $table->id();
                $table->string('actor_id')->nullable();
                $table->string('actor_type')->nullable();
                $table->string('event_type');
                $table->string('action');
                $table->string('object_type')->nullable();
                $table->string('object_id')->nullable();
                $table->string('route')->nullable();
                $table->string('method', 10)->nullable();
                $table->string('result')->nullable();
                $table->integer('status_code')->nullable();
                $table->string('request_id')->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->text('details')->nullable();
                $table->timestamp('created_at')->nullable();
            });
        }
    }

    private function makeUser(): User
    {
        return User::create([
            'id_number' => '2021010001',
            'name' => 'Test User',
            'email' => 'test@example.com',
            'phone_number' => '081234567890',
            'role' => 'lecturer',
            'password' => Hash::make('password'),
        ]);
    }

    public function test_login_screen_is_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
        $response->assertSee('NIP / NIM');
        $response->assertSee('name="login_id"', false);
    }

    public function test_user_can_login_with_nim(): void
    {
        $this->makeUser();

        $response = $this->post('/login', [
            'login_id' => '2021010001',
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard'));
    }

    public function test_user_can_login_with_email(): void
    {
        $this->makeUser();

        $response = $this->post('/login', [
            'login_id' => 'test@example.com',
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard'));
    }

    public function test_user_cannot_login_with_wrong_password(): void
    {
        $this->makeUser();

        $response = $this->post('/login', [
            'login_id' => '2021010001',
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('login_id');
    }

    public function test_login_requires_fields(): void
    {
        $response = $this->post('/login', []);

        $response->assertSessionHasErrors(['login_id', 'password']);
    }

    public function test_authenticated_user_can_access_dashboard(): void
    {
        $user = $this->makeUser();

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee($user->name);
    }

    public function test_guest_is_redirected_from_dashboard(): void
    {
        $response = $this->get(route('dashboard'));

        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_logout(): void
    {
        $user = $this->makeUser();

        $response = $this->actingAs($user)->post(route('logout'));

        $this->assertGuest();
        $response->assertRedirect(route('login'));
    }
}
