<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class SeguridadTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_api_exige_sesion(): void
    {
        $this->getJson('/api/parcelas')->assertUnauthorized();
    }

    public function test_el_login_limita_los_intentos(): void
    {
        foreach (range(1, 5) as $i) {
            $this->postJson('/api/auth/login', ['email' => 'a@example.com', 'password' => 'mala'])->assertUnprocessable();
        }

        $this->postJson('/api/auth/login', ['email' => 'a@example.com', 'password' => 'mala'])->assertStatus(429);
    }

    public function test_el_seeder_no_crea_usuarios_sin_contrasena(): void
    {
        config(['services.admin.password' => null]);

        $this->expectException(RuntimeException::class);
        $this->seed(DatabaseSeeder::class);
    }

    public function test_el_seeder_carga_los_datos_de_ejemplo(): void
    {
        config(['services.admin.password' => str()->random(20)]);

        $this->seed(DatabaseSeeder::class);

        $this->assertSame(1, User::count());
        $this->assertDatabaseCount('parcelas', 3);
    }
}
