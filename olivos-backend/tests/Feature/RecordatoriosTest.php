<?php

namespace Tests\Feature;

use App\Mail\RecordatorioTratamientos;
use App\Models\Parcela;
use App\Models\Tratamiento;
use App\Models\User;
use App\Services\PushNotifier;
use App\Services\RecordatorioService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class RecordatoriosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        // 09:00 en Madrid (invierno)
        $this->travelTo('2026-01-10 08:00:00');
    }

    private function usuario(array $extra = []): User
    {
        $usuario = User::factory()->create();
        $usuario->forceFill(['hora_recordatorios' => '08:00:00', ...$extra])->save();

        return $usuario;
    }

    private function tratamiento(string $fecha, bool $activo = true): Tratamiento
    {
        $parcela = Parcela::firstOrCreate(['nombre' => 'El Cerro'], ['superficie' => 1, 'num_olivos' => 10]);

        return Tratamiento::create([
            'parcela_id' => $parcela->id, 'tipo' => 'fertilizante', 'fecha' => '2026-01-01',
            'recordatorio_activo' => $activo, 'proxima_fecha' => $fecha,
        ]);
    }

    private function push(bool $disponible, int $envios = 0): void
    {
        $this->mock(PushNotifier::class, function ($mock) use ($disponible, $envios) {
            $mock->shouldReceive('disponiblePara')->andReturn($disponible);
            $mock->shouldReceive('enviar')->times($envios)->andReturn(true);
        });
    }

    private function procesar(): array
    {
        return app(RecordatorioService::class)->procesar();
    }

    public function test_sin_recordatorio_activado_no_avisa(): void
    {
        $this->usuario(['avisos_correo' => true]);
        $this->tratamiento('2026-01-10', activo: false);
        $this->push(true);

        $this->assertSame(['push' => 0, 'correo' => 0], $this->procesar());
        Mail::assertNothingSent();
    }

    public function test_sin_activar_el_correo_solo_envia_push(): void
    {
        $this->usuario();
        $t = $this->tratamiento('2026-01-10');
        $this->push(true, 1);

        $this->procesar();

        Mail::assertNothingSent();
        $this->assertFalse($t->fresh()->recordatorio_activo);
    }

    public function test_el_correo_se_adelanta_los_dias_elegidos_y_no_se_repite(): void
    {
        $this->usuario(['avisos_correo' => true, 'correo_dias_antes' => 3]);
        $t = $this->tratamiento('2026-01-13');
        $this->push(true, 0);

        $this->procesar();
        $this->procesar();

        Mail::assertSent(RecordatorioTratamientos::class, 1);
        $this->assertTrue($t->fresh()->recordatorio_activo);
    }

    public function test_el_dia_llega_el_push_y_se_cierra_tras_los_dos_avisos(): void
    {
        $this->usuario(['avisos_correo' => true, 'correo_dias_antes' => 1]);
        $t = $this->tratamiento('2026-01-11');
        $this->push(true, 1);

        $this->procesar();
        $this->travel(1)->days();
        $this->procesar();

        Mail::assertSent(RecordatorioTratamientos::class, 1);
        $this->assertFalse($t->fresh()->recordatorio_activo);
    }

    public function test_antes_de_la_hora_no_envia(): void
    {
        $this->usuario(['avisos_correo' => true, 'hora_recordatorios' => '10:00:00']);
        $this->tratamiento('2026-01-10');
        $this->push(false);

        $this->procesar();

        Mail::assertNothingSent();
    }

    public function test_cada_usuario_recibe_su_correo(): void
    {
        $this->usuario(['avisos_correo' => true]);
        $segundo = $this->usuario(['avisos_correo' => true]);
        $t = $this->tratamiento('2026-01-10');
        $this->push(false);

        $this->procesar();

        Mail::assertSent(RecordatorioTratamientos::class, 2);
        Mail::assertSent(RecordatorioTratamientos::class, fn ($m) => $m->hasTo($segundo->email));
        $this->assertFalse($t->fresh()->recordatorio_activo);
    }

    public function test_los_muy_atrasados_no_se_envian(): void
    {
        $this->usuario(['avisos_correo' => true]);
        $t = $this->tratamiento('2025-12-01');
        $this->push(false);

        $this->procesar();

        Mail::assertNothingSent();
        $this->assertTrue($t->fresh()->recordatorio_activo);
    }

    public function test_el_correo_se_compone(): void
    {
        $usuario = $this->usuario();
        $this->tratamiento('2026-01-10');

        (new RecordatorioTratamientos($usuario, Tratamiento::with('parcela')->get()))
            ->assertSeeInHtml('El Cerro')
            ->assertSeeInHtml('10/01/2026');
    }

    public function test_el_usuario_guarda_sus_preferencias_de_correo(): void
    {
        $usuario = $this->usuario();

        $this->actingAs($usuario)->putJson('/api/auth/profile', [
            'name' => $usuario->name, 'email' => $usuario->email,
            'avisos_correo' => true, 'correo_dias_antes' => 2,
        ])->assertOk()->assertJsonPath('user.avisos_correo', true);

        $this->assertSame(2, $usuario->fresh()->correo_dias_antes);
    }
}
